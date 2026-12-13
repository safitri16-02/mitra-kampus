<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo '{"error":"Metode tidak diizinkan."}';
    exit;
}

$resource = $_GET['resource'] ?? '';
if (!is_string($resource) || !in_array($resource, ['kampus', 'jurusan', 'home'], true)) {
    http_response_code(400);
    echo '{"error":"Jenis data tidak valid."}';
    exit;
}

try {
    require_once __DIR__ . '/dashboard-data.php';
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);

    $campuses = $koneksi->query(
        'SELECT k.`id`, k.`nama`, CONCAT(l.`nama`, \', \', l.`provinsi`) AS `lokasi`,
            k.`logo`, k.`jalur`, k.`deskripsi`
        FROM `kampus` k
        INNER JOIN `lokasi` l ON l.`id` = k.`location_id`
        ORDER BY k.`id`'
    )->fetchAll();
    $majors = $koneksi->query(
        'SELECT j.`id`, j.`campus_id`, j.`nama`, j.`deskripsi`,
            j.`biaya_pendaftaran`, j.`biaya_awal`, j.`biaya`, j.`biaya_per_semester`,
            k.`nama` AS `kampus_nama`, k.`jalur` AS `kampus_jalur`,
            COALESCE(CONCAT(l.`nama`, \', \', l.`provinsi`), \'\') AS `kampus_lokasi`
        FROM `jurusan` j
        LEFT JOIN `kampus` k ON k.`id` = j.`campus_id`
        LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
        ORDER BY j.`id`'
    )->fetchAll();

    $majorsByCampus = [];
    foreach ($majors as $major) {
        if ($major['campus_id'] !== null) {
            $majorsByCampus[(string) $major['campus_id']][] = [
                'id' => $major['id'],
                'nama' => $major['nama'],
                'deskripsi' => $major['deskripsi'],
                'biaya_pendaftaran' => $major['biaya_pendaftaran'],
                'biaya_awal' => $major['biaya_awal'],
                'biaya' => $major['biaya'],
                'biaya_per_semester' => $major['biaya_per_semester'],
            ];
        }
    }
    foreach ($campuses as &$campus) {
        $campus['jurusan'] = $majorsByCampus[(string) $campus['id']] ?? [];
    }
    unset($campus);

    if ($resource === 'kampus') {
        $data = $campuses;
    } elseif ($resource === 'jurusan') {
        $data = $majors;
    } else {
        $data = ['kampus' => $campuses, 'jurusan' => $majors];
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (PDOException $exception) {
    error_log('Public site data query failed: ' . $exception->getMessage());
    http_response_code(500);
    echo '{"error":"Data situs tidak dapat dimuat."}';
} catch (RuntimeException $exception) {
    error_log('Public site data migration failed: ' . $exception->getMessage());
    http_response_code(500);
    echo '{"error":"Struktur data situs tidak dapat diperbarui."}';
} catch (JsonException $exception) {
    error_log('Public site data encoding failed: ' . $exception->getMessage());
    http_response_code(500);
    echo '{"error":"Data situs tidak dapat dikirim."}';
}
