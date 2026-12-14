<?php
declare(strict_types=1);

$majorFilterKeys = ['nama', 'kampus', 'lokasi'];
$majorFilterInputInvalid = false;
foreach ($majorFilterKeys as $filterKey) {
    if (isset($_GET[$filterKey]) && !is_string($_GET[$filterKey])) {
        $majorFilterInputInvalid = true;
        break;
    }
}
if ($majorFilterInputInvalid) {
    http_response_code(400);
}

$majorFilters = [
    'nama' => is_string($_GET['nama'] ?? null) ? trim($_GET['nama']) : '',
    'kampus' => is_string($_GET['kampus'] ?? null) ? trim($_GET['kampus']) : 'all',
    'lokasi' => is_string($_GET['lokasi'] ?? null) ? trim($_GET['lokasi']) : 'all',
];
$majorCampuses = [];
$majorLocations = [];
$filteredMajors = [];
foreach ($siteData['jurusan'] as $major) {
    $campusId = isset($major['campus_id']) ? (string) $major['campus_id'] : '';
    $campusName = (string) ($major['kampus_nama'] ?? '');
    $location = (string) ($major['kampus_lokasi'] ?? '');
    if ($campusId !== '' && $campusName !== '') {
        $majorCampuses[$campusId] = $campusName;
    }
    if ($location !== '') {
        $majorLocations[$location] = true;
    }
    if ($majorFilters['nama'] !== '' && stripos((string) $major['nama'], $majorFilters['nama']) === false) {
        continue;
    }
    if ($majorFilters['kampus'] !== 'all' && $campusId !== $majorFilters['kampus']) {
        continue;
    }
    if ($majorFilters['lokasi'] !== 'all' && $location !== $majorFilters['lokasi']) {
        continue;
    }
    $filteredMajors[] = $major;
}
asort($majorCampuses, SORT_NATURAL | SORT_FLAG_CASE);
uksort($majorLocations, 'strnatcasecmp');
