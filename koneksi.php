<?php
declare(strict_types=1);

$databaseHost = getenv('DB_HOST');
$databaseName = getenv('DB_NAME');
$databaseUser = getenv('DB_USER');
$databasePassword = getenv('DB_PASSWORD');

$databaseHost = $databaseHost !== false && $databaseHost !== '' ? $databaseHost : '127.0.0.1';
$databaseName = $databaseName !== false && $databaseName !== '' ? $databaseName : 'mitra-kampus';
$databaseUser = $databaseUser !== false && $databaseUser !== '' ? $databaseUser : 'root';
$databasePassword = $databasePassword !== false ? $databasePassword : '';

$koneksi = new PDO(
    'mysql:host=' . $databaseHost . ';dbname=' . $databaseName . ';charset=utf8mb4',
    $databaseUser,
    $databasePassword,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);