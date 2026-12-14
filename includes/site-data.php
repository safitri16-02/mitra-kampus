<?php
declare(strict_types=1);

require_once __DIR__ . '/../public/dashboard-data.php';
require_once __DIR__ . '/site.php';

function site_data_read(PDO $connection): array
{
    dashboard_schema_ensure($connection);

    $campuses = $connection->query(
        'SELECT k.`id`, k.`nama`, k.`location_id`,
            CONCAT(l.`nama`, \', \', l.`provinsi`) AS `lokasi`,
            l.`nama` AS `lokasi_nama`, l.`provinsi`,
            k.`logo`, k.`jalur`, k.`deskripsi`
        FROM `kampus` k
        INNER JOIN `lokasi` l ON l.`id` = k.`location_id`
        ORDER BY k.`id`'
    )->fetchAll(PDO::FETCH_ASSOC);
    $majors = $connection->query(
        'SELECT j.`id`, j.`campus_id`, j.`nama`, j.`deskripsi`,
            j.`biaya_pendaftaran`, j.`biaya_awal`, j.`biaya`, j.`biaya_per_semester`,
            k.`nama` AS `kampus_nama`, k.`jalur` AS `kampus_jalur`,
            COALESCE(CONCAT(l.`nama`, \', \', l.`provinsi`), \'\') AS `kampus_lokasi`
        FROM `jurusan` j
        LEFT JOIN `kampus` k ON k.`id` = j.`campus_id`
        LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
        ORDER BY j.`id`'
    )->fetchAll(PDO::FETCH_ASSOC);

    $majorsByCampus = [];
    foreach ($majors as $major) {
        if ($major['campus_id'] !== null) {
            $majorsByCampus[(string) $major['campus_id']][] = $major;
        }
    }
    foreach ($campuses as &$campus) {
        $campus['jurusan'] = $majorsByCampus[(string) $campus['id']] ?? [];
    }
    unset($campus);

    return ['kampus' => $campuses, 'jurusan' => $majors];
}
