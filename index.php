<?php
require_once __DIR__ . '/includes/site-data.php';

$siteDataError = null;
try {
    require_once __DIR__ . '/koneksi.php';
    $siteData = site_data_read($koneksi);
} catch (PDOException | RuntimeException $exception) {
    error_log('Home page data read failed: ' . $exception->getMessage());
    http_response_code(503);
    $siteData = ['kampus' => [], 'jurusan' => []];
    $siteDataError = 'Data kampus belum dapat dimuat. Silakan coba beberapa saat lagi.';
}

$pageTitle = 'Beranda | MITRA KAMPUS';
$pageDescription = 'Pusat Informasi Kuliah Karyawan bersama STEBI AL Jabar dan STIA Menara Siswa. Jadwal fleksibel, SPP cicilan bulanan, pendaftaran resmi.';
$pageCss = 'assets/css/index.css';
$activePage = 'home';
require_once __DIR__ . '/includes/site-header.php';
?>
<!-- ======================================================== -->
  <!-- BAGIAN 1: NAVBAR (HEADER & NAVIGASI BRAND "MITRA KAMPUS")-->
  <!-- ======================================================== -->
<!-- ======================================================== -->
  <!-- BAGIAN 2: HERO SECTION & PENCARIAN KAMPUS                 -->
  <!-- ======================================================== -->
  <section id="beranda" class="hero-section">
    <div class="hero-showcase">
      <img
        class="hero-showcase-photo"
        src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1600&q=85"
        alt="Mahasiswa belajar bersama di kampus"
        fetchpriority="high"
      >
      <div class="hero-brandmark" aria-label="Mitra Kampus">
        <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
        <span>Mitra Kampus</span>
      </div>
      <div class="container">
        <div class="hero-showcase-content">
          <span style="font-size: 50px" class="hero-showcase-eyebrow">Pusat Informasi</span>
          <h1 style="font-size: 120px" class="hero-title mb-3">Mitra<span> Kampus</span></h1>
          <p style="font-size: 25px; ;" class="hero-showcase-description mb-4">
            Jelajahi <strong><a style="color: rgb(250, 204, 21);" href="./kampus">kampus mitra</a></strong>, pilih jurusan, dan temukan jadwal kuliah yang tetap cocok dengan kesibukan Anda.
          </p>
         
        </div>
      </div>
    </div>

    <div class="hero-welcome">
      <div class="container">
        <div class="hero-welcome-grid">
          <h2 class="hero-welcome-title">Selamat Datang di<br><span>Mitra Kampus</span></h2>
          <p class="hero-welcome-copy">
            Kenali kampus mitra, pilihan jurusan, lokasi, dan jadwal kuliah sebelum mendaftar. Bandingkan informasi yang tersedia untuk menemukan pilihan yang sesuai.
          </p>
        </div>
      </div>
    </div>

    <div class="container hero-search-wrap">
      <div class="campus-search-banner">
        <div class="campus-search-content text-center">
          <h2 class="campus-search-title fw-bold">Sudah punya gambaran?<br><span>Cari kampus atau programnya.</span></h2>
          <form id="heroQuickSearchForm" class="campus-search-form" method="get" action="./kampus">
            <label for="heroCampusSearchInput" class="visually-hidden">Cari kampus, kota, atau program studi</label>
            <i class="bi bi-building campus-search-icon" aria-hidden="true"></i>
            <input id="heroCampusSearchInput" class="form-control" name="q" type="search" placeholder="Contoh: Bandung, Administrasi Publik" autocomplete="off">
            <button type="submit" class="campus-search-button">Cari kampus</button>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- ======================================================== -->
  <!-- BAGIAN 3: PROFIL KAMPUS MITRA -->
  <!-- ======================================================== -->
  <section id="kampus-mitra" class="py-5 border-bottom">
    <div class="container py-lg-3">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
        <div>
          <span class="badge bg-primary bg-opacity-10 text-navy fw-bold text-uppercase px-3 py-1 mb-2">
            PUSAT INFORMASI · KAMPUS MITRA RESMI
          </span>
          <h2 class="display-6 fw-bold mb-1">Profil Kampus Mitra Kuliah Karyawan</h2>
          <p class="text-secondary mb-0" style="max-width: 650px;">
            Pilih kampus untuk melihat program studi dan informasi kampus.
          </p>
        </div>
      </div>

      <p class="small text-secondary mb-3" id="homeDatabaseSummary" aria-live="polite">
        <?= count($siteData['kampus']) ?> kampus mitra · <?= count($siteData['jurusan']) ?> pilihan jurusan
      </p>
      <?php if ($siteDataError !== null): ?>
        <div class="alert alert-warning" role="alert"><?= site_h($siteDataError) ?></div>
      <?php endif; ?>

      <div id="campusSlideshowView" class="position-relative">
        <div id="carouselKampusMitra" class="carousel slide" data-bs-interval="false">
          <div class="carousel-inner">
            <?php foreach ($siteData['kampus'] as $index => $campus): ?>
            <div class="carousel-item<?= $index === 0 ? ' active' : '' ?>">
            <div class="card card-custom home-campus-card p-3 p-md-4 p-lg-5 shadow-sm">
              <div class="row g-4 align-items-center">
                  <div class="col-lg-6">
                  <div class="home-campus-details">
                    <span class="badge bg-secondary text-white fw-semibold mb-2"><?= site_h($campus['lokasi']) ?></span>
                    <h3 class="display-7 fw-extrabold text-navy mb-2"><?= site_h($campus['nama']) ?></h3>
                    <p class="text-secondary mb-3"><?= site_h($campus['deskripsi'] ?: 'Informasi kampus belum tersedia.') ?></p>
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                      <a href="./kampus?q=<?= rawurlencode((string) $campus['nama']) ?>" class="btn btn-navy">
                        <i class="bi bi-eye me-1"></i> Lihat Detail
                      </a>
                    </div>
                  </div>
                  </div>

                  <div class="col-lg-6">
                  <div class="home-campus-majors">
                    <h5 class="fw-bold text-dark mb-3">Jurusan tersedia</h5>
                      <?php if ($campus['jurusan'] === []): ?>
                        <p class="text-secondary mb-0">Belum ada jurusan yang terdaftar.</p>
                      <?php else: ?>
                        <ul class="small ps-3 mb-0">
                          <?php foreach ($campus['jurusan'] as $major): ?>
                            <li><?= site_h($major['nama']) ?></li>
                          <?php endforeach; ?>
                        </ul>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php if ($siteData['kampus'] === []): ?>
              <div class="carousel-item active">
                <div class="card card-custom p-4 p-lg-5">
                  <p class="text-secondary mb-0">Belum ada kampus yang terdaftar.</p>
                </div>
              </div>
            <?php endif; ?>
          </div>

          <!-- Carousel Controls -->
          <button class="carousel-control-prev" type="button" data-bs-target="#carouselKampusMitra" data-bs-slide="prev" aria-label="Kampus sebelumnya">
            <i class="bi bi-chevron-left fs-5"></i>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#carouselKampusMitra" data-bs-slide="next" aria-label="Kampus berikutnya">
            <i class="bi bi-chevron-right fs-5"></i>
          </button>
        </div>
      </div>

    </div>
  </section>

  <!-- ======================================================== -->
  <!-- BAGIAN 6: KISAH SUKSES ALUMNI KARYAWAN (SLIDESHOW)       -->
  <!-- ======================================================== -->
  <section id="alumni" class="py-5 bg-light border-bottom">
    <div class="container py-lg-3">
      <div class="text-center max-w-2xl mx-auto mb-5">
        <span class="badge bg-primary bg-opacity-10 text-navy fw-bold text-uppercase px-3 py-1 mb-2">
          BUKTI NYATA · ALUMNI KARYAWAN
        </span>
        <h2 class="display-6 fw-bold mb-2">Kisah Sukses Lulus Sambil Bekerja</h2>
        <p class="text-secondary mb-0">
          Ribuan alumni membuktikan bahwa kuliah sambil berkarir dapat ditempuh dengan sukses hingga wisuda tanpa mengorbankan tanggung jawab pekerjaan.
        </p>
      </div>

      <div id="carouselAlumni" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-inner">

          <!-- Alumni 1 -->
          <div class="carousel-item active">
            <div class="card card-custom p-4 p-lg-5 shadow-sm mx-auto" style="max-width: 850px;">
              <div class="row align-items-center g-4">
                <div class="col-md-4 text-center">
                  <div class="rounded-circle bg-navy text-white d-inline-flex align-items-center justify-content-center mb-2" style="width: 80px; height: 80px; font-size: 2rem; font-weight: 800;">
                    RD
                  </div>
                  <h5 class="fw-bold text-dark mb-0">Rahmat Dani, S.E.</h5>
                  <small class="text-muted d-block">Alumni STEBI AL Jabar Bandung</small>
                  <span class="badge bg-success mt-1">Branch Manager BSI</span>
                </div>
                <div class="col-md-8">
                  <p class="fs-5 text-secondary fst-italic mb-3">
                    "Awalnya ragu apakah bisa membagi waktu antara shift perbankan dan kuliah. Berkat kelas malam dan rekaman LMS yang rapi di STEBI AL Jabar, saya berhasil lulus tepat waktu dan langsung dipromosikan menjadi Kepala Cabang Pembantu."
                  </p>
                  <div class="d-flex align-items-center gap-1 text-warning small">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    <span class="text-muted ms-2">Lulusan Tahun 2023 · IPK 3.82</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Alumni 2 -->
          <div class="carousel-item">
            <div class="card card-custom p-4 p-lg-5 shadow-sm mx-auto" style="max-width: 850px;">
              <div class="row align-items-center g-4">
                <div class="col-md-4 text-center">
                  <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-2" style="width: 80px; height: 80px; font-size: 2rem; font-weight: 800;">
                    NW
                  </div>
                  <h5 class="fw-bold text-dark mb-0">Nurul Wahyuni, S.A.P.</h5>
                  <small class="text-muted d-block">Alumni STIA Menara Siswa</small>
                  <span class="badge bg-primary mt-1">Staf Ahli Bappeda Jabar</span>
                </div>
                <div class="col-md-8">
                  <p class="fs-5 text-secondary fst-italic mb-3">
                    "Ijazah S1 Administrasi Publik dari STIA Menara Siswa resmi terdaftar di PDDikti, sehingga berkas penyetaraan ijazah dan penyesuaian golongan ASN saya langsung disetujui tanpa kendala apapun."
                  </p>
                  <div class="d-flex align-items-center gap-1 text-warning small">
                    <i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i>
                    <span class="text-muted ms-2">Lulusan Tahun 2022 · Jalur Transfer D3</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>

        <button class="carousel-control-prev" type="button" data-bs-target="#carouselAlumni" data-bs-slide="prev" aria-label="Alumni sebelumnya">
          <i class="bi bi-chevron-left fs-5"></i>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselAlumni" data-bs-slide="next" aria-label="Alumni berikutnya">
          <i class="bi bi-chevron-right fs-5"></i>
        </button>
      </div>
    </div>
  </section>

  <!-- ======================================================== -->
  <!-- BAGIAN 7: TANYA JAWAB (FAQ ACCORDION BOOTSTRAP 5)        -->
  <!-- ======================================================== -->
  <section id="faq" class="py-5 border-bottom">
    <div class="container py-lg-3" style="max-width: 900px;">
      <div class="text-center mb-5">
        <span class="badge bg-primary bg-opacity-10 text-navy fw-bold text-uppercase px-3 py-1 mb-2">
          FAQ · INFORMASI PENTING
        </span>
        <h2 class="display-6 fw-bold mb-2">Pertanyaan Sering Diajukan</h2>
        <p class="text-secondary mb-0">
          Temukan jawaban seputar status akreditasi, fleksibilitas perkuliahan, dan cicilan SPP bulanan.
        </p>
      </div>

      <div class="accordion accordion-flush card card-custom p-3 shadow-sm" id="accordionFaq">

        <!-- FAQ Item 1 -->
        <div class="accordion-item border-bottom py-2">
          <h2 class="accordion-header" id="headingOne">
            <button class="accordion-button collapsed fw-bold fs-6 text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
              Apakah ijazah kuliah karyawan sah dan setara dengan kuliah reguler?
            </button>
          </h2>
          <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne" data-bs-parent="#accordionFaq">
            <div class="accordion-body text-secondary small" style="font-size: 1rem; line-height: 1.7;">
              <strong>Ya, 100% sah dan diakui negara.</strong> STEBI AL Jabar dan STIA Menara Siswa merupakan kampus mitra dengan status akreditasi resmi. Status kelulusan dan ijazah terdaftar di PDDikti Kemendikbudristek tanpa tulisan atau pembedaan "kelas karyawan", sehingga sah untuk melamar CPNS, BUMN, TNI/Polri, maupun kenaikan pangkat struktural.
            </div>
          </div>
        </div>

        <!-- FAQ Item 2 -->
        <div class="accordion-item border-bottom py-2">
          <h2 class="accordion-header" id="headingTwo">
            <button class="accordion-button collapsed fw-bold fs-6 text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
              Bagaimana jika sewaktu-waktu ada jadwal lembur kantor atau dinas luar kota?
            </button>
          </h2>
          <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFaq">
            <div class="accordion-body text-secondary small" style="font-size: 1rem; line-height: 1.7;">
              Sistem pembelajaran kuliah karyawan dirancang khusus ramah pekerja. Jika Anda berhalangan hadir saat sesi kelas live karena lembur atau dinas, Anda dapat mengakses <strong>rekaman video kuliah di LMS 24 jam</strong> dan mengerjakan tugas mingguan sebagai pengganti absensi kehadiran.
            </div>
          </div>
        </div>

        <!-- FAQ Item 3 -->
        <div class="accordion-item border-bottom py-2">
          <h2 class="accordion-header" id="headingThree">
            <button class="accordion-button collapsed fw-bold fs-6 text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
              Apakah biaya kuliah sama untuk semua jurusan?
            </button>
          </h2>
          <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFaq">
            <div class="accordion-body text-secondary small" style="font-size: 1rem; line-height: 1.7;">
              Tidak selalu. Biaya pendaftaran, biaya awal, biaya per bulan, dan biaya per semester ditetapkan untuk setiap jurusan. Lihat rinciannya pada menu Kampus Mitra.
            </div>
          </div>
        </div>

        <!-- FAQ Item 4 -->
        <div class="accordion-item border-bottom py-2">
          <h2 class="accordion-header" id="headingFour">
            <button class="accordion-button collapsed fw-bold fs-6 text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
              Apakah menerima mahasiswa pindahan atau konversi nilai dari D3 ke S1?
            </button>
          </h2>
          <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingFour" data-bs-parent="#accordionFaq">
            <div class="accordion-body text-secondary small" style="font-size: 1rem; line-height: 1.7;">
              <strong>Ya, menerima transfer D3 ke S1 serta mahasiswa pindahan antar kampus.</strong> Transkrip nilai lama Anda akan dikonversi oleh bagian akademik kampus mitra, sehingga Anda hanya perlu menyelesaikan sisa SKS yang belum ditempuh untuk mempercepat masa studi menuju kelulusan sarjana (S1).
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ======================================================== -->
  <!-- BAGIAN 8: BANNER KONSELOR & FOOTER LENGKAP               -->
  <!-- ======================================================== -->
  <section class="py-5 bg-navy text-white">
    <div class="container">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <span class="badge bg-warning text-dark fw-bold mb-2">BIMBINGAN ADMISI GRATIS</span>
          <h3 class="display-7 text-white fw-bold mb-2">Butuh Bantuan Memilih Kampus yang Tepat?</h3>
          <p class="text-light text-opacity-75 mb-0" style="font-size: 1.05rem;">
            Konselor Mitra Kampus siap mendampingi konsultasi pemilihan jurusan, pencocokan jadwal shift kerja, dan estimasi rincian cicilan SPP setiap hari kerja.
          </p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <a href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20saya%20ingin%20konsultasi%20pemilihan%20kampus" target="_blank" rel="noreferrer" class="btn btn-amber btn-lg shadow-sm">
            <i class="bi bi-whatsapp me-1"></i> Konsultasi WhatsApp Sekarang
          </a>
        </div>
      </div>
    </div>
  </section>

  <footer class="py-5 bg-navy-dark text-white border-top border-light border-opacity-10">
    <div class="container">
      <div class="row g-4 mb-4">
        <!-- Col 1: Brand -->
        <div class="col-lg-4">
          <div class="d-flex align-items-center gap-2 mb-3">
            <div class="bg-warning text-dark rounded-3 d-flex align-items-center justify-center p-2" style="width: 36px; height: 36px;">
              <i class="bi bi-mortarboard-fill fs-5"></i>
            </div>
            <span class="h5 fw-bold text-white mb-0">MITRA KAMPUS</span>
          </div>
          <p class="text-light text-opacity-75 small leading-relaxed mb-3">
            Portal pusat informasi kuliah karyawan, kelas malam, kelas akhir pekan, dan blended learning bersama jaringan perguruan tinggi mitra resmi terakreditasi BAN-PT di Indonesia.
          </p>
          <div class="d-flex gap-2">
            <a href="#" class="btn btn-outline-light btn-sm rounded-circle p-2" style="width: 36px; height: 36px;" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
            <a href="#" class="btn btn-outline-light btn-sm rounded-circle p-2" style="width: 36px; height: 36px;" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
            <a href="#" class="btn btn-outline-light btn-sm rounded-circle p-2" style="width: 36px; height: 36px;" aria-label="LinkedIn"><i class="bi bi-linkedin"></i></a>
          </div>
        </div>

        <!-- Col 2: Kampus Mitra Resmi -->
        <div class="col-lg-3 col-6">
          <h6 class="text-warning text-uppercase fw-bold small mb-3">2 Kampus Mitra Resmi</h6>
          <ul class="list-unstyled small text-light text-opacity-75 mb-0 space-y-2">
            <li class="mb-2"><a href="./pendaftaran?kampus=STEBI%20AL%20Jabar%20Bandung" class="text-light text-opacity-75 text-decoration-none hover-white">Daftar di STEBI AL Jabar Bandung</a></li>
            <li class="mb-2"><a href="./pendaftaran?kampus=STIA%20Menara%20Siswa" class="text-light text-opacity-75 text-decoration-none hover-white">Daftar di STIA Menara Siswa</a></li>
          </ul>
        </div>

        <!-- Col 3: Layanan Kuliah -->
        <div class="col-lg-2 col-6">
          <h6 class="text-warning text-uppercase fw-bold small mb-3">Layanan Kuliah</h6>
          <ul class="list-unstyled small text-light text-opacity-75 mb-0">
            <li class="mb-2"><a href="#katalog-jurusan" class="text-light text-opacity-75 text-decoration-none">Program S1 Sarjana</a></li>
            <li class="mb-2"><a href="#jadwal-kuliah" class="text-light text-opacity-75 text-decoration-none">Kelas Malam Online</a></li>
            <li class="mb-2"><a href="#jadwal-kuliah" class="text-light text-opacity-75 text-decoration-none">Kelas Akhir Pekan</a></li>
            <li class="mb-2"><a href="#jadwal-kuliah" class="text-light text-opacity-75 text-decoration-none">Blended LMS 24 Jam</a></li>
            <li class="mb-2"><a href="#faq" class="text-light text-opacity-75 text-decoration-none">Konversi Nilai D3</a></li>
          </ul>
        </div>

        <!-- Col 4: Kontak & Bantuan -->
        <div class="col-lg-3">
          <h6 class="text-warning text-uppercase fw-bold small mb-3">Pusat Bantuan Admisi</h6>
          <p class="small text-light text-opacity-75 mb-2">
            <i class="bi bi-clock me-1 text-warning"></i> Layanan Konsultasi: Senin - Sabtu 08.00 - 20.00 WIB
          </p>
          <p class="small text-light text-opacity-75 mb-2">
            <i class="bi bi-whatsapp me-1 text-success"></i> WhatsApp: +62 812-9876-1234
          </p>
          <p class="small text-light text-opacity-75 mb-0">
            <i class="bi bi-envelope me-1 text-info"></i> Email: admisi@mitrakampus.ac.id
          </p>
        </div>
      </div>

      <div class="pt-4 border-top border-light border-opacity-10 text-center text-light text-opacity-50 small">
        <p class="mb-0">&copy; 2026 MITRA KAMPUS · Pusat Informasi Kuliah Karyawan Indonesia. Seluruh hak cipta dilindungi undang-undang.</p>
      </div>
    </div>
  </footer>

  <!-- ======================================================== -->
  <!-- BAGIAN 9: TOMBOL FLOATING WHATSAPP                       -->
  <!-- ======================================================== -->
  <a href="https://wa.me/6281298761234?text=Halo%20Admin%20Mitra%20Kampus,%20mohon%20info%20pilihan%20kampus%20dan%20cicilan%20SPP" target="_blank" rel="noreferrer" class="floating-wa-btn" aria-label="Konsultasi WhatsApp">
    <i class="bi bi-whatsapp fs-5"></i>
    <span>Tanya Konselor</span>
  </a>

  <!-- ======================================================== -->
  <!-- BAGIAN 11: JAVASCRIPT LOGIC (STANDALONE VANILLA JS)      -->
  <!-- ======================================================== -->
  <!-- Bootstrap 5.3.3 JS Bundle (Termasuk Popper) via CDN -->
<?php require __DIR__ . '/includes/site-footer.php'; ?>
