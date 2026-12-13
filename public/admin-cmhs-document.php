<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (!dashboard_is_authenticated()) {
    http_response_code(403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

$candidateIdValue = $_GET['id'] ?? null;
$candidateId = is_string($candidateIdValue)
    ? filter_var($candidateIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$fileFieldValue = $_GET['file'] ?? null;
$fileFields = [
    'file_nilai' => 'file_nilai',
    'file_ijazah' => 'file_ijazah',
];
$isPaymentProof = $fileFieldValue === 'file_bukti';
if ($candidateId === false
    || !is_string($fileFieldValue)
    || (!$isPaymentProof && !isset($fileFields[$fileFieldValue]))
) {
    http_response_code(400);
    exit;
}

try {
    require_once __DIR__ . '/../koneksi.php';
    if ($isPaymentProof) {
        $query = $koneksi->prepare(
            'SELECT `file_bukti` FROM `pembayaran` WHERE `id` = ? LIMIT 1'
        );
    } else {
        $query = $koneksi->prepare(
            'SELECT `' . $fileFields[$fileFieldValue] . '` FROM `pendaftaran`
            WHERE `cmhs_id` = ? LIMIT 1'
        );
    }
    $query->execute([$candidateId]);
    $storedPath = $query->fetchColumn();
} catch (PDOException $exception) {
    error_log('Admin candidate document lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit;
}

$documentPattern = $isPaymentProof
    ? '~\Aprivate_uploads/cmhs/payments/payment-proof-[a-f0-9]{32}\.(jpg|png|doc|docx|pdf)\z~D'
    : '~\Aprivate_uploads/cmhs/cmhs-doc-[a-f0-9]{32}\.(pdf|jpg)\z~D';
if (!is_string($storedPath) || preg_match($documentPattern, $storedPath, $matches) !== 1) {
    http_response_code(404);
    exit;
}

$storageDirectory = realpath(__DIR__ . '/../private_uploads/cmhs');
$documentPath = realpath(
    dirname(__DIR__) . DIRECTORY_SEPARATOR
    . str_replace('/', DIRECTORY_SEPARATOR, $storedPath)
);
if ($storageDirectory === false
    || $documentPath === false
    || !str_starts_with($documentPath, $storageDirectory . DIRECTORY_SEPARATOR)
    || !is_file($documentPath)
    || !is_readable($documentPath)
) {
    http_response_code(404);
    exit;
}

$mimeTypes = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'png' => ['image/png'],
    'doc' => ['application/msword', 'application/x-ole-storage', 'application/cdfv2'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
    ],
];
$extension = $matches[1];
$detectedMimeType = (new finfo(FILEINFO_MIME_TYPE))->file($documentPath);
if (!is_string($detectedMimeType)
    || !in_array(strtolower($detectedMimeType), $mimeTypes[$extension], true)
) {
    http_response_code(404);
    exit;
}

$contentTypes = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$disposition = in_array($extension, ['jpg', 'png', 'pdf'], true) ? 'inline' : 'attachment';
header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Disposition: ' . $disposition . '; filename="dokumen-cmhs-' . $candidateId . '.' . $extension . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Length: ' . (string) filesize($documentPath));
readfile($documentPath);
