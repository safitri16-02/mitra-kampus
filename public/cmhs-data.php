<?php
declare(strict_types=1);

function cmhs_schema_has_index(PDO $connection, string $table, string $index): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
        LIMIT 1'
    );
    $statement->execute([$table, $index]);
    return $statement->fetchColumn() !== false;
}

function cmhs_schema_has_column(PDO $connection, string $table, string $column): bool
{
    $statement = $connection->prepare(
        'SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
        LIMIT 1'
    );
    $statement->execute([$table, $column]);
    return $statement->fetchColumn() !== false;
}

function cmhs_schema_ensure(PDO $connection): void
{
    $connection->exec("CREATE TABLE IF NOT EXISTS `cmhs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `nama_lengkap` VARCHAR(120) NOT NULL,
        `email` VARCHAR(190) NOT NULL,
        `password` VARCHAR(255) NOT NULL,
        `must_change_password` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_cmhs_email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if (!cmhs_schema_has_column($connection, 'cmhs', 'must_change_password')) {
        $connection->exec(
            'ALTER TABLE `cmhs` ADD `must_change_password` TINYINT(1) NOT NULL DEFAULT 0'
        );
    }

    if (!cmhs_schema_has_index($connection, 'cmhs', 'uq_cmhs_email')) {
        $connection->exec(
            'ALTER TABLE `cmhs` ADD UNIQUE KEY `uq_cmhs_email` (`email`)'
        );
    }
}
