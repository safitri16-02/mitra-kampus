<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (dashboard_is_authenticated()) {
    header('Location: dashboard');
    exit;
}

$credentials = dashboard_credentials();
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!dashboard_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $errorMessage = 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.';
    } elseif ($credentials === null) {
        http_response_code(503);
        $errorMessage = 'Login belum dikonfigurasi. Hubungi administrator situs.';
    } else {
        $username = $_POST['username'] ?? null;
        $password = $_POST['password'] ?? null;
        $usernameIsValid = is_string($username) && hash_equals($credentials['username'], $username);
        $passwordIsValid = is_string($password) && password_verify($password, $credentials['password_hash']);

        if ($usernameIsValid && $passwordIsValid) {
            session_regenerate_id(true);
            $_SESSION['dashboard_authenticated'] = true;
            header('Location: dashboard');
            exit;
        }

        $errorMessage = 'Nama pengguna atau kata sandi salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Login Admin | MITRA KAMPUS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      color-scheme: light;
      --navy: #0f2b5c;
      --navy-dark: #091a38;
      --amber: #f59e0b;
      --ink: #1e293b;
    }

    body {
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 1.5rem;
      color: var(--ink);
      background:
        radial-gradient(ellipse at 12% 15%, rgba(245, 158, 11, .13), transparent 34rem),
        radial-gradient(ellipse at 90% 85%, rgba(30, 58, 138, .12), transparent 32rem),
        #f4f7fb;
      font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .login-card {
      width: min(100%, 980px);
      overflow: hidden;
      border: 1px solid #e2e8f0;
      border-radius: 1.5rem;
      background: #fff;
      box-shadow: 0 24px 70px rgba(15, 43, 92, .12);
    }

    .login-aside {
      min-height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: clamp(2rem, 5vw, 3.5rem);
      color: #fff;
      background: linear-gradient(145deg, var(--navy), var(--navy-dark));
    }

    .brand-mark {
      width: 3rem;
      height: 3rem;
      display: grid;
      place-items: center;
      border-radius: .9rem;
      color: var(--navy);
      background: var(--amber);
      font-size: 1.4rem;
    }

    .login-form-wrap {
      padding: clamp(2rem, 6vw, 4.5rem);
    }

    .form-control {
      min-height: 3.2rem;
      border-color: #cbd5e1;
      border-radius: .75rem;
    }

    .form-control:focus {
      border-color: #647da8;
      box-shadow: 0 0 0 .22rem rgba(15, 43, 92, .12);
    }

    .btn-login {
      min-height: 3.2rem;
      border: 0;
      border-radius: .75rem;
      color: #fff;
      background: var(--navy);
      font-weight: 700;
    }

    .btn-login:hover, .btn-login:focus {
      color: #fff;
      background: #1e3a8a;
    }

    @media (max-width: 767.98px) {
      .login-aside {
        min-height: auto;
        gap: 2rem;
        padding: 1.75rem;
      }
    }
  </style>
</head>
<body>
  <main class="login-card">
    <div class="row g-0">
      <section class="col-md-5 login-aside" aria-label="Informasi MITRA KAMPUS">
        <div>
          <a href="./index.html" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill" aria-hidden="true"></i></span>
            <span class="fw-bold">MITRA KAMPUS</span>
          </a>
        </div>
        <div>
          <p class="text-uppercase fw-bold mb-2" style="color:#fbbf24;letter-spacing:.12em;font-size:.75rem;">Area administrator</p>
          <h1 class="h2 text-white fw-bold mb-3">Kelola informasi kampus mitra.</h1>
          <p class="mb-0 text-white-50">Masuk untuk membuka dashboard administrasi MITRA KAMPUS.</p>
        </div>
        <a href="./index.html" class="text-white-50 text-decoration-none small">
          <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke situs
        </a>
      </section>

      <section class="col-md-7 login-form-wrap">
        <div class="mx-auto" style="max-width:420px;">
          <p class="text-uppercase fw-bold text-secondary mb-2" style="letter-spacing:.1em;font-size:.75rem;">Dashboard</p>
          <h2 class="h3 fw-bold mb-2">Login Admin</h2>
          <p class="text-secondary mb-4">Masukkan akun administrator untuk melanjutkan.</p>

          <?php if ($credentials === null): ?>
            <div class="alert alert-warning" role="status">
              Login belum dikonfigurasi. Administrator perlu mengatur variabel <code>DASHBOARD_USERNAME</code> dan <code>DASHBOARD_PASSWORD_HASH</code> pada server.
            </div>
          <?php endif; ?>

          <?php if ($errorMessage !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
          <?php endif; ?>

          <form method="post" action="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(dashboard_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="mb-3">
              <label for="username" class="form-label fw-semibold">Nama pengguna</label>
              <input type="text" class="form-control" id="username" name="username" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
              <label for="password" class="form-label fw-semibold">Kata sandi</label>
              <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-login w-100">
              Masuk ke dashboard <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </button>
          </form>
        </div>
      </section>
    </div>
  </main>
</body>
</html>
