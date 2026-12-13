<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';
require_once __DIR__ . '/cmhs-data.php';
require_once __DIR__ . '/dashboard-data.php';
require_once __DIR__ . '/pendaftaran-data.php';
require_once __DIR__ . '/pembayaran-data.php';

if (!cmhs_is_authenticated()) {
    header('Location: ../cmhs/login', true, 303);
    exit;
}

if (cmhs_password_change_required()) {
    header('Location: ../cmhs/password-change', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Metode tidak diizinkan.';
    exit;
}

function pembayaran_fail(string $message, array $values = []): never
{
    $_SESSION['cmhs_payment_error'] = $message;
    $_SESSION['cmhs_payment_old'] = $values;
    header('Location: ../cmhs/dashboard?menu=pembayaran', true, 303);
    exit;
}

function pembayaran_store_proof(mixed $file): string
{
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        throw new RuntimeException('Data file tidak valid.');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_NO_FILE => 'Pilih file bukti pembayaran.',
            UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas unggah server.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file terlalu besar.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara unggahan tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh konfigurasi server.',
        ];
        throw new RuntimeException($uploadErrors[$file['error']] ?? 'File gagal diunggah.');
    }

    $temporaryPath = $file['tmp_name'] ?? null;
    $originalName = $file['name'] ?? null;
    if (!is_string($temporaryPath)
        || !is_uploaded_file($temporaryPath)
        || !is_string($originalName)
    ) {
        throw new RuntimeException('File tidak dapat diverifikasi.');
    }

    $fileSize = @filesize($temporaryPath);
    if (!is_int($fileSize) || $fileSize < 1 || $fileSize > 4 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file bukti pembayaran maksimal 4 MB.');
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'doc', 'docx', 'pdf'], true)) {
        throw new RuntimeException('Format file harus JPG, PNG, DOC, DOCX, atau PDF.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if (!is_string($mimeType)) {
        throw new RuntimeException('Jenis file tidak dapat diverifikasi.');
    }

    if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
        $imageInfo = @getimagesize($temporaryPath);
        $expectedMime = $extension === 'png' ? 'image/png' : 'image/jpeg';
        if (!is_array($imageInfo)
            || ($imageInfo['mime'] ?? '') !== $expectedMime
            || $mimeType !== $expectedMime
        ) {
            throw new RuntimeException('Isi file gambar tidak valid.');
        }
        $extension = $extension === 'jpeg' ? 'jpg' : $extension;
    } elseif ($extension === 'pdf') {
        $signature = @file_get_contents($temporaryPath, false, null, 0, 5);
        if ($mimeType !== 'application/pdf' || $signature !== '%PDF-') {
            throw new RuntimeException('Isi file PDF tidak valid.');
        }
    } elseif ($extension === 'doc') {
        $signature = @file_get_contents($temporaryPath, false, null, 0, 8);
        $validMime = in_array(strtolower($mimeType), [
            'application/msword',
            'application/x-ole-storage',
            'application/cdfv2',
        ], true);
        if (!$validMime || $signature !== hex2bin('D0CF11E0A1B11AE1')) {
            throw new RuntimeException('Isi file DOC tidak valid.');
        }
    } else {
        $validMime = in_array(strtolower($mimeType), [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
        ], true);
        if (!$validMime || !class_exists(ZipArchive::class)) {
            throw new RuntimeException('Server tidak dapat memvalidasi file DOCX.');
        }
        $archive = new ZipArchive();
        if ($archive->open($temporaryPath) !== true) {
            throw new RuntimeException('Isi file DOCX tidak valid.');
        }
        $isWordDocument = $archive->locateName('[Content_Types].xml') !== false
            && $archive->locateName('word/document.xml') !== false;
        $archive->close();
        if (!$isWordDocument) {
            throw new RuntimeException('Isi file DOCX tidak valid.');
        }
    }

    $uploadDirectory = __DIR__ . '/../private_uploads/cmhs/payments';
    if (!is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0750, true)
        && !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException('Folder penyimpanan file tidak dapat dibuat.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('Folder penyimpanan file tidak dapat ditulis.');
    }

    $filename = 'payment-proof-' . bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Bukti pembayaran tidak berhasil disimpan.');
    }

    return 'private_uploads/cmhs/payments/' . $filename;
}

function pembayaran_remove_proof(mixed $path): void
{
    if (!is_string($path)
        || preg_match('~\Aprivate_uploads/cmhs/payments/payment-proof-[a-f0-9]{32}\.(?:jpg|png|doc|docx|pdf)\z~D', $path) !== 1
    ) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Unable to remove candidate payment proof: ' . $absolutePath);
    }
}

$dateValue = $_POST['tanggal_pembayaran'] ?? '';
$amountValue = $_POST['nominal'] ?? '';
if (!is_string($dateValue) || !is_string($amountValue)) {
    pembayaran_fail('Isi formulir pembayaran tidak valid.');
}

$dateValue = trim($dateValue);
$amountValue = trim($amountValue);
$oldValues = ['tanggal_pembayaran' => $dateValue, 'nominal' => $amountValue];
if (!cmhs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    pembayaran_fail('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.', $oldValues);
}

$paymentDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateValue);
if ($paymentDate === false
    || $paymentDate->format('Y-m-d') !== $dateValue
    || $paymentDate > new DateTimeImmutable('today')
) {
    pembayaran_fail('Masukkan tanggal pembayaran yang valid dan tidak melebihi hari ini.', $oldValues);
}

if (preg_match('/\A\d{1,12}(?:\.\d{1,2})?\z/D', $amountValue) !== 1) {
    pembayaran_fail('Nominal pembayaran harus lebih dari Rp 0 dan maksimal 12 digit.', $oldValues);
}
$amountParts = explode('.', $amountValue, 2);
$wholeAmount = ltrim($amountParts[0], '0');
$wholeAmount = $wholeAmount === '' ? '0' : $wholeAmount;
$fractionAmount = str_pad($amountParts[1] ?? '', 2, '0');
if ($wholeAmount === '0' && $fractionAmount === '00') {
    pembayaran_fail('Nominal pembayaran harus lebih dari Rp 0.', $oldValues);
}
$normalizedAmount = $wholeAmount . '.' . $fractionAmount;

$storedProof = null;
try {
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);
    cmhs_schema_ensure($koneksi);
    pendaftaran_schema_ensure($koneksi);
    pembayaran_schema_ensure($koneksi);

    $applicationQuery = $koneksi->prepare(
        'SELECT `id` FROM `pendaftaran` WHERE `cmhs_id` = ? LIMIT 1'
    );
    $applicationQuery->execute([$_SESSION['cmhs_id']]);
    $applicationId = $applicationQuery->fetchColumn();
    if ($applicationId === false) {
        pembayaran_fail('Lengkapi data admisi sebelum mengirim bukti pembayaran.', $oldValues);
    }

    $storedProof = pembayaran_store_proof($_FILES['file_bukti'] ?? null);
    $insert = $koneksi->prepare(
        'INSERT INTO `pembayaran`
            (`pendaftaran_id`, `tanggal_pembayaran`, `nominal`, `file_bukti`, `status`)
        VALUES (?, ?, ?, ?, ?)'
    );
    $insert->execute([
        (int) $applicationId,
        $dateValue,
        $normalizedAmount,
        $storedProof,
        'Menunggu verifikasi',
    ]);
} catch (PDOException $exception) {
    pembayaran_remove_proof($storedProof);
    error_log('Candidate payment upload failed: ' . $exception->getMessage());
    pembayaran_fail('Bukti pembayaran belum dapat disimpan. Silakan coba lagi nanti.', $oldValues);
} catch (RuntimeException $exception) {
    pembayaran_remove_proof($storedProof);
    pembayaran_fail($exception->getMessage(), $oldValues);
}

header('Location: ../cmhs/dashboard?menu=pembayaran&payment_status=saved', true, 303);
exit;
