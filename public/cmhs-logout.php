<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard', true, 303);
    exit;
}

if (!cmhs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
}

$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 42000,
    'path' => $cookie['path'],
    'domain' => $cookie['domain'],
    'secure' => $cookie['secure'],
    'httponly' => $cookie['httponly'],
    'samesite' => $cookie['samesite'],
]);
session_destroy();

header('Location: login', true, 303);
exit;
