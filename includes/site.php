<?php
declare(strict_types=1);

function site_h(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}

function site_fee_text(mixed $value): string
{
    if (!is_string($value) && !is_numeric($value)) {
        return 'Belum tersedia';
    }

    $value = trim((string) $value);
    if ($value === '') {
        return 'Belum tersedia';
    }
    if (preg_match('/^(?:rp\.?\s*)?[\d.,\s]+$/i', $value) !== 1) {
        return $value;
    }

    $digits = preg_replace('/\D+/', '', $value);
    return is_string($digits) && $digits !== ''
        ? 'Rp ' . number_format((int) $digits, 0, ',', '.')
        : $value;
}

function site_managed_logo(mixed $logo): bool
{
    return is_string($logo)
        && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $logo) === 1;
}
