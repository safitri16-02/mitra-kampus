<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
session_name('mitra_kampus_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function dashboard_credentials(): ?array
{
    $username = getenv('DASHBOARD_USERNAME');
    $passwordHash = getenv('DASHBOARD_PASSWORD_HASH');

    if ($username === false || $username === '') {
        $username = 'cendekiamitrakampus';
    }

    if ($passwordHash === false || $passwordHash === '') {
        $passwordHash = '$2y$10$OXEPlKlfE2zIV8PwdmyUIOsIlthRHoLnFN.wQEll19k7fIaUVdkym';
        //Password: CendekiaMK02
    }

    $passwordInfo = password_get_info($passwordHash);
    if ($passwordInfo['algo'] === null) {
        return null;
    }

    return ['username' => $username, 'password_hash' => $passwordHash];
}

function dashboard_is_authenticated(): bool
{
    return ($_SESSION['dashboard_authenticated'] ?? false) === true;
}

function dashboard_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function dashboard_csrf_is_valid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
