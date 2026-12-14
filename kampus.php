<?php
require_once __DIR__ . '/includes/site-data-page.php';
require_once __DIR__ . '/includes/site-campus-filter.php';

$pageTitle = 'Kampus Mitra | MITRA KAMPUS';
$pageDescription = '';
$pageCss = 'assets/css/kampus.css';
$activePage = 'kampus';
require_once __DIR__ . '/includes/site-header.php';
?>
<section class="hero py-5">
    <div class="container py-5 text-center">
      <span class="badge rounded-pill badge-sky px-3 py-2 mb-3">KAMPUS MITRA</span>
      <h1 class="display-5 mb-3">Pilih kampus mitra yang tepat untuk karier Anda</h1>
      <p class="lead mx-auto mb-0" style="max-width:700px;">Kami membantu merekomendasikan perguruan tinggi dengan jadwal fleksibel, proses pendaftaran sederhana, dan program kuliah yang ramah bagi pekerja.</p>
    </div>
  </section>

  <main class="container py-5">
    <?php require __DIR__ . '/views/campus-list.php'; ?>
  </main>

  <section class="py-5 bg-light border-top">
    <div class="container">
      <div class="row align-items-center g-4">
        <div class="col-lg-6">
          <h2 class="text-navy mb-3">Kenapa memilih program kuliah karyawan?</h2>
          <p class="text-secondary mb-0">Program ini dirancang agar tetap produktif di pekerjaan sambil menyiapkan jenjang karier yang lebih tinggi. Anda bisa memilih kelas malam, akhir pekan, atau blended learning sesuai kebutuhan.</p>
        </div>
        <div class="col-lg-6">
          <div class="row g-3">
            <div class="col-md-6">
              <div class="card-custom p-3 h-100">
                <div class="fs-2 mb-2 text-orange"><i class="bi bi-clock-history"></i></div>
                <h5 class="text-navy">Jadwal Fleksibel</h5>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card-custom p-3 h-100">
                <div class="fs-2 mb-2 text-orange"><i class="bi bi-wallet2"></i></div>
                <h5 class="text-navy">Cicilan Ringan</h5>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card-custom p-3 h-100">
                <div class="fs-2 mb-2 text-orange"><i class="bi bi-mortarboard-fill"></i></div>
                <h5 class="text-navy">Prodi Praktis</h5>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card-custom p-3 h-100">
                <div class="fs-2 mb-2 text-orange"><i class="bi bi-people-fill"></i></div>
                <h5 class="text-navy">Dukungan Konseling</h5>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

<?php require __DIR__ . '/includes/site-footer.php'; ?>
