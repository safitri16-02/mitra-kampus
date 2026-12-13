<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';
require_once __DIR__ . '/cmhs-data.php';
require_once __DIR__ . '/dashboard-data.php';
require_once __DIR__ . '/pendaftaran-data.php';
require_once __DIR__ . '/pembayaran-data.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if (cmhs_is_authenticated()
    && is_string($requestPath)
    && preg_match('~/cmhs/dashboard/?$~', $requestPath) !== 1
) {
    header('Location: cmhs/dashboard', true, 303);
    exit;
}

if (!cmhs_is_authenticated()) {
    $campusId = $_GET['kampus'] ?? '';
    $campusId = is_string($campusId) && strlen($campusId) <= 120 ? trim($campusId) : '';
    $loginUrl = is_string($requestPath)
        && preg_match('~/cmhs/dashboard/?$~', $requestPath) === 1
        ? 'login'
        : 'cmhs/login';
    if ($campusId !== '') {
        $loginUrl .= '?kampus=' . rawurlencode($campusId);
    }
    header('Location: ' . $loginUrl, true, 303);
    exit;
}

if (cmhs_password_change_required()) {
    header('Location: password-change', true, 303);
    exit;
}

$errors = $_SESSION['cmhs_profile_errors'] ?? [];
$oldValues = $_SESSION['cmhs_profile_old'] ?? [];
$success = ($_GET['status'] ?? '') === 'saved';
$paymentSuccess = ($_GET['payment_status'] ?? '') === 'saved';
$paymentError = $_SESSION['cmhs_payment_error'] ?? null;
$paymentOldValues = $_SESSION['cmhs_payment_old'] ?? [];
unset(
    $_SESSION['cmhs_profile_errors'],
    $_SESSION['cmhs_profile_old'],
    $_SESSION['cmhs_payment_error'],
    $_SESSION['cmhs_payment_old']
);
$account = null;
$profile = [];
$campuses = [];
$majors = [];
$payments = [];
$databaseError = null;

try {
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);
    cmhs_schema_ensure($koneksi);
    pendaftaran_schema_ensure($koneksi);
    pembayaran_schema_ensure($koneksi);

    $accountQuery = $koneksi->prepare(
        'SELECT `id`, `nama_lengkap`, `email` FROM `cmhs` WHERE `id` = ?'
    );
    $accountQuery->execute([$_SESSION['cmhs_id']]);
    $account = $accountQuery->fetch();
    if (!is_array($account)) {
        $_SESSION = [];
        header('Location: login', true, 303);
        exit;
    }

    $profileQuery = $koneksi->prepare(
        'SELECT * FROM `pendaftaran` WHERE `cmhs_id` = ? LIMIT 1'
    );
    $profileQuery->execute([$_SESSION['cmhs_id']]);
    $profile = $profileQuery->fetch() ?: [];
    if ($profile !== []) {
        $paymentQuery = $koneksi->prepare(
            'SELECT `id`, `tanggal_pembayaran`, `nominal`, `status`, `catatan_admin`, `created_at`
            FROM `pembayaran` WHERE `pendaftaran_id` = ?
            ORDER BY `created_at` DESC, `id` DESC'
        );
        $paymentQuery->execute([(int) $profile['id']]);
        $payments = $paymentQuery->fetchAll();
    }

    $campuses = $koneksi->query(
        'SELECT k.`id`, k.`nama`, CONCAT(l.`nama`, \', \', l.`provinsi`) AS `lokasi`,
            k.`jalur`
        FROM `kampus` k
        INNER JOIN `lokasi` l ON l.`id` = k.`location_id`
        ORDER BY k.`nama`'
    )->fetchAll();
    $majors = $koneksi->query(
        'SELECT j.`id`, j.`campus_id`, j.`nama`,
            j.`biaya_pendaftaran`, j.`biaya_awal`, j.`biaya`, j.`biaya_per_semester`
        FROM `jurusan` j
        INNER JOIN `kampus` k ON k.`id` = j.`campus_id`
        ORDER BY j.`nama`'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Candidate profile database access failed: ' . $exception->getMessage());
    http_response_code(500);
    $databaseError = 'Data formulir belum dapat dimuat. Silakan coba lagi nanti.';
} catch (RuntimeException $exception) {
    error_log('Candidate profile schema migration failed: ' . $exception->getMessage());
    http_response_code(500);
    $databaseError = 'Struktur data formulir belum dapat diperbarui.';
}

$formValues = array_merge($profile, is_array($oldValues) ? $oldValues : []);
$formValues['nama_lengkap'] = $formValues['nama_lengkap'] ?? ($account['nama_lengkap'] ?? '');
$formValues['email'] = $account['email'] ?? '';
$requestedCampus = $_GET['kampus'] ?? '';
$selectedCampus = (string) ($formValues['kampus_id'] ?? '');
$selectedCampusName = '';
$campusPrefilled = false;
foreach ($campuses as $campus) {
    if ((string) $campus['id'] === $selectedCampus) {
        $selectedCampusName = (string) $campus['nama'];
        break;
    }
}
if (is_string($requestedCampus)) {
    foreach ($campuses as $campus) {
        if ((string) $campus['id'] === $requestedCampus
            || strcasecmp((string) $campus['nama'], $requestedCampus) === 0
        ) {
            $selectedCampus = (string) $campus['id'];
            $selectedCampusName = (string) $campus['nama'];
            $campusPrefilled = true;
            break;
        }
    }
}

$errors = is_array($errors) ? $errors : [];
$menuValue = $_GET['menu'] ?? 'dashboard';
$menu = is_string($menuValue)
    && in_array($menuValue, ['dashboard', 'pendaftaran', 'pemeriksaan', 'pembayaran'], true)
    ? $menuValue
    : 'dashboard';
$editValue = $_GET['edit'] ?? '';
$editProfile = $editValue === '1';
$requiredProfileFields = [
    'nama_lengkap',
    'no_hp_aktif',
    'whatsapp',
    'jenis_kelamin',
    'kewarganegaraan',
    'kebutuhan_khusus',
    'kota_sekolah',
    'sekolah_asal',
    'jurusan_sekolah',
    'sumber_nilai',
    'kampus_id',
];
$profileFieldsComplete = $profile !== [];
foreach ($requiredProfileFields as $field) {
    if (trim((string) ($profile[$field] ?? '')) === '') {
        $profileFieldsComplete = false;
        break;
    }
}
$selectedPreferences = [];
foreach (range(1, 4) as $preference) {
    $preferenceId = $profile['jurusan_pilihan_' . $preference] ?? null;
    if ($preferenceId !== null && $preferenceId !== '') {
        $selectedPreferences[] = (string) $preferenceId;
    }
}
$availableProfileMajors = array_filter(
    $majors,
    static fn (array $major): bool => (string) $major['campus_id'] === (string) ($profile['kampus_id'] ?? '')
);
$requiredPreferenceCount = min(4, count($availableProfileMajors));
$profileComplete = $profileFieldsComplete
    && $requiredPreferenceCount > 0
    && count($selectedPreferences) >= $requiredPreferenceCount
    && count(array_unique($selectedPreferences)) === count($selectedPreferences);
$requiredFieldsByStep = [
    'Data diri' => [
        'nama_lengkap' => ['Nama lengkap', ''],
        'no_hp_aktif' => ['Nomor HP aktif', ''],
        'whatsapp' => ['Nomor WhatsApp', ''],
        'jenis_kelamin' => ['Jenis kelamin', ''],
        'kewarganegaraan' => ['Kewarganegaraan', 'Indonesia'],
        'kebutuhan_khusus' => ['Informasi kebutuhan khusus', 'Tidak ada'],
    ],
    'Data sekolah asal' => [
        'kota_sekolah' => ['Kota/kabupaten sekolah', ''],
        'sekolah_asal' => ['Nama sekolah asal', ''],
        'jurusan_sekolah' => ['Jurusan sekolah', ''],
        'sumber_nilai' => ['Sumber nilai', 'Belum Ada Nilai Akhir'],
    ],
];
$incompleteSteps = [];
foreach ($requiredFieldsByStep as $step => $fields) {
    foreach ($fields as $field => [$label, $defaultValue]) {
        $value = $formValues[$field] ?? $defaultValue;
        if (!is_scalar($value) || trim((string) $value) === '') {
            $incompleteSteps[$step][] = $label;
        }
    }
}
$incompleteSteps['Kampus dan jurusan'] = [];
if ($selectedCampus === '') {
    $incompleteSteps['Kampus dan jurusan'][] = 'Pilih kampus';
    $incompleteSteps['Kampus dan jurusan'][] = 'Pilih kampus terlebih dahulu untuk melihat jurusan';
} else {
    $formCampusMajors = array_values(array_filter(
        $majors,
        static fn (array $major): bool => (string) $major['campus_id'] === $selectedCampus
    ));
    $formRequiredPreferenceCount = min(4, count($formCampusMajors));
    if ($formRequiredPreferenceCount === 0) {
        $incompleteSteps['Kampus dan jurusan'][] = 'Jurusan belum tersedia untuk kampus pilihan';
    }
    $seenMajorIds = [];
    $availableMajorIds = array_map(
        static fn (array $major): string => (string) $major['id'],
        $formCampusMajors
    );
    for ($preference = 1; $preference <= $formRequiredPreferenceCount; $preference++) {
        $field = 'jurusan_pilihan_' . $preference;
        $selectedMajorValue = $formValues[$field] ?? '';
        $selectedMajorId = is_scalar($selectedMajorValue) ? (string) $selectedMajorValue : '';
        if ($selectedMajorId === '' || !in_array($selectedMajorId, $availableMajorIds, true)) {
            $incompleteSteps['Kampus dan jurusan'][] = 'Pilihan jurusan ' . $preference;
        } elseif (in_array($selectedMajorId, $seenMajorIds, true)) {
            $incompleteSteps['Kampus dan jurusan'][] = 'Pilihan jurusan ' . $preference . ' harus berbeda';
        } else {
            $seenMajorIds[] = $selectedMajorId;
        }
    }
}
if (($formValues['persetujuan'] ?? '') !== '1') {
    $incompleteSteps['Kampus dan jurusan'][] = 'Persetujuan penggunaan data';
}
foreach ($incompleteSteps as $step => $missingFields) {
    if ($missingFields === []) {
        unset($incompleteSteps[$step]);
    }
}
$formStartStep = 0;
if (!$profileComplete && !isset($incompleteSteps['Data diri'])) {
    $formStartStep = isset($incompleteSteps['Data sekolah asal']) ? 1 : 2;
}
$showForm = !$profileComplete
    || $errors !== []
    || ($menu === 'pendaftaran' && $editProfile);
$profileCampusName = (string) ($profile['kampus_nama'] ?? '');
foreach ($campuses as $campus) {
    if ((string) $campus['id'] === (string) ($profile['kampus_id'] ?? '')) {
        $profileCampusName = (string) $campus['nama'];
        break;
    }
}
$profileMajorNames = [];
foreach ($selectedPreferences as $preferenceId) {
    foreach ($majors as $major) {
        if ((string) $major['id'] === $preferenceId
            && (string) $major['campus_id'] === (string) ($profile['kampus_id'] ?? '')
        ) {
            $profileMajorNames[] = (string) $major['nama'];
            break;
        }
    }
}
$campusCount = count($campuses);
$majorCount = count($majors);
$fileValues = [
    'file_nilai' => $formValues['file_nilai'] ?? '',
    'file_ijazah' => $formValues['file_ijazah'] ?? '',
];
$status = $_GET['status'] ?? '';
$paymentOldValues = is_array($paymentOldValues) ? $paymentOldValues : [];
$paymentError = is_string($paymentError) ? $paymentError : null;
$latestPayment = $payments[0] ?? null;
$menuLabels = [
    'dashboard' => 'Dashboard',
    'pendaftaran' => 'Pendaftaran',
    'pemeriksaan' => 'Pemeriksaan',
    'pembayaran' => 'Pembayaran',
];
$pageTitle = $profileComplete && !$showForm
    ? $menuLabels[$menu] . ' | Mitra Kampus'
    : 'Formulir Admisi | Mitra Kampus';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Lengkapi data diri, sekolah asal, serta pilihan kampus dan jurusan untuk formulir admisi.">
  <meta name="robots" content="noindex, nofollow">
  <title><?= cmhs_h($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --navy: #0f2b5c; --navy-light: #1e3a8a; }
    body { min-height: 100vh; background: #f1f1f3; color: #172033; font-family: 'Plus Jakarta Sans', sans-serif; }
    .form-shell { width: min(100% - 1.5rem, 980px); margin: 2rem auto; }
    .form-card { border: 0; border-radius: 1.4rem; box-shadow: 0 18px 55px rgba(20, 20, 40, .1); }
    .form-control, .form-select {
      min-height: 3rem;
      border: 0;
      border-radius: .8rem;
      background-color: #f1f2f4;
    }
    .form-control:focus, .form-select:focus { box-shadow: 0 0 0 .2rem rgba(15, 43, 92, .15); }
    .step-indicator { display: flex; gap: .5rem; }
    .step-indicator span { height: .35rem; flex: 1; border-radius: 1rem; background: #e2e8f0; }
    .step-indicator span.active { background: var(--navy); }
    .form-section { border-left: 3px solid var(--navy); padding-left: 1rem; }
    .form-section.school-section, .form-section.choice-section { border-color: var(--navy); }
    .step-panel[hidden] { display: none !important; }
    .btn-navy { border: 0; color: #fff; background: var(--navy); font-weight: 700; }
    .btn-navy:hover { color: #fff; background: var(--navy-light); }
    .alert-primary { color: var(--navy); background: #edf3fb; border-color: #b7c8e2; }
    .required-note { color: #dc3545; font-size: .85rem; }
    .form-label { font-weight: 600; }
    .cmhs-layout { min-height: 100vh; display: grid; grid-template-columns: 260px minmax(0, 1fr); }
    .cmhs-sidebar { display: flex; flex-direction: column; padding: 1.5rem 1rem; color: #fff; background: var(--navy); }
    .cmhs-brand { display: flex; align-items: center; gap: .75rem; color: #fff; text-decoration: none; font-weight: 800; }
    .cmhs-brand-mark { display: grid; width: 2.5rem; height: 2.5rem; place-items: center; border: 1px solid rgba(255,255,255,.35); border-radius: .8rem; }
    .cmhs-nav { display: grid; gap: .45rem; margin-top: 2.5rem; }
    .cmhs-nav a { display: flex; align-items: center; gap: .8rem; padding: .8rem .9rem; border-radius: .75rem; color: rgba(255,255,255,.82); text-decoration: none; font-weight: 600; }
    .cmhs-nav a:hover, .cmhs-nav a[aria-current="page"] { color: #fff; background: rgba(255,255,255,.16); }
    .cmhs-sidebar-note { margin-top: auto; padding: 1rem .75rem 0; color: rgba(255,255,255,.72); font-size: .82rem; }
    .cmhs-main { min-width: 0; }
    .cmhs-topbar { display: flex; justify-content: flex-end; align-items: center; gap: 1rem; min-height: 4.5rem; padding: .75rem 2rem; background: #fff; border-bottom: 1px solid #e5e7eb; }
    .cmhs-content { width: min(100% - 2rem, 1100px); margin: 2rem auto; }
    .cmhs-welcome { padding: clamp(1.5rem, 4vw, 2.5rem); color: #fff; border-radius: 1.25rem; background: linear-gradient(120deg, var(--navy), var(--navy-light)); }
    .cmhs-card { height: 100%; border: 1px solid #e5e7eb; border-radius: 1rem; background: #fff; box-shadow: 0 8px 24px rgba(20, 32, 54, .05); }
    .cmhs-status { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .7rem; border-radius: 99px; color: #0f5132; background: #d1e7dd; font-size: .82rem; font-weight: 700; }
    .cmhs-status-muted { color: #475569; background: #e9edf3; }
    .cmhs-status-warning { color: #664d03; background: #fff3cd; }
    .cmhs-section-title { padding-bottom: .75rem; border-bottom: 1px solid #e5e7eb; }
    .cmhs-detail { display: grid; grid-template-columns: minmax(130px, .7fr) 1.3fr; gap: 1rem; padding: .7rem 0; border-bottom: 1px solid #edf0f4; }
    .cmhs-detail:last-child { border-bottom: 0; }
    .cmhs-detail dt { color: #64748b; font-weight: 500; }
    .cmhs-detail dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
    .btn-navy-outline { color: var(--navy); border-color: var(--navy); font-weight: 700; }
    .btn-navy-outline:hover { color: #fff; background: var(--navy); }
    @media (max-width: 767.98px) {
      .cmhs-layout { grid-template-columns: 1fr; }
      .cmhs-sidebar { padding: .9rem; }
      .cmhs-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .35rem; margin-top: 1rem; }
      .cmhs-nav a { padding: .7rem .6rem; font-size: .85rem; }
      .cmhs-sidebar-note { display: none; }
      .cmhs-topbar { min-height: 3.75rem; padding: .65rem 1rem; }
      .cmhs-content { width: min(100% - 1.25rem, 1100px); margin: 1.25rem auto; }
      .cmhs-detail { grid-template-columns: 1fr; gap: .2rem; }
    }
  </style>
</head>
<body>
  <?php if ($profileComplete && !$showForm): ?>
    <div class="cmhs-layout">
      <aside class="cmhs-sidebar">
        <a class="cmhs-brand" href="?menu=dashboard">
          <span class="cmhs-brand-mark" aria-hidden="true">MK</span>
          <span>Mitra Kampus<small class="d-block fw-normal opacity-75">Portal Calon Mahasiswa</small></span>
        </a>
        <nav class="cmhs-nav" aria-label="Menu calon mahasiswa">
          <?php foreach ($menuLabels as $menuKey => $menuLabel): ?>
            <a href="?menu=<?= cmhs_h($menuKey) ?>" <?= $menu === $menuKey ? 'aria-current="page"' : '' ?>>
              <span aria-hidden="true"><?= ['dashboard' => '⌂', 'pendaftaran' => '▤', 'pemeriksaan' => '✓', 'pembayaran' => '▣'][$menuKey] ?></span>
              <?= cmhs_h($menuLabel) ?>
            </a>
          <?php endforeach; ?>
        </nav>
        <div class="cmhs-sidebar-note">Informasi pendaftaran Anda tersimpan di akun ini.</div>
      </aside>

      <div class="cmhs-main">
        <header class="cmhs-topbar">
          <span class="small text-secondary"><?= cmhs_h($account['nama_lengkap'] ?? '') ?></span>
          <form method="post" action="logout">
            <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
            <button class="btn btn-navy-outline btn-sm" type="submit">Keluar</button>
          </form>
        </header>

        <main class="cmhs-content">
          <?php if ($databaseError !== null): ?>
            <div class="alert alert-danger" role="alert"><?= cmhs_h($databaseError) ?></div>
          <?php endif; ?>
          <?php if ($success): ?>
            <div class="alert alert-success" role="status">Data admisi berhasil disimpan.</div>
          <?php endif; ?>

          <?php if ($menu === 'dashboard'): ?>
            <section class="cmhs-welcome mb-4">
              <p class="mb-2 opacity-75">Portal calon mahasiswa</p>
              <h1 class="h2 fw-bold mb-2">Selamat datang, <?= cmhs_h($account['nama_lengkap'] ?? '') ?></h1>
              <p class="mb-0">Lihat data pendaftaran dan informasi tahap admisi Anda di sini.</p>
            </section>
            <div class="row g-3">
              <div class="col-md-4">
                <section class="cmhs-card p-4">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <h2 class="h6 fw-bold">Pendaftaran</h2>
                    <span class="cmhs-status">Tersimpan</span>
                  </div>
                  <p class="text-secondary small mb-3">Data pendaftaran Anda sudah tersimpan.</p>
                  <a class="btn btn-navy-outline btn-sm" href="?menu=pendaftaran">Lihat pendaftaran</a>
                </section>
              </div>
              <div class="col-md-4">
                <section class="cmhs-card p-4">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <h2 class="h6 fw-bold">Pemeriksaan</h2>
                    <span class="cmhs-status cmhs-status-muted">Belum tersedia</span>
                  </div>
                  <p class="text-secondary small mb-3">Informasi pemeriksaan belum diperbarui.</p>
                  <a class="btn btn-navy-outline btn-sm" href="?menu=pemeriksaan">Lihat informasi</a>
                </section>
              </div>
              <div class="col-md-4">
                <section class="cmhs-card p-4">
                  <div class="d-flex justify-content-between align-items-start gap-2">
                    <h2 class="h6 fw-bold">Pembayaran</h2>
                    <span class="cmhs-status <?= $latestPayment === null || ($latestPayment['status'] ?? '') !== 'Terverifikasi' ? 'cmhs-status-muted' : '' ?>">
                      <?= cmhs_h($latestPayment['status'] ?? 'Belum ada bukti') ?>
                    </span>
                  </div>
                  <p class="text-secondary small mb-3"><?= $latestPayment === null ? 'Belum ada bukti pembayaran yang diunggah.' : 'Bukti pembayaran Anda sudah tercatat.' ?></p>
                  <a class="btn btn-navy-outline btn-sm" href="?menu=pembayaran">Lihat informasi</a>
                </section>
              </div>
            </div>
            <section class="cmhs-card p-4 mt-4">
              <h2 class="h5 fw-bold">Informasi pendaftaran</h2>
              <p class="text-secondary mb-3">Data admisi Anda sudah tersimpan. Buka menu Pendaftaran untuk melihat atau memperbarui data yang dikirim.</p>
              <a class="btn btn-navy px-4" href="?menu=pendaftaran">Buka pendaftaran</a>
            </section>
          <?php elseif ($menu === 'pendaftaran'): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
              <div>
                <p class="small text-secondary mb-1">Informasi admisi</p>
                <h1 class="h2 fw-bold mb-0">Pendaftaran</h1>
              </div>
              <a class="btn btn-navy px-4" href="?menu=pendaftaran&amp;edit=1">Ubah data</a>
            </div>
            <section class="cmhs-card p-4 mb-3">
              <h2 class="h5 fw-bold cmhs-section-title">Data diri</h2>
              <dl class="mb-0">
                <div class="cmhs-detail"><dt>Nama lengkap</dt><dd><?= cmhs_h($profile['nama_lengkap'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Email</dt><dd><?= cmhs_h($account['email'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>No. HP aktif</dt><dd><?= cmhs_h($profile['no_hp_aktif'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>No. WhatsApp</dt><dd><?= cmhs_h($profile['whatsapp'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Jenis kelamin</dt><dd><?= cmhs_h($profile['jenis_kelamin'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Kewarganegaraan</dt><dd><?= cmhs_h($profile['kewarganegaraan'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Kota domisili</dt><dd><?= cmhs_h($profile['kota'] ?: 'Belum diisi') ?></dd></div>
              </dl>
            </section>
            <section class="cmhs-card p-4 mb-3">
              <h2 class="h5 fw-bold cmhs-section-title">Sekolah asal</h2>
              <dl class="mb-0">
                <div class="cmhs-detail"><dt>Nama sekolah</dt><dd><?= cmhs_h($profile['sekolah_asal'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Kota/Kabupaten</dt><dd><?= cmhs_h($profile['kota_sekolah'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Jurusan sekolah</dt><dd><?= cmhs_h($profile['jurusan_sekolah'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Sumber nilai</dt><dd><?= cmhs_h($profile['sumber_nilai'] ?? '') ?></dd></div>
                <div class="cmhs-detail"><dt>Nilai rata-rata</dt><dd><?= cmhs_h(($profile['nilai_rata_rata'] ?? '') !== '' ? $profile['nilai_rata_rata'] : 'Belum diisi') ?></dd></div>
                <div class="cmhs-detail"><dt>Dokumen nilai</dt><dd><?= !empty($profile['file_nilai']) ? 'Sudah diunggah' : 'Belum diunggah' ?></dd></div>
                <div class="cmhs-detail"><dt>Ijazah</dt><dd><?= !empty($profile['file_ijazah']) ? 'Sudah diunggah' : 'Belum diunggah' ?></dd></div>
              </dl>
            </section>
            <section class="cmhs-card p-4">
              <h2 class="h5 fw-bold cmhs-section-title">Pilihan kampus dan jurusan</h2>
              <dl class="mb-0">
                <div class="cmhs-detail"><dt>Kampus</dt><dd><?= cmhs_h($profileCampusName) ?></dd></div>
                <?php foreach ($profileMajorNames as $index => $majorName): ?>
                  <div class="cmhs-detail"><dt>Pilihan <?= $index + 1 ?></dt><dd><?= cmhs_h($majorName) ?></dd></div>
                <?php endforeach; ?>
              </dl>
            </section>
          <?php elseif ($menu === 'pembayaran'): ?>
            <div class="mb-4">
              <p class="small text-secondary mb-1">Informasi admisi</p>
              <h1 class="h2 fw-bold mb-0">Bukti Pembayaran</h1>
            </div>
            <?php if ($paymentSuccess): ?>
              <div class="alert alert-success" role="status">Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.</div>
            <?php endif; ?>
            <?php if ($paymentError !== null): ?>
              <div class="alert alert-danger" role="alert"><?= cmhs_h($paymentError) ?></div>
            <?php endif; ?>
            <div class="row g-4">
              <div class="col-lg-6">
                <section class="cmhs-card h-100 overflow-hidden">
                  <div class="p-4 text-white" style="background:var(--navy);">
                    <h2 class="h5 fw-bold mb-0">Riwayat Bukti Pembayaran</h2>
                  </div>
                  <div class="table-responsive">
                    <table class="table align-middle mb-0">
                      <thead class="table-light">
                        <tr>
                          <th scope="col">No.</th>
                          <th scope="col">Nominal Pembayaran</th>
                          <th scope="col">Status &amp; Catatan</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php if ($payments === []): ?>
                          <tr><td class="text-secondary py-4" colspan="3">Belum ada bukti pembayaran.</td></tr>
                        <?php else: ?>
                          <?php foreach ($payments as $index => $payment): ?>
                            <?php
                            $paymentStatus = (string) ($payment['status'] ?? 'Menunggu verifikasi');
                            $paymentStatusClass = $paymentStatus === 'Terverifikasi'
                                ? 'cmhs-status'
                                : ($paymentStatus === 'Perlu perbaikan'
                                    ? 'cmhs-status cmhs-status-warning'
                                    : 'cmhs-status cmhs-status-muted');
                            ?>
                            <tr>
                              <td><?= $index + 1 ?></td>
                              <td>
                                <span class="d-block fw-bold">Rp <?= cmhs_h(number_format((float) $payment['nominal'], 2, ',', '.')) ?></span>
                                <small class="text-secondary"><?= cmhs_h(date('d/m/Y', strtotime((string) $payment['tanggal_pembayaran']))) ?></small>
                              </td>
                              <td>
                                <span class="<?= cmhs_h($paymentStatusClass) ?>"><?= cmhs_h($paymentStatus) ?></span>
                                <small class="d-block text-secondary mt-2"><?= cmhs_h($payment['catatan_admin'] ?: 'Belum ada catatan.') ?></small>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </tbody>
                    </table>
                  </div>
                </section>
              </div>
              <div class="col-lg-6">
                <section class="cmhs-card h-100 overflow-hidden">
                  <div class="p-4 text-white" style="background:var(--navy);">
                    <h2 class="h5 fw-bold mb-0">Upload Bukti Bayar</h2>
                  </div>
                  <div class="p-4">
                    <form method="post" action="../pembayaran/kirim" enctype="multipart/form-data">
                      <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
                      <div class="mb-3">
                        <label class="form-label" for="payment-date">Tanggal pembayaran</label>
                        <input class="form-control" id="payment-date" name="tanggal_pembayaran" type="date" max="<?= cmhs_h(date('Y-m-d')) ?>" required value="<?= cmhs_h($paymentOldValues['tanggal_pembayaran'] ?? '') ?>">
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="payment-amount">Nominal pembayaran</label>
                        <div class="input-group">
                          <span class="input-group-text">Rp</span>
                          <input class="form-control" id="payment-amount" name="nominal" type="number" min="0.01" max="999999999999.99" step="0.01" inputmode="decimal" placeholder="500000" required value="<?= cmhs_h($paymentOldValues['nominal'] ?? '') ?>">
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label" for="payment-proof">File bukti bayar</label>
                        <input class="form-control" id="payment-proof" name="file_bukti" type="file" accept=".jpg,.jpeg,.png,.doc,.docx,.pdf,image/jpeg,image/png,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf" required>
                      </div>
                      <ul class="small text-danger ps-3 mb-4">
                        <li>Masukkan nominal sesuai bukti transfer atau kuitansi, tanpa biaya admin bank.</li>
                        <li>Ukuran file maksimal 4 MB.</li>
                        <li>Format yang diterima: JPG, PNG, DOC, DOCX, atau PDF.</li>
                        <li>Verifikasi pembayaran diproses maksimal 3 hari kerja.</li>
                      </ul>
                      <button class="btn btn-navy w-100 py-2" type="submit" <?= $databaseError !== null ? 'disabled' : '' ?>>Upload data</button>
                    </form>
                  </div>
                </section>
              </div>
            </div>
          <?php else: ?>
            <div class="mb-4">
              <p class="small text-secondary mb-1">Informasi admisi</p>
              <h1 class="h2 fw-bold mb-0"><?= cmhs_h($menuLabels[$menu]) ?></h1>
            </div>
            <section class="cmhs-card p-4 p-md-5">
              <h2 class="h5 fw-bold cmhs-section-title">Status pemeriksaan dokumen</h2>
              <p class="text-secondary">Berkas yang sudah diunggah menunggu pemeriksaan admin.</p>
              <dl class="mb-0">
                <div class="cmhs-detail">
                  <dt>Data pendaftaran</dt>
                  <dd><span class="cmhs-status">Terkirim</span></dd>
                </div>
                <div class="cmhs-detail">
                  <dt>Dokumen nilai</dt>
                  <dd>
                    <span class="cmhs-status <?= !empty($profile['file_nilai']) ? 'cmhs-status-warning' : 'cmhs-status-muted' ?>">
                      <?= !empty($profile['file_nilai']) ? 'Menunggu pemeriksaan' : 'Belum diunggah' ?>
                    </span>
                  </dd>
                </div>
                <div class="cmhs-detail">
                  <dt>Ijazah</dt>
                  <dd>
                    <span class="cmhs-status <?= !empty($profile['file_ijazah']) ? 'cmhs-status-warning' : 'cmhs-status-muted' ?>">
                      <?= !empty($profile['file_ijazah']) ? 'Menunggu pemeriksaan' : 'Belum diunggah' ?>
                    </span>
                  </dd>
                </div>
                <?php if ($payments === []): ?>
                  <div class="cmhs-detail">
                    <dt>Bukti pembayaran</dt>
                    <dd><span class="cmhs-status cmhs-status-muted">Belum diunggah</span></dd>
                  </div>
                <?php else: ?>
                  <?php foreach ($payments as $index => $payment): ?>
                    <?php
                    $paymentStatus = (string) ($payment['status'] ?? 'Menunggu verifikasi');
                    $paymentStatusClass = $paymentStatus === 'Terverifikasi'
                        ? 'cmhs-status'
                        : ($paymentStatus === 'Perlu perbaikan'
                            ? 'cmhs-status cmhs-status-warning'
                            : 'cmhs-status cmhs-status-muted');
                    ?>
                    <div class="cmhs-detail">
                      <dt>Bukti pembayaran <?= $index + 1 ?></dt>
                      <dd>
                        <span class="<?= cmhs_h($paymentStatusClass) ?>"><?= cmhs_h($paymentStatus) ?></span>
                        <?php if (is_string($payment['catatan_admin'] ?? null) && $payment['catatan_admin'] !== ''): ?>
                          <span class="d-block text-secondary fw-normal mt-2"><?= cmhs_h($payment['catatan_admin']) ?></span>
                        <?php endif; ?>
                      </dd>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </dl>
              <a class="btn btn-navy mt-4" href="?menu=pembayaran">Lihat bukti pembayaran</a>
            </section>
          <?php endif; ?>
        </main>
      </div>
    </div>
  <?php else: ?>
    <div class="cmhs-layout">
      <aside class="cmhs-sidebar">
        <a class="cmhs-brand" href="?menu=dashboard">
          <span class="cmhs-brand-mark" aria-hidden="true">MK</span>
          <span>Mitra Kampus<small class="d-block fw-normal opacity-75">Portal Calon Mahasiswa</small></span>
        </a>
        <nav class="cmhs-nav" aria-label="Menu calon mahasiswa">
          <?php foreach ($menuLabels as $menuKey => $menuLabel): ?>
            <a href="?menu=<?= cmhs_h($menuKey) ?>" <?= $menuKey === 'pendaftaran' ? 'aria-current="page"' : '' ?>>
              <span aria-hidden="true"><?= ['dashboard' => '⌂', 'pendaftaran' => '▤', 'pemeriksaan' => '✓', 'pembayaran' => '▣'][$menuKey] ?></span>
              <?= cmhs_h($menuLabel) ?>
            </a>
          <?php endforeach; ?>
        </nav>
        <div class="cmhs-sidebar-note">Informasi pendaftaran Anda tersimpan di akun ini.</div>
      </aside>

      <div class="cmhs-main">
        <header class="cmhs-topbar">
          <span class="small text-secondary"><?= cmhs_h($account['nama_lengkap'] ?? '') ?></span>
          <form method="post" action="logout">
            <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
            <button class="btn btn-navy-outline btn-sm" type="submit">Keluar</button>
          </form>
        </header>

        <main class="cmhs-content">
          <section class="card form-card">
      <div class="card-body p-4 p-md-5">
        <div class="step-indicator mb-4" aria-label="Tahapan formulir">
          <span class="<?= $formStartStep >= 0 ? 'active' : '' ?>"></span><span class="<?= $formStartStep >= 1 ? 'active' : '' ?>"></span><span class="<?= $formStartStep >= 2 ? 'active' : '' ?>"></span>
        </div>
        <h1 class="h3 fw-bold mb-2">Lengkapi data admisi</h1>
        <p class="text-secondary mb-4">Isi data diri dan sekolah, lalu tentukan kampus serta urutan jurusan yang Anda minati.</p>

        <?php if (!$profileComplete && $databaseError === null): ?>
          <div class="alert alert-primary" role="status">
            <p class="fw-bold mb-1">Data admisi belum lengkap</p>
            <p class="mb-2">Anda tetap berada di dashboard CMHS. Lengkapi formulir bertahap di bawah ini. Kolom bertanda * wajib diisi.</p>
            <?php if ($incompleteSteps !== []): ?>
              <p class="fw-semibold mb-1">Bagian yang masih perlu dilengkapi:</p>
              <ul class="mb-0">
                <?php foreach ($incompleteSteps as $step => $missingFields): ?>
                  <li>
                    <strong><?= cmhs_h($step) ?></strong>
                    <ul>
                      <?php foreach ($missingFields as $missingField): ?>
                        <li><?= cmhs_h($missingField) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="mb-0">Periksa pilihan kampus dan jurusan pada langkah terakhir.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success" role="status">Data admisi berhasil disimpan. Anda dapat kembali untuk memperbaruinya.</div>
        <?php endif; ?>
        <?php if ($databaseError !== null): ?>
          <div class="alert alert-danger" role="alert"><?= cmhs_h($databaseError) ?></div>
        <?php endif; ?>
        <?php if ($errors !== []): ?>
          <div class="alert alert-danger" role="alert">
            <p class="fw-semibold mb-1">Periksa kembali formulir:</p>
            <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= cmhs_h($error) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form id="candidate-form" data-initial-step="<?= $formStartStep ?>" method="post" action="../pendaftaran/kirim" enctype="multipart/form-data" novalidate>
          <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
          <section class="step-panel" data-step="0" <?= $formStartStep !== 0 ? 'hidden' : '' ?>>
            <div class="alert alert-primary py-2">Lengkapi isian data diri berikut.</div>
            <div class="form-section mb-4">
              <h2 class="h5 fw-bold mb-3">Data Diri</h2>
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label" for="candidate-name">Nama lengkap <span class="text-danger">*</span></label>
                  <input class="form-control" id="candidate-name" name="nama_lengkap" type="text" maxlength="120" autocomplete="name" required value="<?= cmhs_h($formValues['nama_lengkap']) ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="candidate-email">Alamat email</label>
                  <input class="form-control" id="candidate-email" type="email" value="<?= cmhs_h($formValues['email']) ?>" readonly>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="active-phone">No. HP aktif <span class="text-danger">*</span></label>
                  <input class="form-control" id="active-phone" name="no_hp_aktif" type="tel" maxlength="30" autocomplete="tel" placeholder="Contoh: 081234567890" required value="<?= cmhs_h($formValues['no_hp_aktif'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="whatsapp">No. WhatsApp <span class="text-danger">*</span></label>
                  <input class="form-control" id="whatsapp" name="whatsapp" type="tel" maxlength="30" placeholder="Contoh: 081234567890" required value="<?= cmhs_h($formValues['whatsapp'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label d-block">Jenis kelamin <span class="text-danger">*</span></label>
                  <div class="d-flex gap-2">
                    <?php foreach (['Laki-laki', 'Perempuan'] as $gender): ?>
                      <input class="btn-check" id="gender-<?= $gender === 'Laki-laki' ? 'male' : 'female' ?>" name="jenis_kelamin" type="radio" value="<?= cmhs_h($gender) ?>" required <?= ($formValues['jenis_kelamin'] ?? '') === $gender ? 'checked' : '' ?>>
                      <label class="btn btn-outline-secondary rounded-pill flex-fill" for="gender-<?= $gender === 'Laki-laki' ? 'male' : 'female' ?>"><?= cmhs_h($gender) ?></label>
                    <?php endforeach; ?>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="nationality">Kewarganegaraan <span class="text-danger">*</span></label>
                  <select class="form-select" id="nationality" name="kewarganegaraan" required>
                    <?php foreach (['Indonesia', 'Lainnya'] as $nationality): ?>
                      <option value="<?= cmhs_h($nationality) ?>" <?= ($formValues['kewarganegaraan'] ?? 'Indonesia') === $nationality ? 'selected' : '' ?>><?= cmhs_h($nationality) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="special-needs">Apakah Anda berkebutuhan khusus? <span class="text-danger">*</span></label>
                  <select class="form-select" id="special-needs" name="kebutuhan_khusus" required>
                    <?php foreach (['Tidak ada', 'Ya'] as $option): ?>
                      <option value="<?= cmhs_h($option) ?>" <?= ($formValues['kebutuhan_khusus'] ?? 'Tidak ada') === $option ? 'selected' : '' ?>><?= cmhs_h($option) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="residence-city">Kota domisili <span class="text-secondary fw-normal">(opsional)</span></label>
                  <input class="form-control" id="residence-city" name="kota" type="text" maxlength="100" autocomplete="address-level2" value="<?= cmhs_h($formValues['kota'] ?? '') ?>">
                </div>
              </div>
            </div>
          </section>

          <section class="step-panel" data-step="1" <?= $formStartStep !== 1 ? 'hidden' : '' ?>>
            <div class="alert alert-primary py-2">Lengkapi informasi sekolah asal Anda.</div>
            <div class="form-section school-section mb-4">
              <h2 class="h5 fw-bold mb-3">Sekolah Asal</h2>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label" for="school-city">Kota/Kabupaten sekolah <span class="text-danger">*</span></label>
                  <input class="form-control" id="school-city" name="kota_sekolah" type="text" maxlength="100" required placeholder="Contoh: Yogyakarta" value="<?= cmhs_h($formValues['kota_sekolah'] ?? '') ?>">
                </div>
                <div class="col-12">
                  <label class="form-label" for="school-name">Nama sekolah asal <span class="text-danger">*</span></label>
                  <input class="form-control" id="school-name" name="sekolah_asal" type="text" maxlength="160" required value="<?= cmhs_h($formValues['sekolah_asal'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="school-major">Jurusan sekolah <span class="text-danger">*</span></label>
                  <input class="form-control" id="school-major" name="jurusan_sekolah" type="text" maxlength="120" required value="<?= cmhs_h($formValues['jurusan_sekolah'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="score-source">Sumber nilai <span class="text-danger">*</span></label>
                  <select class="form-select" id="score-source" name="sumber_nilai" required>
                    <?php foreach (['Belum Ada Nilai Akhir', 'Nilai Rapor', 'Nilai Ujian'] as $source): ?>
                      <option value="<?= cmhs_h($source) ?>" <?= ($formValues['sumber_nilai'] ?? 'Belum Ada Nilai Akhir') === $source ? 'selected' : '' ?>><?= cmhs_h($source) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="average-score">Nilai rata-rata <span class="text-secondary fw-normal">(opsional)</span></label>
                  <input class="form-control" id="average-score" name="nilai_rata_rata" type="number" min="0" max="100" step="0.01" value="<?= cmhs_h($formValues['nilai_rata_rata'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="score-file">Nilai akhir <span class="text-secondary fw-normal">(jika ada)</span></label>
                  <input class="form-control" id="score-file" name="file_nilai" type="file" accept="application/pdf,image/jpeg">
                  <div class="form-text">PDF atau JPG/JPEG, maksimal 5 MB.</div>
                  <?php if (is_string($fileValues['file_nilai']) && $fileValues['file_nilai'] !== ''): ?>
                    <div class="small text-success mt-1">File nilai sudah tersimpan.</div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="diploma-file">Scan ijazah <span class="text-secondary fw-normal">(jika ada)</span></label>
                  <input class="form-control" id="diploma-file" name="file_ijazah" type="file" accept="application/pdf,image/jpeg">
                  <div class="form-text">PDF atau JPG/JPEG, maksimal 5 MB.</div>
                  <?php if (is_string($fileValues['file_ijazah']) && $fileValues['file_ijazah'] !== ''): ?>
                    <div class="small text-success mt-1">File ijazah sudah tersimpan.</div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </section>

          <section class="step-panel" data-step="2" <?= $formStartStep !== 2 ? 'hidden' : '' ?>>
            <div class="alert alert-primary py-2">Pilih kampus dan urutkan jurusan sesuai minat Anda.</div>
            <div class="form-section choice-section mb-4">
              <h2 class="h5 fw-bold mb-3">Pilihan Kampus dan Jurusan</h2>
              <div class="mb-4">
                <label class="form-label" for="campus-choice">Kampus <span class="text-danger">*</span></label>
                <select class="form-select" id="campus-choice" name="kampus_id" required <?= $campusCount === 0 ? 'disabled' : '' ?>>
                  <option value="">Pilih kampus</option>
                  <?php foreach ($campuses as $campus): ?>
                    <option
                      value="<?= cmhs_h($campus['id']) ?>"
                      data-jalur="<?= cmhs_h($campus['jalur']) ?>"
                      <?= $selectedCampus === (string) $campus['id'] ? 'selected' : '' ?>
                    >
                      <?= cmhs_h($campus['nama']) ?>, <?= cmhs_h($campus['lokasi']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if ($campusCount === 0): ?>
                  <div class="form-text text-danger">Belum ada kampus yang dapat dipilih. Silakan hubungi admin.</div>
                <?php elseif ($campusPrefilled): ?>
                  <div class="form-text"><?= cmhs_h($selectedCampusName) ?> sudah dipilih dari halaman kampus.</div>
                <?php endif; ?>
              </div>
              <div id="campus-fee-summary" class="alert alert-light border py-3 mb-4" role="status" aria-live="polite" hidden></div>
              <div class="row g-3">
                <?php for ($preference = 1; $preference <= 4; $preference++): ?>
                  <div class="col-md-6">
                    <label class="form-label" for="major-choice-<?= $preference ?>">Pilihan <?= $preference ?> <span class="text-danger" data-required-marker="<?= $preference ?>">*</span></label>
                    <select class="form-select major-choice" id="major-choice-<?= $preference ?>" name="jurusan_pilihan_<?= $preference ?>" data-preference="<?= $preference ?>" disabled>
                      <option value="">Pilih jurusan</option>
                      <?php foreach ($majors as $major): ?>
                        <option
                          value="<?= cmhs_h($major['id']) ?>"
                          data-campus-id="<?= cmhs_h($major['campus_id']) ?>"
                          data-biaya-pendaftaran="<?= cmhs_h($major['biaya_pendaftaran']) ?>"
                          data-biaya-awal="<?= cmhs_h($major['biaya_awal']) ?>"
                          data-biaya-bulanan="<?= cmhs_h($major['biaya']) ?>"
                          data-biaya-semester="<?= cmhs_h($major['biaya_per_semester']) ?>"
                          <?= (string) ($formValues['jurusan_pilihan_' . $preference] ?? '') === (string) $major['id'] ? 'selected' : '' ?>
                        >
                          <?= cmhs_h($major['nama']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                <?php endfor; ?>
              </div>
              <p id="major-choice-notice" class="form-text mt-3 mb-0" role="status" tabindex="-1"></p>
            </div>
            <div class="form-check mb-4">
              <input class="form-check-input" id="consent" name="persetujuan" type="checkbox" value="1" required <?= ($formValues['persetujuan'] ?? '') === '1' ? 'checked' : '' ?>>
              <label class="form-check-label" for="consent">Saya setuju data ini digunakan untuk menindaklanjuti permohonan admisi.</label>
            </div>
          </section>

          <div class="d-flex gap-2 justify-content-between mt-4">
            <button class="btn btn-navy px-4" id="previous-step" type="button" <?= $formStartStep === 0 ? 'hidden' : '' ?> aria-label="Kembali ke langkah sebelumnya">←</button>
            <div class="flex-grow-1"></div>
            <button class="btn btn-navy px-4" id="next-step" type="button" <?= $formStartStep === 2 ? 'hidden' : '' ?>>Lanjutkan →</button>
            <button class="btn btn-navy px-4" id="submit-form" type="submit" <?= $databaseError !== null ? 'disabled' : '' ?> <?= $formStartStep !== 2 ? 'hidden' : '' ?>>Simpan data admisi</button>
          </div>
        </form>
      </div>
          </section>
        </main>
      </div>
    </div>
  <?php endif; ?>
  <script>
    (function () {
      const form = document.getElementById('candidate-form');
      if (!form) return;
      const panels = Array.from(form.querySelectorAll('.step-panel'));
      const indicators = Array.from(document.querySelectorAll('.step-indicator span'));
      const previousButton = document.getElementById('previous-step');
      const nextButton = document.getElementById('next-step');
      const submitButton = document.getElementById('submit-form');
      const campusSelect = document.getElementById('campus-choice');
      const majorSelects = Array.from(form.querySelectorAll('.major-choice'));
      const notice = document.getElementById('major-choice-notice');
      const campusFeeSummary = document.getElementById('campus-fee-summary');
      let activeStep = 0;

      function selectedMajorIds(exceptSelect) {
        return new Set(majorSelects
          .filter(function (select) { return select !== exceptSelect && select.value !== ''; })
          .map(function (select) { return select.value; }));
      }

      function updateMajorChoices() {
        const campusId = campusSelect.value;
        const available = majorSelects[0]
          ? Array.from(majorSelects[0].options).filter(function (option) {
            return option.value !== '' && option.dataset.campusId === campusId;
          })
          : [];
        const requiredCount = Math.min(4, available.length);
        majorSelects.forEach(function (select, index) {
          const currentValue = select.value;
          select.disabled = campusId === '' || index >= requiredCount;
          select.required = index < requiredCount;
          Array.from(select.options).forEach(function (option) {
            if (option.value === '') {
              option.hidden = false;
              option.disabled = false;
              return;
            }
            const belongsToCampus = option.dataset.campusId === campusId;
            option.hidden = !belongsToCampus;
            option.disabled = !belongsToCampus || (option.value !== currentValue && selectedMajorIds(select).has(option.value));
          });
          if (currentValue !== '' && !available.some(function (option) { return option.value === currentValue; })) {
            select.value = '';
          }
          const marker = document.querySelector('[data-required-marker="' + (index + 1) + '"]');
          if (marker) marker.hidden = index >= requiredCount;
        });

        if (campusId === '') {
          notice.textContent = 'Pilih kampus untuk melihat jurusan yang tersedia.';
          notice.classList.remove('text-danger');
        } else if (available.length === 0) {
          notice.textContent = 'Belum ada jurusan yang terdaftar untuk kampus ini. Silakan hubungi admin.';
          notice.classList.add('text-danger');
        } else {
          notice.textContent = 'Pilih hingga ' + requiredCount + ' jurusan berbeda sesuai urutan minat Anda.';
          notice.classList.remove('text-danger');
        }
      }

      function updateCampusFeeSummary() {
        while (campusFeeSummary.firstChild) {
          campusFeeSummary.removeChild(campusFeeSummary.firstChild);
        }

        const selectedOption = campusSelect.options[campusSelect.selectedIndex];
        if (!campusSelect.value || !selectedOption.dataset.jalur) {
          campusFeeSummary.hidden = true;
          return;
        }

        const isRegular = selectedOption.dataset.jalur === 'reguler';
        const path = document.createElement('p');
        path.className = 'fw-semibold mb-2';
        path.textContent = 'Jalur penerimaan: ' + (isRegular ? 'Jalur Reguler' : 'Jalur Beasiswa');
        campusFeeSummary.appendChild(path);

        const selectedMajors = majorSelects.map(function (select) {
          return select.options[select.selectedIndex];
        }).filter(function (option) {
          return option && option.value !== '';
        });
        if (selectedMajors.length === 0) {
          const prompt = document.createElement('p');
          prompt.className = 'small text-secondary mb-0';
          prompt.textContent = 'Pilih jurusan untuk melihat rincian biayanya.';
          campusFeeSummary.appendChild(prompt);
        }

        selectedMajors.forEach(function (major) {
          const heading = document.createElement('h3');
          heading.className = 'h6 fw-bold mt-3';
          heading.textContent = major.textContent.trim();
          campusFeeSummary.appendChild(heading);

          const fees = [
            ['Biaya pendaftaran', major.dataset.biayaPendaftaran],
            ['Biaya awal', major.dataset.biayaAwal],
            ['Biaya per bulan', major.dataset.biayaBulanan],
            ['Biaya per semester', major.dataset.biayaSemester]
          ].filter(function (fee) { return fee[1].trim() !== ''; });

          if (fees.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'small text-secondary mb-0';
            emptyMessage.textContent = 'Informasi biaya jurusan belum tersedia.';
            campusFeeSummary.appendChild(emptyMessage);
          } else {
            const feeList = document.createElement('dl');
            feeList.className = 'row small mb-0';
            fees.forEach(function (fee) {
              const label = document.createElement('dt');
              label.className = 'col-sm-5 text-secondary fw-normal';
              label.textContent = fee[0];
              const value = document.createElement('dd');
              value.className = 'col-sm-7 fw-semibold';
              value.textContent = fee[1];
              feeList.appendChild(label);
              feeList.appendChild(value);
            });
            campusFeeSummary.appendChild(feeList);
          }
        });

        campusFeeSummary.hidden = false;
      }

      function showStep(index) {
        activeStep = index;
        panels.forEach(function (panel, panelIndex) {
          panel.hidden = panelIndex !== activeStep;
        });
        indicators.forEach(function (indicator, indicatorIndex) {
          indicator.classList.toggle('active', indicatorIndex <= activeStep);
        });
        previousButton.hidden = activeStep === 0;
        nextButton.hidden = activeStep === panels.length - 1;
        submitButton.hidden = activeStep !== panels.length - 1;
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }

      function validatePanel(index) {
        const controls = Array.from(panels[index].querySelectorAll('input, select, textarea'));
        for (const control of controls) {
          if (!control.disabled && !control.checkValidity()) {
            showStep(index);
            control.reportValidity();
            return false;
          }
        }
        if (index === 2 && (campusSelect.value === '' || majorSelects.every(function (select) { return select.disabled; }))) {
          notice.focus();
          return false;
        }
        return true;
      }

      campusSelect.addEventListener('change', function () {
        majorSelects.forEach(function (select) { select.value = ''; });
        updateMajorChoices();
        updateCampusFeeSummary();
      });
      majorSelects.forEach(function (select) {
        select.addEventListener('change', function () {
          updateMajorChoices();
          updateCampusFeeSummary();
        });
      });
      previousButton.addEventListener('click', function () { showStep(Math.max(0, activeStep - 1)); });
      nextButton.addEventListener('click', function () {
        if (validatePanel(activeStep)) showStep(Math.min(panels.length - 1, activeStep + 1));
      });
      form.addEventListener('submit', function (event) {
        for (let index = 0; index < panels.length; index += 1) {
          if (!validatePanel(index)) {
            event.preventDefault();
            return;
          }
        }
      });

      updateMajorChoices();
      updateCampusFeeSummary();
    }());
  </script>
</body>
</html>
