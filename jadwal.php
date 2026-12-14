<?php
$pageTitle = 'Jadwal Kuliah | MITRA KAMPUS';
$pageDescription = '';
$pageCss = 'assets/css/jadwal.css';
$activePage = 'jadwal';
require_once __DIR__ . '/includes/site-header.php';
?>
<section class="hero py-5">
    <div class="container py-5 text-center">
      <span class="badge rounded-pill bg-warning text-dark px-3 py-2 mb-3">JADWAL KULIAH</span>
      <h1 class="display-5 mb-3">Jadwal yang fleksibel untuk karyawan aktif</h1>
      <p class="lead mx-auto mb-0" style="max-width:700px;">Anda bisa memilih format perkuliahan yang paling cocok dengan pekerjaan dan ritme hidup, tanpa harus mengorbankan kewajiban utama.</p>
    </div>
  </section>

  <main class="container py-5">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card-custom h-100 p-4">
          <div class="schedule-pill px-3 py-2 rounded-pill d-inline-block mb-3">Kelas Malam</div>
          <h3 class="text-navy">Malam Hari</h3>
          <p class="text-secondary">Cocok untuk pekerja yang memiliki jam kerja siang dan ingin belajar di waktu sore hingga malam.</p>
          <ul class="small text-secondary mb-0 list-unstyled">
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Biasanya mulai pukul 18.30</li>
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Ideal untuk pegawai kantoran</li>
          </ul>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card-custom h-100 p-4">
          <div class="schedule-pill px-3 py-2 rounded-pill d-inline-block mb-3">Akhir Pekan</div>
          <h3 class="text-navy">Weekend</h3>
          <p class="text-secondary">Pilihan terbaik bagi karyawan yang ingin fokus sepenuhnya pada proses belajar di hari Sabtu dan Minggu.</p>
          <ul class="small text-secondary mb-0 list-unstyled">
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Class meeting di akhir pekan</li>
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Nyaman untuk pekerja padat</li>
          </ul>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card-custom h-100 p-4">
          <div class="schedule-pill px-3 py-2 rounded-pill d-inline-block mb-3">Blended</div>
          <h3 class="text-navy">Hybrid / Blended</h3>
          <p class="text-secondary">Kombinasi pembelajaran online dan tatap muka, sangat cocok untuk yang sibuk tetapi tetap ingin efektif belajar.</p>
          <ul class="small text-secondary mb-0 list-unstyled">
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>LMS dan materi online</li>
            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Waktu belajar lebih fleksibel</li>
          </ul>
        </div>
      </div>
    </div>

    <div class="mt-5 card-custom p-4">
      <h3 class="text-navy mb-3">Tips memilih jadwal</h3>
      <div class="row g-3">
        <div class="col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <strong class="d-block text-navy mb-2">Untuk pekerja kantoran</strong>
            <p class="text-secondary mb-0">Coba kelas malam atau hybrid agar tetap bisa fokus di pekerjaan.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <strong class="d-block text-navy mb-2">Untuk pekerja shift</strong>
            <p class="text-secondary mb-0">Weekend atau sistem blended lebih realistik dan membantu konsistensi belajar.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="border rounded-3 p-3 h-100">
            <strong class="d-block text-navy mb-2">Untuk target cepat lulus</strong>
            <p class="text-secondary mb-0">Pilih jadwal yang paling konsisten, bukan sekadar yang paling mudah di awal.</p>
          </div>
        </div>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/site-footer.php'; ?>
