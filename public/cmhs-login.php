<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';

$campusId = $_GET['kampus'] ?? '';
$campusId = is_string($campusId) && strlen($campusId) <= 120 ? trim($campusId) : '';
if (cmhs_is_authenticated()) {
    $dashboardUrl = cmhs_password_change_required() ? 'password-change' : 'dashboard';
    if (!cmhs_password_change_required() && $campusId !== '') {
        $dashboardUrl .= '?menu=pendaftaran&edit=1&kampus=' . rawurlencode($campusId);
    }
    header('Location: ' . $dashboardUrl, true, 303);
    exit;
}

$mode = $_GET['mode'] ?? ($campusId !== '' ? 'register' : 'login');
$mode = is_string($mode) && $mode === 'register' ? 'register' : 'login';
$errorMessage = $_SESSION['cmhs_auth_error'] ?? null;
unset($_SESSION['cmhs_auth_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $mode === 'register' ? 'Buat Akun' : 'Login Calon Mahasiswa' ?> | Mitra Kampus</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --navy: #0f2b5c; --navy-light: #1e3a8a; }
    body {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 1.25rem;
      background: #f1f1f3;
      color: #172033;
      font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .auth-card {
      width: min(100%, 860px);
      padding: clamp(1.5rem, 5vw, 3.25rem);
      border: 0;
      border-radius: 1.4rem;
      box-shadow: 0 18px 55px rgba(20, 20, 40, .1);
    }
    .form-control {
      min-height: 3.5rem;
      border: 0;
      border-radius: .9rem;
      background: #f1f2f4;
    }
    .btn-navy {
      min-height: 3.5rem;
      border: 0;
      border-radius: .9rem;
      color: #fff;
      background: var(--navy);
      font-weight: 700;
    }
    .btn-navy:hover { color: #fff; background: var(--navy-light); }
  </style>
</head>
<body>
  <main class="card auth-card">
    <a class="text-decoration-none fw-bold text-dark mb-4" href="../">
      MITRA KAMPUS
    </a>
    <h1 class="h3 fw-bold"><?= $mode === 'register' ? 'Buat akun calon mahasiswa' : 'Masuk ke akun PMB Anda' ?></h1>
    <p class="text-secondary mb-4">
      <?= $mode === 'register'
        ? 'Buat akun terlebih dahulu. Setelah masuk, lengkapi data diri, sekolah asal, serta pilihan kampus dan jurusan.'
        : 'Masukkan email atau nomor HP yang terdaftar untuk melanjutkan pengisian formulir.' ?>
    </p>

    <?php if (is_string($errorMessage)): ?>
      <div class="alert alert-danger" role="alert"><?= cmhs_h($errorMessage) ?></div>
    <?php endif; ?>

    <form method="post" action="auth">
      <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
      <input type="hidden" name="mode" value="<?= cmhs_h($mode) ?>">
      <input type="hidden" name="kampus" value="<?= cmhs_h($campusId) ?>">
      <?php if ($mode === 'register'): ?>
        <div class="mb-3">
          <label class="form-label fw-semibold" for="candidate-name">Nama lengkap</label>
          <input class="form-control" id="candidate-name" name="nama_lengkap" type="text" maxlength="120" autocomplete="name" required autofocus>
        </div>
      <?php endif; ?>
      <div class="mb-3">
        <label class="form-label fw-semibold" for="candidate-email"><?= $mode === 'register' ? 'Email' : 'User ID' ?></label>
        <input class="form-control" id="candidate-email" name="<?= $mode === 'register' ? 'email' : 'identifier' ?>" type="<?= $mode === 'register' ? 'email' : 'text' ?>" maxlength="<?= $mode === 'register' ? '190' : '120' ?>" autocomplete="<?= $mode === 'register' ? 'email' : 'username' ?>" placeholder="<?= $mode === 'register' ? 'nama@email.com' : 'Email atau nomor HP' ?>" required <?= $mode === 'login' ? 'autofocus' : '' ?>>
        <?php if ($mode === 'login'): ?>
          <div class="form-text">Gunakan email atau nomor HP yang sudah Anda isi di formulir admisi.</div>
        <?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label fw-semibold" for="candidate-password">Kata sandi</label>
        <input class="form-control" id="candidate-password" name="password" type="password" minlength="<?= $mode === 'register' ? '8' : '1' ?>" maxlength="72" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>" required>
        <?php if ($mode === 'register'): ?>
          <div class="form-text">Gunakan minimal 8 karakter, maksimal 72 byte.</div>
        <?php endif; ?>
      </div>
      <?php if ($mode === 'register'): ?>
        <div class="mb-4">
          <label class="form-label fw-semibold" for="candidate-password-confirmation">Ulangi kata sandi</label>
          <input class="form-control" id="candidate-password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
        </div>
      <?php else: ?>
        <div class="mb-4"></div>
      <?php endif; ?>
      <button class="btn btn-navy w-100" type="submit">
        <?= $mode === 'register' ? 'Buat akun' : 'Login' ?>
      </button>
    </form>

    <div class="d-flex align-items-center gap-3 my-4 text-secondary">
      <hr class="flex-grow-1"><span><?= $mode === 'register' ? 'Sudah punya akun?' : 'Belum punya akun?' ?></span><hr class="flex-grow-1">
    </div>
    <a class="btn <?= $mode === 'register' ? 'btn-outline-secondary' : 'btn-navy' ?> w-100 py-3 fw-semibold"
       href="?mode=<?= $mode === 'register' ? 'login' : 'register' ?><?= $campusId !== '' ? '&amp;kampus=' . rawurlencode($campusId) : '' ?>">
      <?= $mode === 'register' ? 'Login' : 'Daftar di sini' ?>
    </a>
  </main>
</body>
</html>
