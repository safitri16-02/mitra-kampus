<?php
$pageTitle = 'Tentang MITRA KAMPUS | Pusat Informasi Kuliah Karyawan';
$pageDescription = 'Kenali Mitra Kampus, pusat informasi kuliah karyawan dengan pilihan kampus mitra, jurusan, dan jadwal kuliah fleksibel.';
$pageCss = 'assets/css/tentang.css';
$activePage = 'tentang';
require_once __DIR__ . '/includes/site-header.php';
?>
<main>
    <section class="about-hero py-5 border-bottom">
      <div class="container py-lg-5">
        <div class="row align-items-center g-5">
          <div class="col-lg-7">
            <span class="badge rounded-pill bg-warning text-dark px-3 py-2 mb-3">TENTANG MITRA KAMPUS</span>
            <h1 class="display-4 fw-bold text-navy mb-4">Membantu Anda menemukan jalan untuk kuliah</h1>
            <p class="lead text-secondary mb-4">
              MITRA KAMPUS adalah pusat informasi yang membantu calon mahasiswa dan para pekerja mengenal pilihan kampus mitra, program studi, jadwal kuliah, serta informasi pendaftaran dalam satu tempat.
            </p>
            <p class="text-secondary mb-4">
              Kami percaya pekerjaan dan pendidikan dapat berjalan beriringan. Karena itu, informasi kami disusun agar Anda lebih mudah membandingkan pilihan kuliah yang sesuai dengan kebutuhan, waktu, dan rencana masa depan.
            </p>
            <a class="btn btn-navy btn-lg" href="./kampus">
              <i class="bi bi-buildings me-2"></i>Lihat Kampus Mitra
            </a>
          </div>
          <div class="col-lg-5">
            <div class="rounded-5 overflow-hidden shadow-lg border border-4 border-white">
              <img
                class="w-100"
                style="aspect-ratio: 1.15 / 1; object-fit: cover;"
                src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1200&q=85"
                alt="Mahasiswa belajar bersama di kampus"
                fetchpriority="high"
              >
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-5">
      <div class="container py-lg-4">
        <div class="text-center mx-auto mb-5" style="max-width: 46rem;">
          <span class="small fw-bold text-orange text-uppercase">Komitmen kami</span>
          <h2 class="display-6 fw-bold text-navy mt-2">Informasi yang membantu Anda memilih</h2>
          <p class="text-secondary mb-0">Kami menyajikan panduan pendidikan dengan fokus pada kebutuhan mahasiswa yang juga memiliki pekerjaan dan tanggung jawab lain.</p>
        </div>
        <div class="row g-4">
          <div class="col-md-4">
            <article class="value-card p-4">
              <span class="accent-icon mb-3"><i class="bi bi-compass"></i></span>
              <h3 class="h5 fw-bold text-navy">Pilihan lebih jelas</h3>
              <p class="text-secondary mb-0">Kenali profil kampus mitra, pilihan program studi, jadwal kuliah, dan informasi biaya sebelum menentukan pilihan.</p>
            </article>
          </div>
          <div class="col-md-4">
            <article class="value-card p-4">
              <span class="accent-icon mb-3"><i class="bi bi-calendar2-check"></i></span>
              <h3 class="h5 fw-bold text-navy">Ramah untuk pekerja</h3>
              <p class="text-secondary mb-0">Temukan informasi pilihan jadwal malam, akhir pekan, dan pembelajaran blended sesuai informasi yang tersedia dari kampus mitra.</p>
            </article>
          </div>
          <div class="col-md-4">
            <article class="value-card p-4">
              <span class="accent-icon mb-3"><i class="bi bi-chat-dots"></i></span>
              <h3 class="h5 fw-bold text-navy">Ada bantuan konsultasi</h3>
              <p class="text-secondary mb-0">Hubungi konselor untuk bertanya tentang pilihan kampus dan langkah pendaftaran melalui WhatsApp.</p>
            </article>
          </div>
        </div>
      </div>
    </section>

    <section class="bg-navy py-5 text-white">
      <div class="container py-lg-3">
        <div class="row align-items-center g-4">
          <div class="col-lg-8">
            <span class="small fw-bold text-warning text-uppercase">Mulai langkah Anda</span>
            <h2 class="h1 fw-bold text-white mt-2 mb-2">Cari pilihan kuliah yang sesuai</h2>
            <p class="mb-0 text-white-50">Jelajahi informasi kampus dan jurusan, lalu konsultasikan pilihan Anda dengan tim admisi.</p>
          </div>
          <div class="col-lg-4 text-lg-end">
            <a class="btn btn-warning btn-lg fw-bold" href="./jurusan">
              Lihat Jurusan <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="py-4 border-top bg-light">
    <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
      <span class="fw-bold text-navy">MITRA <span class="text-orange">KAMPUS</span></span>
      <a class="small fw-semibold text-navy text-decoration-none" href="./#beranda">Kembali ke Beranda</a>
    </div>
  </footer>
<?php require __DIR__ . '/includes/site-footer.php'; ?>
