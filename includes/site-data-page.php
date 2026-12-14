<?php
declare(strict_types=1);

require_once __DIR__ . '/site-data.php';

$siteDataError = null;
try {
    require_once __DIR__ . '/../koneksi.php';
    $siteData = site_data_read($koneksi);
} catch (PDOException | RuntimeException $exception) {
    error_log('Public site data read failed: ' . $exception->getMessage());
    http_response_code(503);
    $siteData = ['kampus' => [], 'jurusan' => []];
    $siteDataError = 'Data situs belum dapat dimuat. Silakan coba beberapa saat lagi.';
}
