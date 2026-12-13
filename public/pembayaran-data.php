<?php
declare(strict_types=1);

function pembayaran_schema_ensure(PDO $connection): void
{
    $connection->exec("CREATE TABLE IF NOT EXISTS `pembayaran` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `pendaftaran_id` INT UNSIGNED NOT NULL,
        `tanggal_pembayaran` DATE NOT NULL,
        `nominal` DECIMAL(14,2) UNSIGNED NOT NULL,
        `file_bukti` VARCHAR(255) NOT NULL,
        `status` VARCHAR(32) NOT NULL DEFAULT 'Menunggu verifikasi',
        `catatan_admin` TEXT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_pembayaran_pendaftaran` (`pendaftaran_id`),
        CONSTRAINT `fk_pembayaran_pendaftaran`
            FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
