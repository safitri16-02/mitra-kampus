<?php
declare(strict_types=1);

function dashboard_schema_has_column(PDO $connection, string $table, string $column): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
        LIMIT 1'
    );
    $statement->execute([$table, $column]);
    return $statement->fetch() !== false;
}

function dashboard_schema_has_foreign_key(
    PDO $connection,
    string $table,
    string $column,
    string $referencedTable
): bool {
    $statement = $connection->prepare(
        "SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = ?
            AND COLUMN_NAME = ?
            AND REFERENCED_TABLE_NAME = ?
            AND REFERENCED_COLUMN_NAME = 'id'
        LIMIT 1"
    );
    $statement->execute([$table, $column, $referencedTable]);
    return $statement->fetchColumn() !== false;
}

function dashboard_schema_resolve_location(PDO $connection, string $name, string $province): int
{
    $name = trim($name);
    $province = trim($province);
    if ($name === '') {
        $name = 'Belum ditentukan';
    }
    if ($province === '') {
        $province = 'Belum ditentukan';
    }

    $lengths = [
        'nama kota' => preg_match_all('/./us', $name, $matches),
        'provinsi' => preg_match_all('/./us', $province, $matches),
    ];
    if ($lengths['nama kota'] === false
        || $lengths['provinsi'] === false
        || $lengths['nama kota'] > 100
        || $lengths['provinsi'] > 100
    ) {
        throw new RuntimeException('Data lokasi lama melebihi batas panjang kolom lokasi.');
    }

    $lookup = $connection->prepare(
        'SELECT `id` FROM `lokasi` WHERE `nama` = ? AND `provinsi` = ? ORDER BY `id` LIMIT 1'
    );
    $lookup->execute([$name, $province]);
    $locationId = $lookup->fetchColumn();
    if ($locationId !== false) {
        return (int) $locationId;
    }

    $insert = $connection->prepare(
        'INSERT INTO `lokasi` (`nama`, `provinsi`) VALUES (?, ?)'
    );
    $insert->execute([$name, $province]);
    return (int) $connection->lastInsertId();
}

function dashboard_schema_ensure(PDO $connection): void
{
    $connection->exec("CREATE TABLE IF NOT EXISTS `lokasi` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `nama` VARCHAR(100) NOT NULL,
        `provinsi` VARCHAR(100) NOT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $connection->exec("CREATE TABLE IF NOT EXISTS `kampus` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `nama` VARCHAR(120) NOT NULL,
        `location_id` INT UNSIGNED NULL,
        `jalur` VARCHAR(20) NOT NULL DEFAULT 'reguler',
        `logo` VARCHAR(160) NOT NULL DEFAULT '',
        `deskripsi` TEXT NOT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if (!dashboard_schema_has_column($connection, 'kampus', 'logo')) {
        $connection->exec("ALTER TABLE `kampus` ADD `logo` VARCHAR(160) NOT NULL DEFAULT ''");
    }
    if (!dashboard_schema_has_column($connection, 'kampus', 'jalur')) {
        $connection->exec(
            "ALTER TABLE `kampus` ADD `jalur` VARCHAR(20) NOT NULL DEFAULT 'reguler'"
        );
    }
    if (!dashboard_schema_has_column($connection, 'kampus', 'location_id')) {
        $connection->exec("ALTER TABLE `kampus` ADD `location_id` INT UNSIGNED NULL");
    }

    if (dashboard_schema_has_column($connection, 'kampus', 'lokasi')) {
        $legacyCampuses = $connection->query(
            'SELECT `id`, `lokasi` FROM `kampus` WHERE `location_id` IS NULL'
        )->fetchAll();
        foreach ($legacyCampuses as $campus) {
            $legacyLocation = trim((string) ($campus['lokasi'] ?? ''));
            $parts = array_map('trim', explode(',', $legacyLocation));
            if (count($parts) > 1) {
                $province = (string) array_pop($parts);
                $city = implode(', ', $parts);
            } else {
                $city = $legacyLocation;
                $province = 'Belum ditentukan';
            }

            $locationId = dashboard_schema_resolve_location($connection, $city, $province);
            $update = $connection->prepare(
                'UPDATE `kampus` SET `location_id` = ? WHERE `id` = ?'
            );
            $update->execute([$locationId, $campus['id']]);
        }
    }

    $unassignedCampuses = (int) $connection->query(
        'SELECT COUNT(*) FROM `kampus` WHERE `location_id` IS NULL'
    )->fetchColumn();
    if ($unassignedCampuses > 0) {
        $locationId = dashboard_schema_resolve_location(
            $connection,
            'Belum ditentukan',
            'Belum ditentukan'
        );
        $statement = $connection->prepare(
            'UPDATE `kampus` SET `location_id` = ? WHERE `location_id` IS NULL'
        );
        $statement->execute([$locationId]);
    }

    $orphanedCampuses = (int) $connection->query(
        'SELECT COUNT(*) FROM `kampus` k
        LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
        WHERE l.`id` IS NULL'
    )->fetchColumn();
    if ($orphanedCampuses > 0) {
        $locationId = dashboard_schema_resolve_location(
            $connection,
            'Belum ditentukan',
            'Belum ditentukan'
        );
        $statement = $connection->prepare(
            'UPDATE `kampus` k LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
            SET k.`location_id` = ? WHERE l.`id` IS NULL'
        );
        $statement->execute([$locationId]);
    }

    if (dashboard_schema_has_column($connection, 'kampus', 'lokasi')) {
        $connection->exec('ALTER TABLE `kampus` DROP COLUMN `lokasi`');
    }
    $connection->exec(
        'ALTER TABLE `kampus` MODIFY `location_id` INT UNSIGNED NOT NULL'
    );
    if (!dashboard_schema_has_foreign_key($connection, 'kampus', 'location_id', 'lokasi')) {
        $connection->exec(
            'ALTER TABLE `kampus` ADD CONSTRAINT `fk_kampus_lokasi`
            FOREIGN KEY (`location_id`) REFERENCES `lokasi` (`id`) ON DELETE RESTRICT'
        );
    }

    $connection->exec("CREATE TABLE IF NOT EXISTS `jurusan` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `campus_id` INT UNSIGNED NULL,
        `nama` VARCHAR(120) NOT NULL,
        `deskripsi` TEXT NOT NULL,
        `biaya_pendaftaran` VARCHAR(80) NOT NULL DEFAULT '',
        `biaya_awal` VARCHAR(80) NOT NULL DEFAULT '',
        `biaya` VARCHAR(80) NOT NULL DEFAULT '',
        `biaya_per_semester` VARCHAR(80) NOT NULL DEFAULT '',
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if (!dashboard_schema_has_column($connection, 'jurusan', 'campus_id')) {
        $connection->exec('ALTER TABLE `jurusan` ADD `campus_id` INT UNSIGNED NULL');
    }
    $majorFeeColumns = ['biaya_pendaftaran', 'biaya_awal', 'biaya', 'biaya_per_semester'];
    foreach ($majorFeeColumns as $feeColumn) {
        if (!dashboard_schema_has_column($connection, 'jurusan', $feeColumn)) {
            $connection->exec(
                'ALTER TABLE `jurusan` ADD `' . $feeColumn . '` VARCHAR(80) NOT NULL DEFAULT \'\''
            );
        }
    }
    $unassignedLegacyFees = false;
    foreach ($majorFeeColumns as $feeColumn) {
        if (!dashboard_schema_has_column($connection, 'kampus', $feeColumn)) {
            continue;
        }

        $connection->exec(
            'UPDATE `jurusan` j
            INNER JOIN `kampus` k ON k.`id` = j.`campus_id`
            SET j.`' . $feeColumn . '` = k.`' . $feeColumn . '`
            WHERE j.`' . $feeColumn . '` = \'\' AND k.`' . $feeColumn . '` <> \'\''
        );
        $orphanedFees = $connection->query(
            'SELECT 1 FROM `kampus` k
            LEFT JOIN `jurusan` j ON j.`campus_id` = k.`id`
            WHERE k.`' . $feeColumn . '` <> \'\' AND j.`id` IS NULL
            LIMIT 1'
        )->fetchColumn();
        if ($orphanedFees !== false) {
            $unassignedLegacyFees = true;
        } else {
            $connection->exec('ALTER TABLE `kampus` DROP COLUMN `' . $feeColumn . '`');
        }
    }
    if ($unassignedLegacyFees) {
        error_log('Legacy campus fees remain until each campus has a linked major.');
    }
    $connection->exec(
        'UPDATE `jurusan` j LEFT JOIN `kampus` k ON k.`id` = j.`campus_id`
        SET j.`campus_id` = NULL
        WHERE j.`campus_id` IS NOT NULL AND k.`id` IS NULL'
    );
    if (!dashboard_schema_has_foreign_key($connection, 'jurusan', 'campus_id', 'kampus')) {
        $connection->exec(
            'ALTER TABLE `jurusan` ADD CONSTRAINT `fk_jurusan_kampus`
            FOREIGN KEY (`campus_id`) REFERENCES `kampus` (`id`) ON DELETE CASCADE'
        );
    }
}

function dashboard_data_read(PDO $connection, array $sections): array
{
    $records = [];
    foreach ($sections as $sectionId => $section) {
        if (!isset($section['table'])) {
            continue;
        }

        if ($sectionId === 'kampus') {
            $query = $connection->query(
                'SELECT k.`id`, k.`nama`, k.`location_id`,
                    CONCAT(l.`nama`, \', \', l.`provinsi`) AS `lokasi`,
                    l.`nama` AS `lokasi_nama`, l.`provinsi`,
                    k.`jalur`, k.`logo`, k.`deskripsi`
                FROM `kampus` k
                INNER JOIN `lokasi` l ON l.`id` = k.`location_id`
                ORDER BY k.`id` DESC'
            );
        } elseif ($sectionId === 'jurusan') {
            $query = $connection->query(
                'SELECT j.*, k.`nama` AS `kampus_nama`
                FROM `jurusan` j
                LEFT JOIN `kampus` k ON k.`id` = j.`campus_id`
                ORDER BY j.`id` DESC'
            );
        } elseif ($sectionId === 'lokasi') {
            $query = $connection->query(
                'SELECT l.*, COUNT(k.`id`) AS `campus_count`
                FROM `lokasi` l
                LEFT JOIN `kampus` k ON k.`location_id` = l.`id`
                GROUP BY l.`id`
                ORDER BY l.`id` DESC'
            );
        } else {
            $query = $connection->query(
                'SELECT * FROM `' . $section['table'] . '` ORDER BY `id` DESC'
            );
        }
        $records[$sectionId] = $query->fetchAll();
    }

    return $records;
}

function dashboard_analytics_read(PDO $connection): array
{
    $summary = $connection->query(
        "SELECT COUNT(*) AS `total`,
            COALESCE(SUM(`created_at` >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')), 0) AS `this_month`,
            COALESCE(SUM(YEAR(`created_at`) = YEAR(CURRENT_DATE)), 0) AS `this_year`
        FROM `cmhs`"
    )->fetch(PDO::FETCH_ASSOC);

    $monthNames = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    $firstMonth = (new DateTimeImmutable('first day of this month'))->modify('-11 months');
    $monthlyStatement = $connection->prepare(
        "SELECT DATE_FORMAT(`created_at`, '%Y-%m') AS `period`, COUNT(*) AS `total`
        FROM `cmhs`
        WHERE `created_at` >= ?
        GROUP BY DATE_FORMAT(`created_at`, '%Y-%m')
        ORDER BY `period`"
    );
    $monthlyStatement->execute([$firstMonth->format('Y-m-d 00:00:00')]);
    $monthlyTotals = [];
    foreach ($monthlyStatement->fetchAll(PDO::FETCH_ASSOC) as $month) {
        $monthlyTotals[(string) $month['period']] = (int) $month['total'];
    }

    $monthlyGrowth = [];
    $month = $firstMonth;
    for ($index = 0; $index < 12; $index++) {
        $period = $month->format('Y-m');
        $monthlyGrowth[] = [
            'label' => $monthNames[(int) $month->format('n')] . ' ' . $month->format('Y'),
            'total' => $monthlyTotals[$period] ?? 0,
        ];
        $month = $month->modify('+1 month');
    }

    $yearlyGrowth = $connection->query(
        'SELECT YEAR(`created_at`) AS `year`, COUNT(*) AS `total`
        FROM `cmhs`
        GROUP BY YEAR(`created_at`)
        ORDER BY `year`'
    )->fetchAll(PDO::FETCH_ASSOC);

    $accountsByLocation = $connection->query(
        "SELECT `location`, COUNT(DISTINCT `cmhs_id`) AS `accounts`,
            COUNT(DISTINCT `campus_id`) AS `campuses`
        FROM (
            SELECT c.`id` AS `cmhs_id`, k.`id` AS `campus_id`,
                CASE
                    WHEN p.`id` IS NULL THEN 'Belum mengirim formulir'
                    WHEN p.`kampus_id` IS NULL THEN 'Belum memilih kampus'
                    WHEN l.`id` IS NULL THEN 'Lokasi kampus belum tercatat'
                    ELSE CONCAT(l.`nama`, ', ', l.`provinsi`)
                END AS `location`
            FROM `cmhs` c
            LEFT JOIN `pendaftaran` p ON p.`cmhs_id` = c.`id`
            LEFT JOIN `kampus` k ON k.`id` = p.`kampus_id`
            LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
        ) AS `account_locations`
        GROUP BY `location`
        ORDER BY `accounts` DESC, `location`"
    )->fetchAll(PDO::FETCH_ASSOC);

    $accountsByMajor = $connection->query(
        "SELECT `major`, `campus`, COUNT(DISTINCT `cmhs_id`) AS `accounts`
        FROM (
            SELECT c.`id` AS `cmhs_id`,
                CASE
                    WHEN p.`id` IS NULL THEN 'Belum mengirim formulir'
                    ELSE COALESCE(NULLIF(j.`nama`, ''), NULLIF(p.`jurusan_nama`, ''), 'Belum memilih jurusan')
                END AS `major`,
                CASE
                    WHEN p.`id` IS NULL THEN 'Belum mengirim formulir'
                    WHEN p.`kampus_id` IS NULL THEN 'Belum memilih kampus'
                    ELSE COALESCE(k.`nama`, 'Kampus belum tercatat')
                END AS `campus`
            FROM `cmhs` c
            LEFT JOIN `pendaftaran` p ON p.`cmhs_id` = c.`id`
            LEFT JOIN `jurusan` j ON j.`id` = p.`jurusan_pilihan_1`
            LEFT JOIN `kampus` k ON k.`id` = p.`kampus_id`
        ) AS `account_majors`
        GROUP BY `major`, `campus`
        ORDER BY `accounts` DESC, `major`, `campus`"
    )->fetchAll(PDO::FETCH_ASSOC);

    $campusDetails = $connection->query(
        'SELECT k.`id`, k.`nama`, l.`nama` AS `kota`, l.`provinsi`,
            COUNT(DISTINCT j.`id`) AS `major_count`,
            COUNT(DISTINCT c.`id`) AS `account_count`
        FROM `kampus` k
        LEFT JOIN `lokasi` l ON l.`id` = k.`location_id`
        LEFT JOIN `jurusan` j ON j.`campus_id` = k.`id`
        LEFT JOIN `pendaftaran` p ON p.`kampus_id` = k.`id`
        LEFT JOIN `cmhs` c ON c.`id` = p.`cmhs_id`
        GROUP BY k.`id`, k.`nama`, l.`nama`, l.`provinsi`
        ORDER BY l.`provinsi`, l.`nama`, k.`nama`'
    )->fetchAll(PDO::FETCH_ASSOC);

    return [
        'summary' => [
            'total' => (int) ($summary['total'] ?? 0),
            'this_month' => (int) ($summary['this_month'] ?? 0),
            'this_year' => (int) ($summary['this_year'] ?? 0),
        ],
        'monthly_growth' => $monthlyGrowth,
        'yearly_growth' => $yearlyGrowth,
        'accounts_by_location' => $accountsByLocation,
        'accounts_by_major' => $accountsByMajor,
        'campuses' => $campusDetails,
    ];
}

function dashboard_data_save(PDO $connection, string $table, ?int $recordId, array $values): void
{
    $columns = array_keys($values);
    if ($recordId === null) {
        $quotedColumns = implode(', ', array_map(
            static fn (string $column): string => '`' . $column . '`',
            $columns
        ));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $statement = $connection->prepare(
            'INSERT INTO `' . $table . '` (' . $quotedColumns . ') VALUES (' . $placeholders . ')'
        );
        $statement->execute(array_values($values));
        return;
    }

    $assignments = implode(', ', array_map(
        static fn (string $column): string => '`' . $column . '` = ?',
        $columns
    ));
    $statement = $connection->prepare(
        'UPDATE `' . $table . '` SET ' . $assignments . ' WHERE `id` = ?'
    );
    $statement->execute([...array_values($values), $recordId]);

    if ($statement->rowCount() === 0) {
        $exists = $connection->prepare('SELECT 1 FROM `' . $table . '` WHERE `id` = ?');
        $exists->execute([$recordId]);
        if ($exists->fetchColumn() === false) {
            throw new RuntimeException('Data yang akan diubah tidak ditemukan.');
        }
    }
}

function dashboard_data_delete(PDO $connection, string $table, int $recordId): void
{
    $statement = $connection->prepare('DELETE FROM `' . $table . '` WHERE `id` = ?');
    $statement->execute([$recordId]);

    if ($statement->rowCount() === 0) {
        throw new RuntimeException('Data yang akan dihapus tidak ditemukan.');
    }
}

function dashboard_h(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}

function dashboard_whatsapp_url(mixed $phone): ?string
{
    if (!is_string($phone)) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $phone);
    if (!is_string($digits) || $digits === '') {
        return null;
    }
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif (!str_starts_with($digits, '62')) {
        $digits = '62' . $digits;
    }

    if (strlen($digits) < 8 || strlen($digits) > 15) {
        return null;
    }

    return 'https://wa.me/' . $digits;
}

function dashboard_candidate_missing_fields(array $candidate, array $majors): array
{
    if (empty($candidate['pendaftaran_id'])) {
        return [
            'Formulir admisi belum dikirim',
            'Data diri dan kontak belum diterima',
            'Data sekolah asal belum diterima',
            'Pilihan kampus dan jurusan belum diterima',
        ];
    }

    $requiredFields = [
        'nama_lengkap' => 'Nama lengkap',
        'no_hp_aktif' => 'Nomor HP aktif',
        'whatsapp' => 'Nomor WhatsApp',
        'jenis_kelamin' => 'Jenis kelamin',
        'kewarganegaraan' => 'Kewarganegaraan',
        'kebutuhan_khusus' => 'Informasi kebutuhan khusus',
        'kota_sekolah' => 'Kota/kabupaten sekolah',
        'sekolah_asal' => 'Nama sekolah asal',
        'jurusan_sekolah' => 'Jurusan sekolah',
        'sumber_nilai' => 'Sumber nilai',
        'kampus_id' => 'Kampus pilihan',
    ];
    $missingFields = [];
    foreach ($requiredFields as $field => $label) {
        $value = $candidate[$field] ?? null;
        if (!is_scalar($value) || trim((string) $value) === '') {
            $missingFields[] = $label;
        }
    }

    $campusId = filter_var(
        $candidate['kampus_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($campusId !== false) {
        $availableMajorCount = count(array_filter(
            $majors,
            static fn (array $major): bool => (int) ($major['campus_id'] ?? 0) === $campusId
        ));
        $requiredMajorCount = min(4, $availableMajorCount);
        if ($requiredMajorCount === 0) {
            $missingFields[] = 'Jurusan belum tersedia untuk kampus pilihan';
        }
        for ($preference = 1; $preference <= $requiredMajorCount; $preference++) {
            $majorId = filter_var(
                $candidate['jurusan_pilihan_' . $preference] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $majorExistsForCampus = $majorId !== false && count(array_filter(
                $majors,
                static fn (array $major): bool => (int) ($major['id'] ?? 0) === $majorId
                    && (int) ($major['campus_id'] ?? 0) === $campusId
            )) > 0;
            if (!$majorExistsForCampus) {
                $missingFields[] = 'Pilihan jurusan ' . $preference;
            }
        }
    }

    return $missingFields;
}
