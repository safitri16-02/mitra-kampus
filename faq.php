<?php
$pageTitle = 'FAQ | MITRA KAMPUS';
$pageDescription = '';
$pageCss = 'assets/css/faq.css';
$activePage = 'faq';
require_once __DIR__ . '/includes/site-header.php';
?>
<section class="py-5 bg-light border-bottom">
    <div class="container py-4 text-center">
      <span class="badge rounded-pill bg-navy text-white px-3 py-2 mb-3">FAQ</span>
      <h1 class="display-5 text-navy mb-3">Pertanyaan yang sering diajukan</h1>
      <p class="lead text-secondary mx-auto mb-0" style="max-width:760px;">Berikut jawaban cepat untuk membantu Anda memahami pilihan kuliah karyawan dan proses pendaftarannya.</p>
    </div>
  </section>

  <main class="container py-5">
    <div class="accordion" id="faqAccordion">
      <div class="accordion-item">
        <h2 class="accordion-header" id="faqOne">
          <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
            Apakah kuliah karyawan cocok untuk pekerja penuh waktu?
          </button>
        </h2>
        <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
          <div class="accordion-body text-secondary">Ya, program ini dirancang khusus untuk pekerja yang tetap aktif di pekerjaan utama namun ingin menambah kemampuan akademik dan pengalaman karier.</div>
        </div>
      </div>

      <div class="accordion-item">
        <h2 class="accordion-header" id="faqTwo">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
            Apakah jadwal kuliah fleksibel?
          </button>
        </h2>
        <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
          <div class="accordion-body text-secondary">Banyak kampus mitra menyediakan kelas malam, akhir pekan, atau blended learning agar Anda tetap bisa belajar tanpa mengganggu pekerjaan.</div>
        </div>
      </div>

      <div class="accordion-item">
        <h2 class="accordion-header" id="faqThree">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
            Apakah ada pilihan jurusan yang sesuai dengan karier saya?
          </button>
        </h2>
        <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
          <div class="accordion-body text-secondary">Ya. Pilihan jurusan biasanya mencakup manajemen, akuntansi, administrasi, syariah, dan bidang bisnis yang relevan dengan kebutuhan karier Anda.</div>
        </div>
      </div>

      <div class="accordion-item">
        <h2 class="accordion-header" id="faqFour">
          <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour">
            Apakah pembiayaan bisa diatur?
          </button>
        </h2>
        <div id="collapseFour" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
          <div class="accordion-body text-secondary">Sebagian besar kampus mitra menawarkan skema cicilan yang lebih ringan dan fleksibel agar proses perkuliahan lebih mudah dijalankan.</div>
        </div>
      </div>
    </div>
  </main>
<?php require __DIR__ . '/includes/site-footer.php'; ?>
