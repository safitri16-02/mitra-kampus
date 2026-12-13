<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dashboard-data.php';

if (!dashboard_is_authenticated()) {
    header('Location: auth');
    exit;
}

$sections = [
    'dashboard' => [
        'title' => 'Dashboard',
        'description' => 'Ringkasan akun CMHS, pertumbuhan, persebaran lokasi, kampus mitra, dan jurusan.',
        'icon' => 'bi-speedometer2',
    ],
    'cmhs' => [
        'title' => 'Pendaftar CMHS',
        'description' => 'Periksa data calon mahasiswa dan dokumen pendaftaran secara manual.',
        'icon' => 'bi-people',
    ],
    'pemeriksaan' => [
        'title' => 'Pemeriksaan',
        'description' => 'Lihat dokumen pendaftar yang perlu diperiksa, termasuk bukti pembayaran.',
        'icon' => 'bi-clipboard-check',
    ],
    'kampus' => [
        'table' => 'kampus',
        'title' => 'Kampus Mitra',
        'description' => 'Kelola profil kampus, logo, lokasi, dan jalur penerimaan.',
        'icon' => 'bi-buildings',
    ],
    'jurusan' => [
        'table' => 'jurusan',
        'title' => 'Jurusan',
        'description' => 'Kelola jurusan dan rincian biaya setiap program.',
        'icon' => 'bi-journal-bookmark',
        'fields' => [
            ['key' => 'campus_id', 'label' => 'Kampus mitra', 'max' => 10, 'required' => true],
            ['key' => 'nama', 'label' => 'Nama jurusan', 'max' => 120, 'required' => true],
            ['key' => 'deskripsi', 'label' => 'Deskripsi', 'max' => 800, 'required' => false],
            ['key' => 'biaya_pendaftaran', 'label' => 'Biaya pendaftaran', 'max' => 80, 'required' => false],
            ['key' => 'biaya_awal', 'label' => 'Biaya awal', 'max' => 80, 'required' => false],
            ['key' => 'biaya', 'label' => 'Biaya per bulan', 'max' => 80, 'required' => false],
            ['key' => 'biaya_per_semester', 'label' => 'Biaya per semester', 'max' => 80, 'required' => false],
        ],
    ],
    'lokasi' => [
        'table' => 'lokasi',
        'title' => 'Lokasi',
        'description' => 'Kelola daftar kota dan provinsi lokasi kampus.',
        'icon' => 'bi-geo-alt',
        'fields' => [
            ['key' => 'nama', 'label' => 'Nama kota', 'max' => 100, 'required' => true],
            ['key' => 'provinsi', 'label' => 'Provinsi', 'max' => 100, 'required' => true],
        ],
    ],
];

$sectionViews = [
    'dashboard' => 'dashboard.php',
    'cmhs' => 'cmhs.php',
    'pemeriksaan' => 'pemeriksaan.php',
    'kampus' => 'kampus.php',
    'jurusan' => 'jurusan.php',
    'lokasi' => 'lokasi.php',
];

$activeSection = $_GET['menu'] ?? 'dashboard';
if (!is_string($activeSection) || !isset($sections[$activeSection])) {
    http_response_code(404);
    $activeSection = 'dashboard';
}

$sectionConfig = $sections[$activeSection];
$records = null;
$dashboardAnalytics = null;
$errorMessage = null;
$formValues = [];
$formRecordId = '';

if ($activeSection === 'kampus') {
    $flashError = $_SESSION['dashboard_kampus_error'] ?? null;
    $flashValues = $_SESSION['dashboard_kampus_form_values'] ?? null;
    unset($_SESSION['dashboard_kampus_error'], $_SESSION['dashboard_kampus_form_values']);

    if (is_string($flashError)) {
        $errorMessage = $flashError;
    }
    if (is_array($flashValues)) {
        $formValues = $flashValues;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['menu'] ?? null) === 'kampus') {
    $activeSection = 'kampus';
    $sectionConfig = $sections[$activeSection];
    http_response_code(400);
    $errorMessage = 'Gunakan formulir khusus pada halaman Kampus Mitra untuk mengelola data kampus.';
}

try {
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);
    $records = dashboard_data_read($koneksi, $sections);
    if ($activeSection === 'dashboard') {
        require_once __DIR__ . '/cmhs-data.php';
        require_once __DIR__ . '/pendaftaran-data.php';
        cmhs_schema_ensure($koneksi);
        pendaftaran_schema_ensure($koneksi);
        $dashboardAnalytics = dashboard_analytics_read($koneksi);
    }
    if (in_array($activeSection, ['cmhs', 'pemeriksaan'], true)) {
        require_once __DIR__ . '/cmhs-data.php';
        require_once __DIR__ . '/pendaftaran-data.php';
        require_once __DIR__ . '/pembayaran-data.php';
        cmhs_schema_ensure($koneksi);
        pendaftaran_schema_ensure($koneksi);
        pembayaran_schema_ensure($koneksi);
        $records['cmhs'] = $koneksi->query(
            'SELECT c.`id` AS `cmhs_id`, c.`nama_lengkap` AS `nama_akun`,
                c.`email`, c.`created_at` AS `akun_dibuat`,
                p.`id` AS `pendaftaran_id`, p.`nama_lengkap`, p.`no_hp_aktif`,
                p.`whatsapp`, p.`jenis_kelamin`, p.`kewarganegaraan`,
                p.`kebutuhan_khusus`, p.`kota`, p.`kota_sekolah`,
                p.`sekolah_asal`, p.`jurusan_sekolah`, p.`sumber_nilai`,
                p.`nilai_rata_rata`, p.`kampus_id`,
                p.`jurusan_pilihan_1`, p.`jurusan_pilihan_2`,
                p.`jurusan_pilihan_3`, p.`jurusan_pilihan_4`,
                p.`kampus_nama` AS `kampus_lama`,
                p.`jurusan_nama` AS `jurusan_lama`,
                COALESCE(k.`nama`, p.`kampus_nama`) AS `kampus_nama`,
                COALESCE(j1.`nama`, p.`jurusan_nama`) AS `jurusan_pilihan_1_nama`,
                j2.`nama` AS `jurusan_pilihan_2_nama`,
                j3.`nama` AS `jurusan_pilihan_3_nama`,
                j4.`nama` AS `jurusan_pilihan_4_nama`,
                p.`file_nilai` <> \'\' AS `ada_file_nilai`,
                p.`file_ijazah` <> \'\' AS `ada_file_ijazah`,
                p.`created_at` AS `pendaftaran_dibuat`
            FROM `cmhs` c
            LEFT JOIN `pendaftaran` p ON p.`cmhs_id` = c.`id`
            LEFT JOIN `kampus` k ON k.`id` = p.`kampus_id`
            LEFT JOIN `jurusan` j1 ON j1.`id` = p.`jurusan_pilihan_1`
            LEFT JOIN `jurusan` j2 ON j2.`id` = p.`jurusan_pilihan_2`
            LEFT JOIN `jurusan` j3 ON j3.`id` = p.`jurusan_pilihan_3`
            LEFT JOIN `jurusan` j4 ON j4.`id` = p.`jurusan_pilihan_4`
            ORDER BY c.`created_at` DESC, c.`id` DESC'
        )->fetchAll();
        $records['payments'] = $koneksi->query(
            'SELECT b.`id`, b.`pendaftaran_id`, p.`cmhs_id`,
                b.`tanggal_pembayaran`, b.`nominal`, b.`status`, b.`catatan_admin`,
                b.`file_bukti` <> \'\' AS `ada_file_bukti`
            FROM `pembayaran` b
            INNER JOIN `pendaftaran` p ON p.`id` = b.`pendaftaran_id`
            ORDER BY b.`created_at` DESC, b.`id` DESC'
        )->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Dashboard database access failed: ' . $exception->getMessage());
    $errorMessage = 'Database dashboard tidak dapat diakses. Periksa koneksi dan konfigurasi database.';
} catch (RuntimeException $exception) {
    error_log('Dashboard data read failed: ' . $exception->getMessage());
    $errorMessage = 'Data dashboard tidak dapat dibaca. Periksa struktur database.';
}

$cmhsCampusFilter = null;
$cmhsSelectedCampus = null;
$cmhsCampusFilterInvalid = false;
if ($activeSection === 'cmhs' && isset($_GET['kampus']) && $_GET['kampus'] !== '') {
    $campusFilterValue = $_GET['kampus'];
    if (is_string($campusFilterValue) && $campusFilterValue === 'unassigned') {
        $cmhsCampusFilter = 'unassigned';
    } elseif (is_string($campusFilterValue)) {
        $campusFilterId = filter_var(
            $campusFilterValue,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($campusFilterId !== false && $records !== null) {
            foreach ($records['kampus'] as $campusRecord) {
                if ((int) $campusRecord['id'] === $campusFilterId) {
                    $cmhsCampusFilter = (string) $campusFilterId;
                    $cmhsSelectedCampus = $campusRecord;
                    break;
                }
            }
        }
        if ($cmhsSelectedCampus === null) {
            $cmhsCampusFilterInvalid = true;
        }
    } else {
        $cmhsCampusFilterInvalid = true;
    }

    if ($cmhsCampusFilterInvalid) {
        http_response_code(404);
        $errorMessage = 'Kampus yang dipilih tidak ditemukan.';
    }
}
$cmhsCampusQuery = $cmhsCampusFilter === null
    ? ''
    : '&kampus=' . rawurlencode($cmhsCampusFilter);
$cmhsKnownCampusIds = [];
if ($records !== null) {
    foreach ($records['kampus'] as $campusRecord) {
        $cmhsKnownCampusIds[(string) $campusRecord['id']] = true;
    }
}

$isPaymentReviewPost = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['menu'] ?? null) === 'cmhs'
    && ($_POST['action'] ?? null) === 'review-payment';
$isCmhsPasswordResetPost = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['menu'] ?? null) === 'cmhs'
    && ($_POST['action'] ?? null) === 'reset-cmhs-password';
if ($isPaymentReviewPost) {
    $activeSection = 'cmhs';
    $sectionConfig = $sections[$activeSection];
    $candidateIdValue = $_POST['candidate_id'] ?? null;
    $candidateId = is_string($candidateIdValue)
        ? filter_var($candidateIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $paymentIdValue = $_POST['payment_id'] ?? null;
    $paymentId = is_string($paymentIdValue)
        ? filter_var($paymentIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    $paymentStatus = $_POST['status'] ?? null;
    $paymentNote = $_POST['catatan_admin'] ?? null;

    if ($records === null) {
        http_response_code(500);
        $errorMessage = 'Data pembayaran tidak dapat dimuat.';
    } elseif (!dashboard_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
    } elseif ($candidateId === false || $paymentId === false) {
        http_response_code(400);
        $errorMessage = 'Data pembayaran yang dipilih tidak valid.';
    } elseif (!is_string($paymentStatus)
        || !in_array($paymentStatus, ['Menunggu verifikasi', 'Terverifikasi', 'Perlu perbaikan'], true)
        || !is_string($paymentNote)
    ) {
        http_response_code(400);
        $errorMessage = 'Status atau catatan pemeriksaan tidak valid.';
    } else {
        $paymentNote = trim($paymentNote);
        $noteLength = preg_match_all('/./us', $paymentNote, $matches);
        if ($noteLength === false || $noteLength > 1000) {
            http_response_code(400);
            $errorMessage = 'Catatan pemeriksaan maksimal 1.000 karakter.';
        } else {
            try {
                $updatePayment = $koneksi->prepare(
                    'UPDATE `pembayaran` b
                    INNER JOIN `pendaftaran` p ON p.`id` = b.`pendaftaran_id`
                    SET b.`status` = ?, b.`catatan_admin` = ?
                    WHERE b.`id` = ? AND p.`cmhs_id` = ?'
                );
                $updatePayment->execute([
                    $paymentStatus,
                    $paymentNote === '' ? null : $paymentNote,
                    $paymentId,
                    $candidateId,
                ]);
                if ($updatePayment->rowCount() === 0) {
                    $paymentExists = $koneksi->prepare(
                        'SELECT 1 FROM `pembayaran` b
                        INNER JOIN `pendaftaran` p ON p.`id` = b.`pendaftaran_id`
                        WHERE b.`id` = ? AND p.`cmhs_id` = ? LIMIT 1'
                    );
                    $paymentExists->execute([$paymentId, $candidateId]);
                    if ($paymentExists->fetchColumn() === false) {
                        http_response_code(404);
                        $errorMessage = 'Bukti pembayaran tidak ditemukan.';
                    }
                }

                if ($errorMessage === null) {
                    header(
                        'Location: dashboard?menu=cmhs&lihat=' . $candidateId
                            . $cmhsCampusQuery . '&status=payment-updated',
                        true,
                        303
                    );
                    exit;
                }
            } catch (PDOException $exception) {
                error_log('Admin payment review failed: ' . $exception->getMessage());
                $errorMessage = 'Pemeriksaan pembayaran belum dapat disimpan.';
            }
        }
    }
}

if ($isCmhsPasswordResetPost) {
    $activeSection = 'cmhs';
    $sectionConfig = $sections[$activeSection];
    $candidateIdValue = $_POST['candidate_id'] ?? null;
    $candidateId = is_string($candidateIdValue)
        ? filter_var($candidateIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if ($records === null) {
        http_response_code(500);
        $errorMessage = 'Data akun CMHS tidak dapat dimuat.';
    } elseif (!dashboard_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
    } elseif ($candidateId === false) {
        http_response_code(400);
        $errorMessage = 'Akun CMHS yang dipilih tidak valid.';
    } else {
        $temporaryPassword = bin2hex(random_bytes(12));
        $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
        if (!is_string($passwordHash)) {
            $errorMessage = 'Password sementara tidak dapat dibuat.';
        } else {
            try {
                $updatePassword = $koneksi->prepare(
                    'UPDATE `cmhs` SET `password` = ?, `must_change_password` = 1 WHERE `id` = ?'
                );
                $updatePassword->execute([$passwordHash, $candidateId]);
                if ($updatePassword->rowCount() === 0) {
                    $accountExists = $koneksi->prepare('SELECT 1 FROM `cmhs` WHERE `id` = ?');
                    $accountExists->execute([$candidateId]);
                    if ($accountExists->fetchColumn() === false) {
                        http_response_code(404);
                        $errorMessage = 'Akun CMHS tidak ditemukan.';
                    }
                }

                if ($errorMessage === null) {
                    $_SESSION['dashboard_cmhs_reset_credentials'] = [
                        'candidate_id' => $candidateId,
                        'temporary_password' => $temporaryPassword,
                    ];
                    header('Cache-Control: no-store, private');
                    header(
                        'Location: dashboard?menu=cmhs&lihat=' . $candidateId . $cmhsCampusQuery,
                        true,
                        303
                    );
                    exit;
                }
            } catch (PDOException | RuntimeException $exception) {
                error_log('CMHS password reset failed: ' . $exception->getMessage());
                $errorMessage = 'Password sementara belum dapat dibuat. Silakan coba lagi.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && $records !== null
    && ($_POST['menu'] ?? null) !== 'kampus'
    && !$isPaymentReviewPost
    && !$isCmhsPasswordResetPost
) {
    $postedSection = $_POST['menu'] ?? null;
    $action = $_POST['action'] ?? null;
    $recordId = $_POST['record_id'] ?? '';

    if (!dashboard_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
    } elseif (!is_string($postedSection)
        || !isset($sections[$postedSection]['table'])
        || !is_string($action)
    ) {
        http_response_code(400);
        $errorMessage = 'Permintaan tidak valid.';
    } elseif (!is_string($recordId)
        || ($recordId !== '' && filter_var($recordId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false)
    ) {
        http_response_code(400);
        $errorMessage = 'Data yang dipilih tidak valid.';
    } else {
        $activeSection = $postedSection;
        $sectionConfig = $sections[$activeSection];
        $formRecordId = $recordId;

        if ($action === 'delete') {
            if ($recordId === '') {
                http_response_code(400);
                $errorMessage = 'Pilih data yang akan dihapus.';
            } else {
                try {
                    dashboard_data_delete($koneksi, $sectionConfig['table'], (int) $recordId);
                    header('Location: dashboard?menu=' . rawurlencode($activeSection) . '&status=deleted', true, 303);
                    exit;
                } catch (PDOException | RuntimeException $exception) {
                    error_log('Dashboard delete failed: ' . $exception->getMessage());
                    $errorMessage = 'Data tidak berhasil dihapus. Silakan coba lagi.';
                }
            }
        } elseif ($action === 'save') {
            $values = [];
            foreach ($sectionConfig['fields'] as $field) {
                $value = $_POST[$field['key']] ?? '';
                if (!is_string($value)) {
                    $errorMessage = 'Isi formulir tidak valid.';
                    break;
                }

                $value = trim($value);
                $formValues[$field['key']] = $value;
                if ($field['required'] && $value === '') {
                    $errorMessage = $field['label'] . ' wajib diisi.';
                    break;
                }

                if (strlen($value) > $field['max']) {
                    $errorMessage = $field['label'] . ' terlalu panjang.';
                    break;
                }

                $values[$field['key']] = $value;
            }

            if ($errorMessage === null) {
                if ($activeSection === 'jurusan') {
                    $campusId = filter_var(
                        $values['campus_id'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );
                    if ($campusId === false) {
                        $errorMessage = 'Pilih kampus mitra yang valid.';
                    } else {
                        $campusExists = $koneksi->prepare('SELECT 1 FROM `kampus` WHERE `id` = ?');
                        $campusExists->execute([$campusId]);
                        if ($campusExists->fetchColumn() === false) {
                            $errorMessage = 'Kampus mitra yang dipilih tidak ditemukan.';
                        } else {
                            $campusTrack = $koneksi->prepare('SELECT `jalur` FROM `kampus` WHERE `id` = ?');
                            $campusTrack->execute([$campusId]);
                            $track = $campusTrack->fetchColumn();
                            $values['campus_id'] = $campusId;
                            $formValues['campus_id'] = (string) $campusId;
                            if ($track === 'reguler') {
                                foreach (['biaya_pendaftaran' => 'Biaya pendaftaran', 'biaya_awal' => 'Biaya awal'] as $feeKey => $feeLabel) {
                                    if ($values[$feeKey] === '') {
                                        $errorMessage = $feeLabel . ' wajib diisi untuk jalur reguler.';
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($errorMessage === null) {
                try {
                    $wasEditing = $recordId !== '';
                    dashboard_data_save(
                        $koneksi,
                        $sectionConfig['table'],
                        $wasEditing ? (int) $recordId : null,
                        $values
                    );

                    $status = $wasEditing ? 'updated' : 'created';
                    header('Location: dashboard?menu=' . rawurlencode($activeSection) . '&status=' . $status, true, 303);
                    exit;
                } catch (PDOException | RuntimeException $exception) {
                    error_log('Dashboard save failed: ' . $exception->getMessage());
                    $errorMessage = 'Data tidak berhasil disimpan. Silakan coba lagi.';
                }
            }
        } else {
            http_response_code(400);
            $errorMessage = 'Aksi tidak dikenali.';
        }
    }
}

$editingRecord = null;
if ($records !== null
    && isset($records[$activeSection])
    && $formRecordId === ''
    && isset($_GET['edit'])
    && is_string($_GET['edit'])
) {
    foreach ($records[$activeSection] as $record) {
        if ((string) ($record['id'] ?? '') === $_GET['edit']) {
            $editingRecord = $record;
            $formRecordId = $_GET['edit'];
            break;
        }
    }

    if ($editingRecord === null) {
        $errorMessage = 'Data yang dipilih untuk diubah tidak ditemukan.';
    }
}

if ($editingRecord !== null) {
    $formValues = array_merge($editingRecord, $formValues);
}

$cmhsDetail = null;
if ($activeSection === 'cmhs' && array_key_exists('lihat', $_GET)) {
    $detailValue = $_GET['lihat'];
    $detailId = is_string($detailValue)
        ? filter_var($detailValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
    if ($detailId === false) {
        http_response_code(400);
        $errorMessage = 'Data pendaftar yang dipilih tidak valid.';
    } elseif ($records !== null) {
        foreach ($records['cmhs'] as $candidate) {
            $candidateCampusId = $candidate['kampus_id'] ?? null;
            $matchesCampusFilter = $cmhsCampusFilter === null
                || ($cmhsCampusFilter === 'unassigned'
                    && ($candidateCampusId === null
                        || $candidateCampusId === ''
                        || !isset($cmhsKnownCampusIds[(string) $candidateCampusId])))
                || ($cmhsCampusFilter !== 'unassigned'
                    && (string) $candidateCampusId === $cmhsCampusFilter);
            if ((int) $candidate['cmhs_id'] === $detailId && $matchesCampusFilter) {
                $cmhsDetail = $candidate;
                break;
            }
        }
        $paymentRecords = [];
        if ($cmhsDetail !== null && !empty($cmhsDetail['pendaftaran_id']) && $records !== null) {
            $paymentRecords = array_values(array_filter(
                $records['payments'],
                static fn (array $payment): bool => (int) $payment['pendaftaran_id'] === (int) $cmhsDetail['pendaftaran_id']
            ));
        }
        if ($cmhsDetail === null) {
            http_response_code(404);
            $errorMessage = 'Data pendaftar tidak ditemukan.';
        }
    }
}

$cmhsTemporaryPassword = null;
$resetCredentials = $_SESSION['dashboard_cmhs_reset_credentials'] ?? null;
unset($_SESSION['dashboard_cmhs_reset_credentials']);
if ($cmhsDetail !== null
    && is_array($resetCredentials)
    && (int) ($resetCredentials['candidate_id'] ?? 0) === (int) $cmhsDetail['cmhs_id']
    && is_string($resetCredentials['temporary_password'] ?? null)
) {
    $cmhsTemporaryPassword = $resetCredentials['temporary_password'];
    header('Cache-Control: no-store, private');
}

$campusCountsByProvince = [];
if ($records !== null) {
    foreach ($records['kampus'] as $campus) {
        $province = trim((string) ($campus['provinsi'] ?? ''));
        if ($province === '') {
            $province = 'Belum ditentukan';
        }
        $campusCountsByProvince[$province] = ($campusCountsByProvince[$province] ?? 0) + 1;
    }
    ksort($campusCountsByProvince, SORT_NATURAL | SORT_FLAG_CASE);
}

$statusMessages = [
    'created' => 'Data berhasil ditambahkan.',
    'updated' => 'Perubahan berhasil disimpan.',
    'deleted' => 'Data berhasil dihapus.',
    'payment-updated' => 'Pemeriksaan pembayaran berhasil disimpan.',
];
$status = $_GET['status'] ?? '';
$successMessage = is_string($status) && isset($statusMessages[$status])
    ? $statusMessages[$status]
    : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= dashboard_h($sectionConfig['title']) ?> | Dashboard Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
  <style>
    :root {
      --navy: #0f2b5c;
      --ink: #1e293b;
      --muted: #64748b;
      --border: #e2e8f0;
    }

    body {
      min-height: 100vh;
      color: var(--ink);
      background: #f1f1f3;
      font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .admin-layout { min-height: 100vh; display: grid; grid-template-columns: 260px minmax(0, 1fr); }
    .admin-sidebar { display: flex; flex-direction: column; padding: 1.5rem 1rem; color: #fff; background: var(--navy); }
    .admin-brand { display: flex; align-items: center; gap: .75rem; color: #fff; text-decoration: none; font-weight: 800; }
    .admin-brand:hover { color: #fff; }
    .admin-brand-mark { display: grid; width: 2.5rem; height: 2.5rem; place-items: center; border: 1px solid rgba(255,255,255,.35); border-radius: .8rem; }
    .admin-nav { display: grid; gap: .45rem; margin-top: 2.5rem; }
    .admin-sidebar-note { margin-top: auto; padding: 1rem .75rem 0; color: rgba(255,255,255,.72); font-size: .82rem; }
    .admin-main { min-width: 0; }
    .admin-topbar { display: flex; justify-content: flex-end; align-items: center; gap: 1rem; min-height: 4.5rem; padding: .75rem 2rem; background: #fff; border-bottom: 1px solid #e5e7eb; }
    .admin-content { width: min(calc(100% - 2rem), 1440px); margin: 2rem auto; }
    .admin-logout { border-color: var(--navy); color: var(--navy); font-weight: 600; }
    .admin-logout:hover { border-color: var(--navy); color: #fff; background: var(--navy); }
    .dashboard-card {
      border: 1px solid var(--border);
      border-radius: 1rem;
      background: #fff;
      box-shadow: 0 8px 24px rgba(15, 43, 92, .05);
    }

    .sidebar-link {
      display: flex;
      align-items: center;
      gap: .75rem;
      padding: .8rem 1rem;
      border-radius: .75rem;
      color: rgba(255,255,255,.82);
      font-weight: 600;
      text-decoration: none;
    }

    .sidebar-link:hover, .sidebar-link.active { color: #fff; background: rgba(255,255,255,.16); }
    .sidebar-link.active { box-shadow: inset 3px 0 #fff; }
    .form-control { border-color: #cbd5e1; border-radius: .7rem; }
    .form-control:focus { border-color: #647da8; box-shadow: 0 0 0 .2rem rgba(15, 43, 92, .1); }
    .btn-navy { color: #fff; background: var(--navy); }
    .btn-navy:hover { color: #fff; background: #1e3a8a; }
    .table > :not(caption) > * > * { padding: .85rem .75rem; vertical-align: middle; }
    .description-cell { min-width: 220px; max-width: 360px; }
    .campus-logo-preview, .campus-logo-thumbnail {
      width: 4.5rem;
      height: 4.5rem;
      border: 1px solid var(--border);
      border-radius: .75rem;
      background: #fff;
      object-fit: contain;
      padding: .25rem;
    }
    .campus-logo-thumbnail { width: 3.25rem; height: 3.25rem; }
    .dt-container .dt-search input,
    .dt-container .dt-length select {
      border: 1px solid #cbd5e1;
      border-radius: .55rem;
      padding: .4rem .6rem;
    }

    @media (max-width: 767.98px) {
      .admin-layout { grid-template-columns: 1fr; }
      .admin-sidebar { padding: .9rem; }
      .admin-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .35rem; margin-top: 1rem; }
      .sidebar-link { padding: .7rem .6rem; font-size: .85rem; }
      .admin-sidebar-note { display: none; }
      .admin-topbar { min-height: 3.75rem; padding: .65rem 1rem; }
      .admin-content { width: min(calc(100% - 1.25rem), 1440px); margin: 1.25rem auto; }
    }
  </style>
</head>
<body>
  <div class="admin-layout">
    <aside class="admin-sidebar">
      <a class="admin-brand" href="dashboard">
        <span class="admin-brand-mark" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
        <span>Mitra Kampus<small class="d-block fw-normal opacity-75">Portal Administrator</small></span>
      </a>
      <nav class="admin-nav" aria-label="Menu pengelolaan">
        <?php foreach ($sections as $sectionId => $section): ?>
          <a class="sidebar-link<?= $activeSection === $sectionId ? ' active' : '' ?>" href="dashboard?menu=<?= dashboard_h($sectionId) ?>"<?= $activeSection === $sectionId ? ' aria-current="page"' : '' ?>>
            <i class="bi <?= dashboard_h($section['icon']) ?>" aria-hidden="true"></i>
            <span><?= dashboard_h($section['title']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="admin-sidebar-note">Kelola kampus dan periksa data calon mahasiswa.</div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <span class="small text-secondary">Area Administrator</span>
      <form method="post" action="logout">
        <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
        <button class="btn btn-outline-secondary admin-logout btn-sm" type="submit">
          <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Keluar
        </button>
      </form>
      </header>

      <main class="admin-content">
        <header class="mb-4">
          <h1 class="h2 fw-bold mb-2"><?= dashboard_h($sectionConfig['title']) ?></h1>
          <p class="text-secondary mb-0"><?= dashboard_h($sectionConfig['description']) ?></p>
        </header>

        <?php if ($successMessage !== null): ?>
          <div class="alert alert-success" role="status"><?= dashboard_h($successMessage) ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== null): ?>
          <div class="alert alert-danger" role="alert"><?= dashboard_h($errorMessage) ?></div>
        <?php endif; ?>

        <?php if ($records === null): ?>
          <section class="dashboard-card p-4">
            <p class="mb-0 text-secondary">Pengelolaan data tidak tersedia sampai masalah koneksi database diperbaiki.</p>
          </section>
        <?php else: ?>
          <?php require __DIR__ . '/dashboard-views/' . $sectionViews[$activeSection]; ?>
        <?php endif; ?>
      </main>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
  <script>
    const tableLanguage = {
      emptyTable: 'Belum ada data.',
      info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
      infoEmpty: 'Belum ada data.',
      infoFiltered: '(disaring dari _MAX_ data)',
      lengthMenu: 'Tampilkan _MENU_ data',
      search: 'Cari:',
      zeroRecords: 'Data tidak ditemukan',
      paginate: {
        first: 'Pertama',
        last: 'Terakhir',
        next: 'Berikutnya',
        previous: 'Sebelumnya'
      }
    };

    if (typeof DataTable === 'undefined') {
      console.error('DataTables tidak berhasil dimuat.');
    } else {
      const tablesWithActions = ['kampus', 'jurusan', 'lokasi', 'cmhs', 'pemeriksaan', 'payments'];
      document.querySelectorAll('[data-datatable]').forEach(function (table) {
        new DataTable(table, {
          pageLength: 10,
          lengthMenu: [10, 25, 50],
          language: tableLanguage,
          columnDefs: [
            ...(tablesWithActions.includes(table.dataset.datatable)
              ? [{ targets: -1, orderable: false, searchable: false }]
              : []),
            ...(table.dataset.datatable === 'kampus'
              ? [{ targets: 0, orderable: false, searchable: false }]
              : [])
          ]
        });
      });
    }

    if (typeof bootstrap === 'undefined') {
      console.error('Bootstrap tidak berhasil dimuat.');
    } else {
      document.querySelectorAll('[data-modal-open="true"]').forEach(function (modal) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
      });
    }
  </script>
</body>
</html>
