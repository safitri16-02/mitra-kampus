<?php
require_once __DIR__ . '/includes/site-data-page.php';

$majorIdValue = $_GET['id'] ?? null;
$majorId = is_string($majorIdValue)
    ? filter_var($majorIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$major = null;
if ($majorId === false) {
    http_response_code(404);
} elseif ($siteDataError === null) {
    foreach ($siteData['jurusan'] as $candidateMajor) {
        if ((int) $candidateMajor['id'] === $majorId) {
            $major = $candidateMajor;
            break;
        }
    }
    if ($major === null) {
        http_response_code(404);
    }
}

$pageTitle = 'Detail Jurusan | MITRA KAMPUS';
$pageDescription = 'Informasi detail jurusan dan kampus mitra Mitra Kampus.';
$pageCss = 'assets/css/jurusan-detail.css';
$activePage = 'jurusan-detail';
if ($major !== null) {
    $pageTitle = (string) $major['nama'] . ' | Detail Jurusan | MITRA KAMPUS';
}
require_once __DIR__ . '/includes/site-header.php';
?>
<main class="container py-5">
    <nav aria-label="Breadcrumb" class="mb-4">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="./#kampus-mitra">Kampus mitra</a></li>
        <li class="breadcrumb-item"><a href="./jurusan">Daftar jurusan</a></li>
        <li class="breadcrumb-item active" aria-current="page">Detail jurusan</li>
      </ol>
    </nav>
    <?php if ($siteDataError !== null): ?>
      <div class="alert alert-warning" role="alert"><?= site_h($siteDataError) ?></div>
    <?php elseif ($major === null): ?>
      <div class="alert alert-warning" role="alert">Detail jurusan tidak ditemukan. Kembali ke daftar jurusan untuk memilih program studi.</div>
    <?php else: ?>
    <section class="card-custom p-4 p-md-5">
      <span class="badge bg-primary bg-opacity-10 text-navy mb-3">DETAIL JURUSAN</span>
      <h1 class="display-6 fw-bold text-navy mb-2"><?= site_h($major['nama']) ?></h1>
      <?php if (!empty($major['kampus_nama'])): ?>
        <p class="fw-semibold text-secondary mb-3"><?= site_h($major['kampus_nama']) ?></p>
      <?php endif; ?>
      <p class="text-secondary mb-4"><?= site_h($major['deskripsi'] ?: 'Informasi jurusan belum tersedia.') ?></p>
      <h2 class="h5 fw-bold text-navy">Rincian biaya</h2>
      <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle mb-0 w-100">
          <tbody>
            <tr><th class="text-secondary fw-semibold" scope="row" style="width:62%">Jalur penerimaan</th><td class="fw-bold text-navy" style="width:38%"><?= site_h(($major['kampus_jalur'] ?? '') === 'beasiswa' ? 'Beasiswa' : 'Reguler') ?></td></tr>
            <tr><th class="text-secondary fw-semibold" scope="row">Biaya pendaftaran</th><td class="fw-bold text-navy"><?= site_h(site_fee_text($major['biaya_pendaftaran'] ?? '')) ?></td></tr>
            <tr><th class="text-secondary fw-semibold" scope="row">Biaya awal</th><td class="fw-bold text-navy"><?= site_h(site_fee_text($major['biaya_awal'] ?? '')) ?></td></tr>
            <tr><th class="text-secondary fw-semibold" scope="row">Biaya per bulan</th><td class="fw-bold text-navy"><?= site_h(site_fee_text($major['biaya'] ?? '')) ?></td></tr>
            <tr><th class="text-secondary fw-semibold" scope="row">Biaya per semester</th><td class="fw-bold text-navy"><?= site_h(site_fee_text($major['biaya_per_semester'] ?? '')) ?></td></tr>
          </tbody>
        </table>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="./jurusan">Kembali ke daftar jurusan</a>
        <?php if (!empty($major['campus_id'])): ?>
          <a class="btn btn-navy" href="./pendaftaran?kampus=<?= rawurlencode((string) $major['campus_id']) ?>">Daftar di kampus ini</a>
        <?php endif; ?>
      </div>
    </section>
    <?php endif; ?>
  </main>
<?php require __DIR__ . '/includes/site-footer.php'; ?>
