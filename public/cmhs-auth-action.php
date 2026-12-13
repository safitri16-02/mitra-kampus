<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';
require_once __DIR__ . '/cmhs-data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Metode tidak diizinkan.';
    exit;
}

function cmhs_auth_fail(string $message, string $mode, string $campusId): never
{
    $_SESSION['cmhs_auth_error'] = $message;
    $query = http_build_query([
        'mode' => $mode === 'register' ? 'register' : 'login',
        'kampus' => $campusId,
    ]);
    header('Location: login?' . $query, true, 303);
    exit;
}

$mode = $_POST['mode'] ?? '';
$mode = is_string($mode) && $mode === 'register' ? 'register' : 'login';
$campusId = $_POST['kampus'] ?? '';
$campusId = is_string($campusId) && strlen($campusId) <= 120 ? trim($campusId) : '';

if (!cmhs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    cmhs_auth_fail('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.', $mode, $campusId);
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
if (!is_string($password)) {
    cmhs_auth_fail('Data login tidak valid.', $mode, $campusId);
}

$loginEmail = null;
$phoneDigits = null;
$mustChangePassword = false;
if ($mode === 'register') {
    if (!is_string($email)) {
        cmhs_auth_fail('Masukkan alamat email yang valid.', $mode, $campusId);
    }
    $email = strtolower(trim($email));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
        cmhs_auth_fail('Masukkan alamat email yang valid.', $mode, $campusId);
    }
} else {
    $identifier = $_POST['identifier'] ?? '';
    if (!is_string($identifier)) {
        cmhs_auth_fail('Masukkan email atau nomor HP yang terdaftar.', $mode, $campusId);
    }
    $identifier = trim($identifier);
    if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
        $loginEmail = strtolower($identifier);
        if (strlen($loginEmail) > 190) {
            cmhs_auth_fail('Email atau nomor HP tidak valid.', $mode, $campusId);
        }
    } else {
        $phoneDigits = preg_replace('/\D+/', '', $identifier);
        if (!is_string($phoneDigits) || strlen($phoneDigits) < 8 || strlen($phoneDigits) > 30) {
            cmhs_auth_fail('Masukkan email atau nomor HP yang terdaftar.', $mode, $campusId);
        }
        if (str_starts_with($phoneDigits, '62')) {
            $phoneDigits = '0' . substr($phoneDigits, 2);
        }
    }
}

try {
    require_once __DIR__ . '/../koneksi.php';
    cmhs_schema_ensure($koneksi);

    if ($mode === 'register') {
        $name = $_POST['nama_lengkap'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        if (!is_string($name) || !is_string($passwordConfirmation)) {
            cmhs_auth_fail('Data pendaftaran akun tidak valid.', $mode, $campusId);
        }

        $name = trim($name);
        $nameLength = preg_match_all('/./us', $name, $matches);
        $passwordLength = preg_match_all('/./us', $password, $matches);
        if ($nameLength === false || $nameLength < 2 || $nameLength > 120) {
            cmhs_auth_fail('Nama lengkap harus berisi 2 sampai 120 karakter.', $mode, $campusId);
        }
        if ($passwordLength === false || $passwordLength < 8 || strlen($password) > 72) {
            cmhs_auth_fail('Kata sandi harus minimal 8 karakter dan maksimal 72 byte.', $mode, $campusId);
        }
        if (!hash_equals($password, $passwordConfirmation)) {
            cmhs_auth_fail('Konfirmasi kata sandi tidak sama.', $mode, $campusId);
        }

        $insert = $koneksi->prepare(
            'INSERT INTO `cmhs` (`nama_lengkap`, `email`, `password`) VALUES (?, ?, ?)'
        );
        try {
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                cmhs_auth_fail('Email tersebut sudah terdaftar. Silakan masuk dengan akun Anda.', $mode, $campusId);
            }
            throw $exception;
        }
        $candidateId = (int) $koneksi->lastInsertId();
    } else {
        if ($loginEmail !== null) {
            $statement = $koneksi->prepare(
                'SELECT `id`, `password`, `must_change_password`
                FROM `cmhs` WHERE `email` = ? LIMIT 1'
            );
            $statement->execute([$loginEmail]);
            $candidates = $statement->fetchAll();
        } else {
            $tableExists = $koneksi->query(
                "SELECT 1 FROM information_schema.TABLES
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pendaftaran'
                LIMIT 1"
            )->fetchColumn() !== false;
            $candidates = [];
            if ($tableExists) {
                $normalizedActivePhone = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(p.`no_hp_aktif`, ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '+', '')";
                $normalizedWhatsapp = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(p.`whatsapp`, ' ', ''), '-', ''), '(', ''), ')', ''), '.', ''), '+', '')";
                $statement = $koneksi->prepare(
                    'SELECT DISTINCT c.`id`, c.`password`, c.`must_change_password`
                    FROM `cmhs` c
                    INNER JOIN `pendaftaran` p ON p.`cmhs_id` = c.`id`
                    WHERE ' . $normalizedActivePhone . ' = ?
                        OR ' . $normalizedWhatsapp . ' = ?
                    LIMIT 2'
                );
                $statement->execute([$phoneDigits, $phoneDigits]);
                $candidates = $statement->fetchAll();
            }
        }
        if (count($candidates) !== 1
            || !password_verify($password, $candidates[0]['password'])
        ) {
            cmhs_auth_fail('Email atau kata sandi tidak cocok.', $mode, $campusId);
        }
        $candidateId = (int) $candidates[0]['id'];
        $mustChangePassword = (int) $candidates[0]['must_change_password'] === 1;
    }

    session_regenerate_id(true);
    $_SESSION['cmhs_id'] = $candidateId;
    $_SESSION['cmhs_must_change_password'] = $mustChangePassword;
    $_SESSION['cmhs_csrf_token'] = bin2hex(random_bytes(32));
    $redirect = $mustChangePassword ? 'password-change' : 'dashboard';
    if (!$mustChangePassword && $campusId !== '') {
        $redirect .= '?menu=pendaftaran&edit=1&kampus=' . rawurlencode($campusId);
    }
    header('Location: ' . $redirect, true, 303);
    exit;
} catch (PDOException $exception) {
    error_log('Candidate account authentication failed: ' . $exception->getMessage());
    cmhs_auth_fail('Akun belum dapat diproses. Silakan coba lagi nanti.', $mode, $campusId);
}
