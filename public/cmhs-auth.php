<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
session_name('mitra_kampus_cmhs');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function cmhs_is_authenticated(): bool
{
    return isset($_SESSION['cmhs_id'])
        && is_int($_SESSION['cmhs_id'])
        && $_SESSION['cmhs_id'] > 0;
}

function cmhs_password_change_required(): bool
{
    return ($_SESSION['cmhs_must_change_password'] ?? false) === true;
}

function cmhs_csrf_token(): string
{
    if (!isset($_SESSION['cmhs_csrf_token']) || !is_string($_SESSION['cmhs_csrf_token'])) {
        $_SESSION['cmhs_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['cmhs_csrf_token'];
}

function cmhs_csrf_is_valid(mixed $token): bool
{
    return is_string($token)
        && isset($_SESSION['cmhs_csrf_token'])
        && is_string($_SESSION['cmhs_csrf_token'])
        && hash_equals($_SESSION['cmhs_csrf_token'], $token);
}

function cmhs_h(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}
