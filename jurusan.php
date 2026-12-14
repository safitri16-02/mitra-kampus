<?php
require_once __DIR__ . '/includes/site-data-page.php';
require_once __DIR__ . '/includes/site-major-filter.php';

$pageTitle = 'Jurusan | MITRA KAMPUS';
$pageDescription = '';
$pageCss = 'assets/css/jurusan.css';
$activePage = 'jurusan';
require_once __DIR__ . '/includes/site-header.php';
?>
<section class="hero py-5">
    <div class="container py-5 text-center">
      <span class="badge rounded-pill bg-navy text-white px-3 py-2 mb-3">JURUSAN</span>
      <h1 class="display-5 text-navy mb-3">Pilih jurusan yang sesuai dengan kebutuhan kerja Anda</h1>
      <p class="lead text-secondary mx-auto mb-0" style="max-width:700px;">Berbagai pilihan program studi dirancang untuk mendukung karier, promosi jabatan, serta kebutuhan masa depan tanpa mengganggu pekerjaan utama.</p>
    </div>
  </section>

  <main class="container py-5">
    <?php require __DIR__ . '/views/major-list.php'; ?>
  </main>

  <section class="py-5 bg-light border-top">
    <div class="container">
      <h2 class="text-navy mb-4 text-center">Bagaimana memilih jurusan?</h2>
      <div class="row g-4 text-center">
        <div class="col-md-4">
          <div class="card-custom h-100 p-4">
            <div class="fs-2 mb-3 text-orange"><i class="bi bi-briefcase"></i></div>
            <h5 class="text-navy">Sesuaikan dengan pekerjaan</h5>
            <p class="text-secondary mb-0">Pilih jurusan yang mendukung kerja Anda saat ini dan masa depan.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-custom h-100 p-4">
            <div class="fs-2 mb-3 text-orange"><i class="bi bi-graph-up"></i></div>
            <h5 class="text-navy">Tingkatkan peluang karier</h5>
            <p class="text-secondary mb-0">Prodi yang tepat membuka kesempatan promosi dan pengembangan keterampilan.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card-custom h-100 p-4">
            <div class="fs-2 mb-3 text-orange"><i class="bi bi-calendar3"></i></div>
            <h5 class="text-navy">Pilih jadwal yang realistis</h5>
            <p class="text-secondary mb-0">Pilih kelas malam, weekend, atau blended yang paling sesuai.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
<?php require __DIR__ . '/includes/site-footer.php'; ?>
