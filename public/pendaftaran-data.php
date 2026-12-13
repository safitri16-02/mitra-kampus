<?php
declare(strict_types=1);

function pendaftaran_schema_ensure(PDO $connection): void
{
    $connection->exec("CREATE TABLE IF NOT EXISTS `pendaftaran` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `cmhs_id` INT UNSIGNED NULL,
        `nama_lengkap` VARCHAR(120) NOT NULL,
        `whatsapp` VARCHAR(30) NOT NULL,
        `no_hp_aktif` VARCHAR(30) NOT NULL DEFAULT '',
        `email` VARCHAR(190) NULL,
        `jenis_kelamin` VARCHAR(20) NOT NULL DEFAULT '',
        `kewarganegaraan` VARCHAR(80) NOT NULL DEFAULT 'Indonesia',
        `kebutuhan_khusus` VARCHAR(100) NOT NULL DEFAULT 'Tidak ada',
        `kota` VARCHAR(100) NOT NULL DEFAULT '',
        `kota_sekolah` VARCHAR(100) NOT NULL DEFAULT '',
        `sekolah_asal` VARCHAR(160) NOT NULL DEFAULT '',
        `jurusan_sekolah` VARCHAR(120) NOT NULL DEFAULT '',
        `sumber_nilai` VARCHAR(80) NOT NULL DEFAULT 'Belum Ada Nilai Akhir',
        `nilai_rata_rata` DECIMAL(5,2) NULL,
        `file_nilai` VARCHAR(255) NOT NULL DEFAULT '',
        `file_ijazah` VARCHAR(255) NOT NULL DEFAULT '',
        `pendidikan_terakhir` VARCHAR(120) NOT NULL DEFAULT '',
        `kampus_id` INT UNSIGNED NULL,
        `jurusan_pilihan_1` INT UNSIGNED NULL,
        `jurusan_pilihan_2` INT UNSIGNED NULL,
        `jurusan_pilihan_3` INT UNSIGNED NULL,
        `jurusan_pilihan_4` INT UNSIGNED NULL,
        `kampus_nama` VARCHAR(120) NOT NULL,
        `jurusan_nama` VARCHAR(120) NOT NULL DEFAULT '',
        `catatan` TEXT NOT NULL,
        `persetujuan` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_pendaftaran_cmhs` (`cmhs_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = [
        'cmhs_id' => 'INT UNSIGNED NULL',
        'no_hp_aktif' => "VARCHAR(30) NOT NULL DEFAULT ''",
        'jenis_kelamin' => "VARCHAR(20) NOT NULL DEFAULT ''",
        'kewarganegaraan' => "VARCHAR(80) NOT NULL DEFAULT 'Indonesia'",
        'kebutuhan_khusus' => "VARCHAR(100) NOT NULL DEFAULT 'Tidak ada'",
        'kota_sekolah' => "VARCHAR(100) NOT NULL DEFAULT ''",
        'sekolah_asal' => "VARCHAR(160) NOT NULL DEFAULT ''",
        'jurusan_sekolah' => "VARCHAR(120) NOT NULL DEFAULT ''",
        'sumber_nilai' => "VARCHAR(80) NOT NULL DEFAULT 'Belum Ada Nilai Akhir'",
        'nilai_rata_rata' => 'DECIMAL(5,2) NULL',
        'file_nilai' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'file_ijazah' => "VARCHAR(255) NOT NULL DEFAULT ''",
        'kampus_id' => 'INT UNSIGNED NULL',
        'jurusan_pilihan_1' => 'INT UNSIGNED NULL',
        'jurusan_pilihan_2' => 'INT UNSIGNED NULL',
        'jurusan_pilihan_3' => 'INT UNSIGNED NULL',
        'jurusan_pilihan_4' => 'INT UNSIGNED NULL',
    ];
    foreach ($columns as $column => $definition) {
        $exists = $connection->prepare(
            'SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
            LIMIT 1'
        );
        $exists->execute(['pendaftaran', $column]);
        if ($exists->fetchColumn() === false) {
            $connection->exec(
                'ALTER TABLE `pendaftaran` ADD `' . $column . '` ' . $definition
            );
        }
    }

    $indexes = $connection->prepare(
        'SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
        LIMIT 1'
    );
    $indexes->execute(['pendaftaran', 'uq_pendaftaran_cmhs']);
    if ($indexes->fetchColumn() === false) {
        $connection->exec(
            'ALTER TABLE `pendaftaran` ADD UNIQUE KEY `uq_pendaftaran_cmhs` (`cmhs_id`)'
        );
    }

    $foreignKeys = [
        ['cmhs_id', 'cmhs', 'fk_pendaftaran_cmhs', 'CASCADE'],
        ['kampus_id', 'kampus', 'fk_pendaftaran_kampus', 'RESTRICT'],
        ['jurusan_pilihan_1', 'jurusan', 'fk_pendaftaran_jurusan_1', 'SET NULL'],
        ['jurusan_pilihan_2', 'jurusan', 'fk_pendaftaran_jurusan_2', 'SET NULL'],
        ['jurusan_pilihan_3', 'jurusan', 'fk_pendaftaran_jurusan_3', 'SET NULL'],
        ['jurusan_pilihan_4', 'jurusan', 'fk_pendaftaran_jurusan_4', 'SET NULL'],
    ];
    foreach ($foreignKeys as [$column, $referencedTable, $constraint, $onDelete]) {
        $hasKey = $connection->prepare(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME = ?
                AND REFERENCED_COLUMN_NAME = \'id\'
            LIMIT 1'
        );
        $hasKey->execute(['pendaftaran', $column, $referencedTable]);
        if ($hasKey->fetchColumn() === false) {
            $connection->exec(
                'ALTER TABLE `pendaftaran` ADD CONSTRAINT `' . $constraint . '`
                FOREIGN KEY (`' . $column . '`) REFERENCES `' . $referencedTable . '` (`id`)
                ON DELETE ' . $onDelete
            );
        }
    }
}

function pendaftaran_h(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}

function pendaftaran_post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function pendaftaran_length_is_valid(string $value, int $minimum, int $maximum): bool
{
    $length = preg_match_all('/./us', $value, $matches);
    return $length !== false && $length >= $minimum && $length <= $maximum;
}
