<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';
require_once __DIR__ . '/cmhs-data.php';

if (!cmhs_is_authenticated()) {
    header('Location: login', true, 303);
    exit;
}
if (!cmhs_password_change_required()) {
    header('Location: dashboard', true, 303);
    exit;
}
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$errorMessage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? null;
    $confirmation = $_POST['password_confirmation'] ?? null;

    if (!cmhs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
    } elseif (!is_string($password) || !is_string($confirmation)) {
        http_response_code(400);
        $errorMessage = 'Data kata sandi tidak valid.';
    } else {
        $passwordLength = preg_match_all('/./us', $password, $matches);
        if ($passwordLength === false || $passwordLength < 8 || strlen($password) > 72) {
            $errorMessage = 'Kata sandi baru harus minimal 8 karakter dan maksimal 72 byte.';
        } elseif (!hash_equals($password, $confirmation)) {
            $errorMessage = 'Konfirmasi kata sandi tidak sama.';
        } else {
            try {
                require_once __DIR__ . '/../koneksi.php';
                cmhs_schema_ensure($koneksi);
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if (!is_string($passwordHash)) {
                    throw new RuntimeException('Hash kata sandi tidak dapat dibuat.');
                }
                $update = $koneksi->prepare(
                    'UPDATE `cmhs` SET `password` = ?, `must_change_password` = 0
                    WHERE `id` = ? AND `must_change_password` = 1'
                );
                $update->execute([$passwordHash, $_SESSION['cmhs_id']]);

                if ($update->rowCount() !== 1) {
                    $account = $koneksi->prepare(
                        'SELECT `must_change_password` FROM `cmhs` WHERE `id` = ?'
                    );
                    $account->execute([$_SESSION['cmhs_id']]);
                    $mustChangePassword = $account->fetchColumn();
                    if ($mustChangePassword === false) {
                        $_SESSION = [];
                        session_regenerate_id(true);
                        header('Location: login', true, 303);
                        exit;
                    }
                    $_SESSION = [];
                    session_regenerate_id(true);
                    header('Location: login', true, 303);
                    exit;
                }

                session_regenerate_id(true);
                $_SESSION['cmhs_must_change_password'] = false;
                $_SESSION['cmhs_csrf_token'] = bin2hex(random_bytes(32));
                header('Location: dashboard', true, 303);
                exit;
            } catch (PDOException $exception) {
                error_log('CMHS password change failed: ' . $exception->getMessage());
                $errorMessage = 'Kata sandi belum dapat diperbarui. Silakan coba lagi.';
            } catch (RuntimeException $exception) {
                error_log('CMHS password change failed: ' . $exception->getMessage());
                $errorMessage = 'Kata sandi belum dapat diperbarui. Silakan coba lagi.';
            }
        }
    }
}

header('Cache-Control: no-store, private');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Ganti Kata Sandi | Mitra Kampus</title>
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
      width: min(100%, 560px);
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
    <a class="text-decoration-none fw-bold text-dark mb-4" href="../">MITRA KAMPUS</a>
    <h1 class="h3 fw-bold">Buat kata sandi baru</h1>
    <p class="text-secondary mb-4">Kata sandi sementara hanya untuk masuk kali ini. Buat kata sandi baru untuk melanjutkan ke dashboard.</p>
    <?php if (is_string($errorMessage)): ?>
      <div class="alert alert-danger" role="alert"><?= cmhs_h($errorMessage) ?></div>
    <?php endif; ?>
    <form method="post" action="password-change">
      <input type="hidden" name="csrf_token" value="<?= cmhs_h(cmhs_csrf_token()) ?>">
      <div class="mb-3">
        <label class="form-label fw-semibold" for="candidate-password">Kata sandi baru</label>
        <input class="form-control" id="candidate-password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required autofocus>
        <div class="form-text">Minimal 8 karakter dan maksimal 72 byte.</div>
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold" for="candidate-password-confirmation">Ulangi kata sandi baru</label>
        <input class="form-control" id="candidate-password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      </div>
      <button class="btn btn-navy w-100" type="submit">Simpan kata sandi baru</button>
    </form>
  </main>
</body>
</html>
