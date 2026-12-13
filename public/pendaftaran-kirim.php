<?php
declare(strict_types=1);

require_once __DIR__ . '/cmhs-auth.php';
require_once __DIR__ . '/cmhs-data.php';
require_once __DIR__ . '/dashboard-data.php';
require_once __DIR__ . '/pendaftaran-data.php';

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

function pendaftaran_profile_fail(array $errors, array $values): never
{
    $_SESSION['cmhs_profile_errors'] = $errors;
    $_SESSION['cmhs_profile_old'] = $values;
    header('Location: ../cmhs/dashboard', true, 303);
    exit;
}

function pendaftaran_profile_phone_is_valid(string $phone): bool
{
    $digits = preg_match_all('/[0-9]/', $phone);
    return preg_match('/^\+?[0-9][0-9 ().-]*$/D', $phone) === 1
        && strlen($phone) <= 30
        && $digits !== false
        && $digits >= 8;
}

function pendaftaran_profile_normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if (!is_string($digits)) {
        throw new RuntimeException('Nomor telepon tidak valid.');
    }

    return str_starts_with($digits, '62')
        ? '0' . substr($digits, 2)
        : $digits;
}

function pendaftaran_store_document(mixed $file): ?string
{
    if ($file === null) {
        return null;
    }
    if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
        throw new RuntimeException('Data file tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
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
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File tidak dapat diverifikasi.');
    }
    $fileSize = @filesize($temporaryPath);
    if (!is_int($fileSize) || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran setiap file maksimal 5 MB.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg'];
    if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
        throw new RuntimeException('Format file harus berupa PDF atau JPG/JPEG.');
    }
    if ($mimeType === 'application/pdf') {
        $signature = @file_get_contents($temporaryPath, false, null, 0, 5);
        if ($signature !== '%PDF-') {
            throw new RuntimeException('Isi file PDF tidak valid.');
        }
    } else {
        $imageInfo = @getimagesize($temporaryPath);
        if (!is_array($imageInfo) || ($imageInfo['mime'] ?? '') !== 'image/jpeg') {
            throw new RuntimeException('Isi file gambar tidak valid.');
        }
    }

    $uploadDirectory = __DIR__ . '/../private_uploads/cmhs';
    if (!is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0750, true)
        && !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException('Folder penyimpanan file tidak dapat dibuat.');
    }
    if (!is_writable($uploadDirectory)) {
        throw new RuntimeException('Folder penyimpanan file tidak dapat ditulis.');
    }

    $filename = 'cmhs-doc-' . bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('File tidak berhasil disimpan.');
    }

    return 'private_uploads/cmhs/' . $filename;
}

function pendaftaran_remove_document(mixed $path): void
{
    if (!is_string($path)
        || preg_match('~\Aprivate_uploads/cmhs/cmhs-doc-[a-f0-9]{32}\.(?:pdf|jpg)\z~D', $path) !== 1
    ) {
        return;
    }

    $absolutePath = __DIR__ . '/../' . $path;
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Unable to remove candidate document: ' . $absolutePath);
    }
}

$fields = [
    'nama_lengkap',
    'no_hp_aktif',
    'whatsapp',
    'jenis_kelamin',
    'kewarganegaraan',
    'kebutuhan_khusus',
    'kota',
    'kota_sekolah',
    'sekolah_asal',
    'jurusan_sekolah',
    'sumber_nilai',
    'nilai_rata_rata',
    'kampus_id',
    'jurusan_pilihan_1',
    'jurusan_pilihan_2',
    'jurusan_pilihan_3',
    'jurusan_pilihan_4',
    'persetujuan',
];
$values = [];
foreach ($fields as $field) {
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) {
        pendaftaran_profile_fail(['Isi formulir tidak valid.'], $values);
    }
    $values[$field] = trim($value);
}

if (!cmhs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    pendaftaran_profile_fail(['Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.'], $values);
}

$errors = [];
$nameLength = preg_match_all('/./us', $values['nama_lengkap'], $matches);
if ($nameLength === false || $nameLength < 2 || $nameLength > 120) {
    $errors[] = 'Nama lengkap harus berisi 2 sampai 120 karakter.';
}
if (!pendaftaran_profile_phone_is_valid($values['no_hp_aktif'])) {
    $errors[] = 'Masukkan nomor HP aktif yang valid.';
}
if (!pendaftaran_profile_phone_is_valid($values['whatsapp'])) {
    $errors[] = 'Masukkan nomor WhatsApp yang valid.';
}
if (!in_array($values['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
    $errors[] = 'Pilih jenis kelamin.';
}
if (!in_array($values['kewarganegaraan'], ['Indonesia', 'Lainnya'], true)) {
    $errors[] = 'Pilih kewarganegaraan yang valid.';
}
if (!in_array($values['kebutuhan_khusus'], ['Tidak ada', 'Ya'], true)) {
    $errors[] = 'Pilih informasi kebutuhan khusus yang valid.';
}
foreach ([
    'kota' => ['Kota domisili', 100, false],
    'kota_sekolah' => ['Kota/Kabupaten sekolah', 100, true],
    'sekolah_asal' => ['Nama sekolah asal', 160, true],
    'jurusan_sekolah' => ['Jurusan sekolah', 120, true],
] as $field => [$label, $maximum, $required]) {
    $length = preg_match_all('/./us', $values[$field], $matches);
    if ($length === false || $length > $maximum || ($required && $length < 2)) {
        $errors[] = $label . ($required ? ' wajib diisi dan ' : ' ') . 'maksimal ' . $maximum . ' karakter.';
    }
}
if (!in_array($values['sumber_nilai'], ['Belum Ada Nilai Akhir', 'Nilai Rapor', 'Nilai Ujian'], true)) {
    $errors[] = 'Pilih sumber nilai yang valid.';
}
if ($values['nilai_rata_rata'] !== ''
    && (!is_numeric($values['nilai_rata_rata'])
        || (float) $values['nilai_rata_rata'] < 0
        || (float) $values['nilai_rata_rata'] > 100)
) {
    $errors[] = 'Nilai rata-rata harus berada antara 0 dan 100.';
}
$campusId = filter_var($values['kampus_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($campusId === false) {
    $errors[] = 'Pilih kampus yang tersedia.';
}
if ($values['persetujuan'] !== '1') {
    $errors[] = 'Persetujuan penggunaan data perlu dicentang.';
}
if ($errors !== []) {
    pendaftaran_profile_fail($errors, $values);
}

$newDocuments = [];
try {
    require_once __DIR__ . '/../koneksi.php';
    dashboard_schema_ensure($koneksi);
    cmhs_schema_ensure($koneksi);
    pendaftaran_schema_ensure($koneksi);

    $campusQuery = $koneksi->prepare('SELECT `id`, `nama` FROM `kampus` WHERE `id` = ?');
    $campusQuery->execute([$campusId]);
    $campus = $campusQuery->fetch();
    if (!is_array($campus)) {
        pendaftaran_profile_fail(['Kampus yang dipilih sudah tidak tersedia. Pilih kampus lain.'], $values);
    }

    $majorIdsQuery = $koneksi->prepare(
        'SELECT `id` FROM `jurusan` WHERE `campus_id` = ? ORDER BY `id`'
    );
    $majorIdsQuery->execute([$campusId]);
    $availableMajorIds = array_map('intval', $majorIdsQuery->fetchAll(PDO::FETCH_COLUMN));
    $requiredPreferences = min(4, count($availableMajorIds));
    if ($requiredPreferences === 0) {
        pendaftaran_profile_fail(
            ['Belum ada jurusan yang terdaftar untuk kampus ini. Silakan hubungi admin.'],
            $values
        );
    }

    $preferenceIds = [];
    foreach (range(1, 4) as $preference) {
        $rawId = $values['jurusan_pilihan_' . $preference];
        if ($rawId === '') {
            if ($preference <= $requiredPreferences) {
                $errors[] = 'Pilih jurusan untuk pilihan ' . $preference . '.';
            }
            $preferenceIds[] = null;
            continue;
        }

        $majorId = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($majorId === false || !in_array((int) $majorId, $availableMajorIds, true)) {
            $errors[] = 'Jurusan pilihan ' . $preference . ' tidak tersedia pada kampus yang dipilih.';
            $preferenceIds[] = null;
            continue;
        }
        if (in_array((int) $majorId, $preferenceIds, true)) {
            $errors[] = 'Setiap pilihan jurusan harus berbeda.';
        }
        $preferenceIds[] = (int) $majorId;
    }
    if ($errors !== []) {
        pendaftaran_profile_fail($errors, $values);
    }

    $majorNames = [];
    if ($preferenceIds !== []) {
        $majorQuery = $koneksi->prepare(
            'SELECT `id`, `nama` FROM `jurusan`
            WHERE `campus_id` = ? AND `id` IN (?, ?, ?, ?)'
        );
        $majorQuery->execute([$campusId, ...array_map(
            static fn (?int $id): int => $id ?? 0,
            $preferenceIds
        )]);
        foreach ($majorQuery->fetchAll() as $major) {
            $majorNames[(int) $major['id']] = $major['nama'];
        }
    }
    $selectedMajorNames = [];
    foreach ($preferenceIds as $preferenceId) {
        if ($preferenceId !== null && isset($majorNames[$preferenceId])) {
            $selectedMajorNames[] = $majorNames[$preferenceId];
        }
    }

    $accountQuery = $koneksi->prepare('SELECT `email` FROM `cmhs` WHERE `id` = ?');
    $accountQuery->execute([$_SESSION['cmhs_id']]);
    $email = $accountQuery->fetchColumn();
    if (!is_string($email)) {
        $_SESSION = [];
        header('Location: ../cmhs/login', true, 303);
        exit;
    }

    $oldDocumentsQuery = $koneksi->prepare(
        'SELECT `file_nilai`, `file_ijazah` FROM `pendaftaran` WHERE `cmhs_id` = ?'
    );
    $oldDocumentsQuery->execute([$_SESSION['cmhs_id']]);
    $oldDocuments = $oldDocumentsQuery->fetch() ?: ['file_nilai' => '', 'file_ijazah' => ''];
    foreach (['file_nilai', 'file_ijazah'] as $documentField) {
        $uploadedPath = pendaftaran_store_document($_FILES[$documentField] ?? null);
        $newDocuments[$documentField] = $uploadedPath;
    }

    $storedDocuments = [
        'file_nilai' => $newDocuments['file_nilai'] ?? $oldDocuments['file_nilai'],
        'file_ijazah' => $newDocuments['file_ijazah'] ?? $oldDocuments['file_ijazah'],
    ];
    $score = $values['nilai_rata_rata'] === '' ? null : number_format((float) $values['nilai_rata_rata'], 2, '.', '');
    $applicationValues = [
        'cmhs_id' => $_SESSION['cmhs_id'],
        'nama_lengkap' => $values['nama_lengkap'],
        'whatsapp' => pendaftaran_profile_normalize_phone($values['whatsapp']),
        'no_hp_aktif' => pendaftaran_profile_normalize_phone($values['no_hp_aktif']),
        'email' => $email,
        'jenis_kelamin' => $values['jenis_kelamin'],
        'kewarganegaraan' => $values['kewarganegaraan'],
        'kebutuhan_khusus' => $values['kebutuhan_khusus'],
        'kota' => $values['kota'],
        'kota_sekolah' => $values['kota_sekolah'],
        'sekolah_asal' => $values['sekolah_asal'],
        'jurusan_sekolah' => $values['jurusan_sekolah'],
        'sumber_nilai' => $values['sumber_nilai'],
        'nilai_rata_rata' => $score,
        'file_nilai' => $storedDocuments['file_nilai'],
        'file_ijazah' => $storedDocuments['file_ijazah'],
        'pendidikan_terakhir' => '',
        'kampus_id' => $campusId,
        'jurusan_pilihan_1' => $preferenceIds[0] ?? null,
        'jurusan_pilihan_2' => $preferenceIds[1] ?? null,
        'jurusan_pilihan_3' => $preferenceIds[2] ?? null,
        'jurusan_pilihan_4' => $preferenceIds[3] ?? null,
        'kampus_nama' => $campus['nama'],
        'jurusan_nama' => $selectedMajorNames[0] ?? '',
        'catatan' => '',
        'persetujuan' => 1,
    ];

    $koneksi->beginTransaction();
    $updateAccount = $koneksi->prepare(
        'UPDATE `cmhs` SET `nama_lengkap` = ? WHERE `id` = ?'
    );
    $updateAccount->execute([$values['nama_lengkap'], $_SESSION['cmhs_id']]);

    $existingApplication = $koneksi->prepare(
        'SELECT `id` FROM `pendaftaran` WHERE `cmhs_id` = ? LIMIT 1'
    );
    $existingApplication->execute([$_SESSION['cmhs_id']]);
    $applicationId = $existingApplication->fetchColumn();
    dashboard_data_save(
        $koneksi,
        'pendaftaran',
        $applicationId === false ? null : (int) $applicationId,
        $applicationValues
    );
    $koneksi->commit();
    $_SESSION['cmhs_name'] = $values['nama_lengkap'];

    foreach (['file_nilai', 'file_ijazah'] as $documentField) {
        if (($newDocuments[$documentField] ?? null) !== null
            && $oldDocuments[$documentField] !== $newDocuments[$documentField]
        ) {
            pendaftaran_remove_document($oldDocuments[$documentField]);
        }
    }
} catch (PDOException $exception) {
    foreach ($newDocuments as $path) {
        pendaftaran_remove_document($path);
    }
    if (isset($koneksi) && $koneksi instanceof PDO && $koneksi->inTransaction()) {
        $koneksi->rollBack();
    }
    error_log('Candidate profile save failed: ' . $exception->getMessage());
    pendaftaran_profile_fail(['Data admisi belum dapat disimpan. Silakan coba lagi nanti.'], $values);
} catch (RuntimeException $exception) {
    foreach ($newDocuments as $path) {
        pendaftaran_remove_document($path);
    }
    if (isset($koneksi) && $koneksi instanceof PDO && $koneksi->inTransaction()) {
        $koneksi->rollBack();
    }
    pendaftaran_profile_fail([$exception->getMessage()], $values);
}

header('Location: ../cmhs/dashboard?status=saved', true, 303);
exit;
