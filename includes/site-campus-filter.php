<?php
declare(strict_types=1);

$campusFilterKeys = ['q', 'provinsi', 'kota', 'program', 'jenjang', 'sort', 'page'];
$campusFilterInputInvalid = false;
foreach ($campusFilterKeys as $filterKey) {
    if (isset($_GET[$filterKey]) && !is_string($_GET[$filterKey])) {
        $campusFilterInputInvalid = true;
        break;
    }
}
if ($campusFilterInputInvalid) {
    http_response_code(400);
}

$campusFilters = [
    'q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
    'provinsi' => is_string($_GET['provinsi'] ?? null) ? trim($_GET['provinsi']) : 'all',
    'kota' => is_string($_GET['kota'] ?? null) ? trim($_GET['kota']) : 'all',
    'program' => is_string($_GET['program'] ?? null) ? trim($_GET['program']) : 'all',
    'jenjang' => is_string($_GET['jenjang'] ?? null) ? trim($_GET['jenjang']) : 'all',
    'sort' => is_string($_GET['sort'] ?? null) ? trim($_GET['sort']) : 'recommended',
];
if (!in_array($campusFilters['sort'], ['recommended', 'name', 'fee-asc', 'fee-desc'], true)) {
    $campusFilters['sort'] = 'recommended';
}
if (!in_array($campusFilters['jenjang'], ['all', 'S1'], true)) {
    $campusFilters['jenjang'] = 'all';
}

$campusProvinces = [];
$campusCities = [];
$campusPrograms = [];
foreach ($siteData['kampus'] as $campus) {
    $province = trim((string) ($campus['provinsi'] ?? ''));
    $city = trim((string) ($campus['lokasi_nama'] ?? ''));
    $cityNames = preg_split('~[|/]~', $city, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if ($province !== '') {
        $campusProvinces[$province] = true;
    }
    if ($campusFilters['provinsi'] === 'all' || $province === $campusFilters['provinsi']) {
        foreach ($cityNames as $cityName) {
            $cityName = trim($cityName);
            if ($cityName !== '') {
                $campusCities[$cityName] = true;
            }
        }
    }
    foreach ($campus['jurusan'] as $major) {
        $majorName = trim((string) ($major['nama'] ?? ''));
        if ($majorName !== '') {
            $campusPrograms[$majorName] = true;
        }
    }
}
uksort($campusProvinces, 'strnatcasecmp');
uksort($campusCities, 'strnatcasecmp');
uksort($campusPrograms, 'strnatcasecmp');

$filteredCampuses = [];
foreach ($siteData['kampus'] as $campus) {
    $province = trim((string) ($campus['provinsi'] ?? ''));
    $city = trim((string) ($campus['lokasi_nama'] ?? ''));
    $cityNames = array_map(
        'trim',
        preg_split('~[|/]~', $city, -1, PREG_SPLIT_NO_EMPTY) ?: []
    );
    $majorNames = array_map(
        static fn (array $major): string => (string) ($major['nama'] ?? ''),
        $campus['jurusan']
    );
    $searchable = implode(' ', [
        (string) $campus['nama'],
        (string) $campus['lokasi'],
        (string) ($campus['deskripsi'] ?? ''),
        implode(' ', $majorNames),
    ]);

    if ($campusFilters['q'] !== '' && stripos($searchable, $campusFilters['q']) === false) {
        continue;
    }
    if ($campusFilters['provinsi'] !== 'all' && $province !== $campusFilters['provinsi']) {
        continue;
    }
    if ($campusFilters['kota'] !== 'all' && !in_array($campusFilters['kota'], $cityNames, true)) {
        continue;
    }
    if ($campusFilters['program'] !== 'all' && !in_array($campusFilters['program'], $majorNames, true)) {
        continue;
    }
    $monthlyFees = [];
    foreach ($campus['jurusan'] as $major) {
        $digits = preg_replace('/\D+/', '', (string) ($major['biaya'] ?? ''));
        if (is_string($digits) && $digits !== '' && (int) $digits > 0) {
            $monthlyFees[] = (int) $digits;
        }
    }
    $campus['_monthly_fee'] = $monthlyFees === [] ? 0 : min($monthlyFees);
    $filteredCampuses[] = $campus;
}

if ($campusFilters['sort'] === 'name') {
    usort($filteredCampuses, static fn (array $first, array $second): int =>
        strnatcasecmp((string) $first['nama'], (string) $second['nama'])
    );
} elseif ($campusFilters['sort'] === 'fee-asc') {
    usort($filteredCampuses, static fn (array $first, array $second): int =>
        $first['_monthly_fee'] <=> $second['_monthly_fee']
    );
} elseif ($campusFilters['sort'] === 'fee-desc') {
    usort($filteredCampuses, static fn (array $first, array $second): int =>
        $second['_monthly_fee'] <=> $first['_monthly_fee']
    );
}

$campusTotal = count($filteredCampuses);
$campusesPerPage = 2;
$requestedPage = filter_var(
    $_GET['page'] ?? '1',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$campusPage = $requestedPage === false ? 1 : $requestedPage;
$campusPageCount = (int) ceil($campusTotal / $campusesPerPage);
$campusPage = min($campusPage, max(1, $campusPageCount));
$campusPageRows = array_slice(
    $filteredCampuses,
    ($campusPage - 1) * $campusesPerPage,
    $campusesPerPage
);
$campusQueryFilters = array_filter(
    $campusFilters,
    static fn (string $value, string $key): bool => $value !== '' && $value !== 'all'
        && !($key === 'sort' && $value === 'recommended'),
    ARRAY_FILTER_USE_BOTH
);
