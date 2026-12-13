<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/dashboard-data.php';

if (!dashboard_is_authenticated()) {
    header('Location: ../auth');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo 'Metode tidak diizinkan.';
    exit;
}

function dashboard_kampus_fail(string $message, array $values = [], string $recordId = ''): never
{
    $_SESSION['dashboard_kampus_error'] = $message;
    $_SESSION['dashboard_kampus_form_values'] = $values;
    $editQuery = $recordId !== '' ? '&edit=' . rawurlencode($recordId) : '';
    header('Location: ../dashboard?menu=kampus' . $editQuery, true, 303);
    exit;
}

function dashboard_kampus_logo_is_managed(mixed $logo): bool
{
    return is_string($logo)
        && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $logo) === 1;
}

function dashboard_kampus_remove_logo(mixed $logo): void
{
    if (!dashboard_kampus_logo_is_managed($logo)) {
        return;
    }

    $path = __DIR__ . '/' . $logo;
    if (is_file($path) && !unlink($path)) {
        error_log('Unable to remove campus logo file: ' . $path);
    }
}

function dashboard_kampus_store_logo(mixed $file): ?string
{
    if ($file === null) {
        return null;
    }
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        throw new RuntimeException('Data file logo tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran logo melebihi batas unggah server.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran logo terlalu besar.',
            UPLOAD_ERR_PARTIAL => 'Logo hanya terunggah sebagian. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara unggahan tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan logo.',
            UPLOAD_ERR_EXTENSION => 'Unggahan logo dihentikan oleh konfigurasi server.',
        ];
        throw new RuntimeException($uploadErrors[$file['error']] ?? 'Logo gagal diunggah.');
    }

    $temporaryPath = $file['tmp_name'] ?? null;
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File logo tidak dapat diverifikasi.');
    }

    $fileSize = @filesize($temporaryPath);
    if (!is_int($fileSize) || $fileSize < 1 || $fileSize > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran logo maksimal 2 MB.');
    }

    $imageInfo = @getimagesize($temporaryPath);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_array($imageInfo)
        || !isset($extensions[$mimeType])
        || !isset($imageInfo['mime'])
        || $imageInfo['mime'] !== $mimeType
    ) {
        throw new RuntimeException('Format logo harus berupa JPEG, PNG, atau WebP.');
    }
    if (!isset($imageInfo[0], $imageInfo[1])
        || !is_int($imageInfo[0])
        || !is_int($imageInfo[1])
        || $imageInfo[0] < 1
        || $imageInfo[1] < 1
        || $imageInfo[0] > 5000
        || $imageInfo[1] > 5000
    ) {
        throw new RuntimeException('Dimensi logo maksimal 5.000 x 5.000 piksel.');
    }

    $uploadDirectory = __DIR__ . '/uploads/kampus';
    if (!is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0755, true)
        && !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException('Folder penyimpanan logo tidak dapat dibuat.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('Folder penyimpanan logo tidak dapat ditulis.');
    }

    $filename = 'campus-' . bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('Logo tidak berhasil disimpan.');
    }

    return 'uploads/kampus/' . $filename;
}

$token = $_POST['csrf_token'] ?? null;
if (!dashboard_csrf_is_valid($token)) {
    dashboard_kampus_fail('Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.');
}

$action = $_POST['action'] ?? null;
$recordId = $_POST['record_id'] ?? '';
if (!is_string($action)
    || !in_array($action, ['create', 'update', 'delete'], true)
    || !is_string($recordId)
) {
    dashboard_kampus_fail('Permintaan pengelolaan kampus tidak valid.');
}

$recordIdValue = $recordId === ''
    ? false
    : filter_var($recordId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (($action === 'create' && $recordId !== '')
    || ($action !== 'create' && $recordIdValue === false)
) {
    dashboard_kampus_fail('Pilih kampus yang valid untuk diproses.', [], $recordId);
}
$recordIdNumber = $recordIdValue === false ? null : (int) $recordIdValue;

$values = [];
if ($action !== 'delete') {
    $jalur = $_POST['jalur'] ?? null;
    if (!is_string($jalur) || !in_array($jalur, ['reguler', 'beasiswa'], true)) {
        dashboard_kampus_fail('Pilih jalur penerimaan kampus.', $values, $recordId);
    }

    $values['jalur'] = $jalur;
    $fields = [
        'nama' => ['label' => 'Nama kampus', 'max' => 120, 'required' => true],
        'location_id' => ['label' => 'Lokasi', 'max' => 10, 'required' => true],
        'deskripsi' => ['label' => 'Deskripsi', 'max' => 800, 'required' => false],
    ];
    foreach ($fields as $key => $field) {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            dashboard_kampus_fail('Isi formulir tidak valid.', $values, $recordId);
        }

        $value = trim($value);
        $values[$key] = $value;
        if ($field['required'] && $value === '') {
            dashboard_kampus_fail($field['label'] . ' wajib diisi.', $values, $recordId);
        }
        if (strlen($value) > $field['max']) {
            dashboard_kampus_fail($field['label'] . ' terlalu panjang.', $values, $recordId);
        }
    }
}

$newLogoPath = null;
try {
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);

    if ($action === 'delete') {
        $select = $koneksi->prepare('SELECT `logo` FROM `kampus` WHERE `id` = ?');
        $select->execute([$recordIdNumber]);
        $oldLogoPath = $select->fetchColumn();
        if (!is_string($oldLogoPath)) {
            throw new RuntimeException('Data kampus tidak ditemukan.');
        }

        dashboard_data_delete($koneksi, 'kampus', $recordIdNumber);
        dashboard_kampus_remove_logo($oldLogoPath);
        header('Location: ../dashboard?menu=kampus&status=deleted', true, 303);
        exit;
    }

    $locationId = filter_var(
        $values['location_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($locationId === false) {
        throw new RuntimeException('Pilih lokasi yang valid.');
    }
    $locationExists = $koneksi->prepare('SELECT 1 FROM `lokasi` WHERE `id` = ?');
    $locationExists->execute([$locationId]);
    if ($locationExists->fetchColumn() === false) {
        throw new RuntimeException('Lokasi yang dipilih tidak ditemukan.');
    }
    $values['location_id'] = $locationId;

    $oldLogoPath = '';
    if ($action === 'update') {
        $select = $koneksi->prepare('SELECT `logo` FROM `kampus` WHERE `id` = ?');
        $select->execute([$recordIdNumber]);
        $storedLogo = $select->fetchColumn();
        if (!is_string($storedLogo)) {
            throw new RuntimeException('Data kampus yang akan diubah tidak ditemukan.');
        }
        $oldLogoPath = $storedLogo;
    }

    $newLogoPath = dashboard_kampus_store_logo($_FILES['logo'] ?? null);
    if ($action === 'create' && $newLogoPath === null) {
        throw new RuntimeException('Logo wajib dipilih saat menambahkan kampus.');
    }

    $campusValues = $values;
    $campusValues['logo'] = $newLogoPath ?? $oldLogoPath;
    dashboard_data_save(
        $koneksi,
        'kampus',
        $action === 'update' ? $recordIdNumber : null,
        $campusValues
    );

    if ($newLogoPath !== null && $oldLogoPath !== '') {
        dashboard_kampus_remove_logo($oldLogoPath);
    }

    $status = $action === 'update' ? 'updated' : 'created';
    header('Location: ../dashboard?menu=kampus&status=' . $status, true, 303);
    exit;
} catch (RuntimeException $exception) {
    if ($newLogoPath !== null) {
        dashboard_kampus_remove_logo($newLogoPath);
    }
    dashboard_kampus_fail($exception->getMessage(), $values, $recordId);
} catch (PDOException $exception) {
    if ($newLogoPath !== null) {
        dashboard_kampus_remove_logo($newLogoPath);
    }
    error_log('Campus management action failed: ' . $exception->getMessage());
    dashboard_kampus_fail('Data kampus tidak berhasil diproses. Silakan coba lagi.', $values, $recordId);
}
