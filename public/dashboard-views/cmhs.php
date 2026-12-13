<?php
$detailMissingFields = $cmhsDetail === null
    ? []
    : dashboard_candidate_missing_fields($cmhsDetail, $records['jurusan']);
$cmhsListUrl = 'dashboard?menu=cmhs' . $cmhsCampusQuery;
?>
<?php if ($cmhsDetail !== null): ?>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
      <p class="small text-secondary mb-1">Pemeriksaan data pendaftar</p>
      <h2 class="h4 fw-bold mb-0"><?= dashboard_h($cmhsDetail['nama_lengkap'] ?? $cmhsDetail['nama_akun']) ?></h2>
    </div>
    <a class="btn btn-outline-secondary" href="<?= dashboard_h($cmhsListUrl) ?>">
      <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar
    </a>
  </div>

  <?php if (is_string($cmhsTemporaryPassword)): ?>
    <div class="alert alert-warning mb-3" role="alert">
      <strong>Password sementara, salin sekarang</strong>
      <p class="mb-1 mt-2">Email: <?= dashboard_h($cmhsDetail['email'] ?? '') ?></p>
      <code class="d-block fs-5"><?= dashboard_h($cmhsTemporaryPassword) ?></code>
      <small class="d-block mt-2">Password ini hanya ditampilkan satu kali. Minta CMHS menggantinya saat masuk.</small>
    </div>
  <?php endif; ?>

  <?php if (empty($cmhsDetail['pendaftaran_id'])): ?>
    <section class="dashboard-card p-4 mb-3">
      <span class="badge text-bg-secondary">Belum melengkapi pendaftaran</span>
      <p class="text-secondary mt-3">Akun sudah dibuat, tetapi formulir admisi belum dikirim. Bagian yang belum diterima:</p>
      <ul class="mb-3">
        <?php foreach ($detailMissingFields as $missingField): ?>
          <li><?= dashboard_h($missingField) ?></li>
        <?php endforeach; ?>
      </ul>
      <div class="alert alert-light border mb-0">
        <strong>Dokumen:</strong> nilai dan ijazah belum diunggah. Bukti pembayaran baru dapat diperiksa setelah formulir admisi dikirim.
      </div>
    </section>
  <?php else: ?>
    <section class="dashboard-card p-4 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="h5 fw-bold mb-0">Kelengkapan formulir</h3>
        <?php if ($detailMissingFields === []): ?>
          <span class="badge text-bg-success">Data wajib lengkap</span>
        <?php else: ?>
          <span class="badge text-bg-warning">Data belum lengkap</span>
        <?php endif; ?>
      </div>
      <?php if ($detailMissingFields === []): ?>
        <p class="text-secondary mb-0">Semua isian wajib pada formulir admisi sudah tersedia.</p>
      <?php else: ?>
        <p class="text-secondary">Bagian berikut belum diisi atau belum tersedia:</p>
        <ul class="mb-0">
          <?php foreach ($detailMissingFields as $missingField): ?>
            <li><?= dashboard_h($missingField) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="dashboard-card p-4 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h3 class="h5 fw-bold mb-0">Data akun dan kontak</h3>
        <span class="badge text-bg-success">Data pendaftaran tersedia</span>
      </div>
      <dl class="row mb-0">
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Nama lengkap</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['nama_lengkap'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Email akun</dt>
        <dd class="col-sm-8 col-lg-9">
          <?= dashboard_h($cmhsDetail['email'] ?? '') ?>
          <?php $whatsappUrl = dashboard_whatsapp_url($cmhsDetail['whatsapp'] ?? null); ?>
          <?php if ($whatsappUrl !== null): ?>
            <a class="d-block small text-success text-decoration-none mt-1" href="<?= dashboard_h($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
              <i class="bi bi-whatsapp me-1" aria-hidden="true"></i><?= dashboard_h($cmhsDetail['whatsapp']) ?>, hubungi via WhatsApp
            </a>
          <?php endif; ?>
        </dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">No. HP aktif</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['no_hp_aktif'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">WhatsApp</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['whatsapp'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Jenis kelamin</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['jenis_kelamin'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Kewarganegaraan</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['kewarganegaraan'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Kebutuhan khusus</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['kebutuhan_khusus'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Kota domisili</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['kota'] ?: 'Belum diisi') ?></dd>
      </dl>
    </section>

    <section class="dashboard-card p-4 mb-3">
      <h3 class="h5 fw-bold mb-3">Data sekolah asal</h3>
      <dl class="row mb-0">
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Sekolah</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['sekolah_asal'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Kota/Kabupaten</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['kota_sekolah'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Jurusan sekolah</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['jurusan_sekolah'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Sumber nilai</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['sumber_nilai'] ?? '') ?></dd>
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Nilai rata-rata</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h(($cmhsDetail['nilai_rata_rata'] ?? '') !== '' ? $cmhsDetail['nilai_rata_rata'] : 'Belum diisi') ?></dd>
      </dl>
    </section>

    <section class="dashboard-card p-4 mb-3">
      <h3 class="h5 fw-bold mb-3">Pilihan kampus dan jurusan</h3>
      <dl class="row mb-0">
        <dt class="col-sm-4 col-lg-3 text-secondary fw-normal">Kampus</dt>
        <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail['kampus_nama'] ?? '') ?></dd>
        <?php
        $majorFields = [
            'jurusan_pilihan_1_nama' => 'Pilihan 1',
            'jurusan_pilihan_2_nama' => 'Pilihan 2',
            'jurusan_pilihan_3_nama' => 'Pilihan 3',
            'jurusan_pilihan_4_nama' => 'Pilihan 4',
        ];
        ?>
        <?php foreach ($majorFields as $field => $label): ?>
          <?php if (!empty($cmhsDetail[$field])): ?>
            <dt class="col-sm-4 col-lg-3 text-secondary fw-normal"><?= dashboard_h($label) ?></dt>
            <dd class="col-sm-8 col-lg-9"><?= dashboard_h($cmhsDetail[$field]) ?></dd>
          <?php endif; ?>
        <?php endforeach; ?>
      </dl>
    </section>

    <section class="dashboard-card p-4">
      <h3 class="h5 fw-bold mb-3">Dokumen pendaftaran</h3>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($cmhsDetail['ada_file_nilai'])): ?>
          <a class="btn btn-outline-primary" href="dashboard/cmhs/dokumen?id=<?= (int) $cmhsDetail['cmhs_id'] ?>&amp;file=file_nilai" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Lihat dokumen nilai
          </a>
        <?php else: ?>
          <span class="text-secondary">Dokumen nilai belum diunggah.</span>
        <?php endif; ?>
        <?php if (!empty($cmhsDetail['ada_file_ijazah'])): ?>
          <a class="btn btn-outline-primary" href="dashboard/cmhs/dokumen?id=<?= (int) $cmhsDetail['cmhs_id'] ?>&amp;file=file_ijazah" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Lihat ijazah
          </a>
        <?php else: ?>
          <span class="text-secondary">Ijazah belum diunggah.</span>
        <?php endif; ?>
      </div>
    </section>

    <section class="dashboard-card p-4 mt-3">
      <h3 class="h5 fw-bold mb-3">Bukti pembayaran</h3>
      <?php if ($paymentRecords === []): ?>
        <p class="text-secondary mb-0">Belum ada bukti pembayaran yang dikirim.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0" data-datatable="payments">
            <thead>
              <tr>
                <th scope="col">Tanggal</th>
                <th scope="col">Nominal</th>
                <th scope="col">Bukti</th>
                <th scope="col">Pemeriksaan admin</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($paymentRecords as $payment): ?>
                <?php
                $paymentStatus = (string) ($payment['status'] ?? 'Menunggu verifikasi');
                $paymentDate = strtotime((string) $payment['tanggal_pembayaran']);
                ?>
                <tr>
                  <td><?= $paymentDate === false ? 'Tanggal tidak tersedia' : dashboard_h(date('d/m/Y', $paymentDate)) ?></td>
                  <td class="text-nowrap">Rp <?= dashboard_h(number_format((float) $payment['nominal'], 2, ',', '.')) ?></td>
                  <td>
                    <?php if (!empty($payment['ada_file_bukti'])): ?>
                      <a class="btn btn-sm btn-outline-primary" href="dashboard/cmhs/dokumen?id=<?= (int) $payment['id'] ?>&amp;file=file_bukti" target="_blank" rel="noopener">
                        <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>Lihat bukti
                      </a>
                    <?php else: ?>
                      <span class="text-secondary">Tidak tersedia</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <form method="post" action="dashboard?menu=cmhs<?= dashboard_h($cmhsCampusQuery) ?>&amp;lihat=<?= (int) $cmhsDetail['cmhs_id'] ?>">
                      <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
                      <input type="hidden" name="menu" value="cmhs">
                      <input type="hidden" name="action" value="review-payment">
                      <input type="hidden" name="candidate_id" value="<?= (int) $cmhsDetail['cmhs_id'] ?>">
                      <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                      <label class="visually-hidden" for="payment-status-<?= (int) $payment['id'] ?>">Status pembayaran</label>
                      <select class="form-select form-select-sm mb-2" id="payment-status-<?= (int) $payment['id'] ?>" name="status" required>
                        <?php foreach (['Menunggu verifikasi', 'Terverifikasi', 'Perlu perbaikan'] as $option): ?>
                          <option value="<?= dashboard_h($option) ?>" <?= $paymentStatus === $option ? 'selected' : '' ?>><?= dashboard_h($option) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <label class="visually-hidden" for="payment-note-<?= (int) $payment['id'] ?>">Catatan admin</label>
                      <textarea class="form-control form-control-sm mb-2" id="payment-note-<?= (int) $payment['id'] ?>" name="catatan_admin" maxlength="1000" rows="2" placeholder="Catatan untuk calon mahasiswa"><?= dashboard_h($payment['catatan_admin'] ?? '') ?></textarea>
                      <button class="btn btn-sm btn-navy" type="submit">Simpan pemeriksaan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
<?php else: ?>
  <?php
  $completedCount = count(array_filter(
      $records['cmhs'],
      static fn (array $candidate): bool => !empty($candidate['pendaftaran_id'])
  ));
  $knownCampusIds = [];
  foreach ($records['kampus'] as $campus) {
      $knownCampusIds[(string) $campus['id']] = true;
  }
  $candidateCountsByCampus = [];
  $unassignedCandidateCount = 0;
  foreach ($records['cmhs'] as $candidate) {
      $candidateCampusId = $candidate['kampus_id'] ?? null;
      if ($candidateCampusId === null
          || $candidateCampusId === ''
          || !isset($knownCampusIds[(string) $candidateCampusId])
      ) {
          $unassignedCandidateCount++;
          continue;
      }
      $campusKey = (string) $candidateCampusId;
      $candidateCountsByCampus[$campusKey] = ($candidateCountsByCampus[$campusKey] ?? 0) + 1;
  }
  $filteredCandidates = [];
  if ($cmhsCampusFilter !== null && !$cmhsCampusFilterInvalid) {
      $filteredCandidates = array_values(array_filter(
          $records['cmhs'],
          static function (array $candidate) use ($cmhsCampusFilter, $knownCampusIds): bool {
              $candidateCampusId = $candidate['kampus_id'] ?? null;
              if ($cmhsCampusFilter === 'unassigned') {
                  return $candidateCampusId === null
                      || $candidateCampusId === ''
                      || !isset($knownCampusIds[(string) $candidateCampusId]);
              }
              return (string) $candidateCampusId === $cmhsCampusFilter;
          }
      ));
  }
  ?>
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <section class="dashboard-card p-4 h-100">
        <p class="small text-secondary fw-semibold mb-2">Total akun CMHS</p>
        <p class="display-6 fw-bold text-navy mb-0"><?= count($records['cmhs']) ?></p>
      </section>
    </div>
    <div class="col-md-6">
      <section class="dashboard-card p-4 h-100">
        <p class="small text-secondary fw-semibold mb-2">Pendaftaran masuk</p>
        <p class="display-6 fw-bold text-navy mb-0"><?= $completedCount ?></p>
      </section>
    </div>
  </div>

  <section class="dashboard-card p-3 p-md-4">
    <?php if ($cmhsCampusFilterInvalid): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="h5 fw-bold mb-0">Kampus tidak ditemukan</h2>
        <a class="btn btn-outline-secondary" href="dashboard?menu=cmhs">
          <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar kampus
        </a>
      </div>
    <?php elseif ($cmhsCampusFilter === null): ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar calon mahasiswa</h2>
        <p class="small text-secondary mb-0">Pilih kampus untuk melihat data pendaftarnya.</p>
      </div>
      <?php if ($records['kampus'] === [] && $unassignedCandidateCount === 0): ?>
        <p class="text-secondary mb-0">Belum ada kampus atau akun calon mahasiswa.</p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($records['kampus'] as $campus): ?>
            <?php
            $campusLogo = $campus['logo'] ?? '';
            $hasCampusLogo = is_string($campusLogo)
                && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $campusLogo) === 1;
            $campusCandidateCount = $candidateCountsByCampus[(string) $campus['id']] ?? 0;
            ?>
            <div class="col-sm-6 col-xl-4">
              <a class="dashboard-card d-flex align-items-center gap-3 p-3 h-100 text-decoration-none text-dark" href="dashboard?menu=cmhs&amp;kampus=<?= dashboard_h($campus['id']) ?>">
                <?php if ($hasCampusLogo): ?>
                  <img class="campus-logo-preview flex-shrink-0" src="<?= dashboard_h($campusLogo) ?>" alt="Logo <?= dashboard_h($campus['nama']) ?>">
                <?php else: ?>
                  <span class="campus-logo-preview flex-shrink-0 d-flex align-items-center justify-content-center text-secondary" aria-hidden="true">
                    <i class="bi bi-buildings fs-3"></i>
                  </span>
                <?php endif; ?>
                <span class="min-w-0">
                  <span class="d-block fw-bold"><?= dashboard_h($campus['nama']) ?></span>
                  <span class="d-block small text-secondary"><?= $campusCandidateCount ?> calon mahasiswa</span>
                </span>
                <i class="bi bi-chevron-right ms-auto text-secondary" aria-hidden="true"></i>
              </a>
            </div>
          <?php endforeach; ?>
          <?php if ($unassignedCandidateCount > 0): ?>
            <div class="col-sm-6 col-xl-4">
              <a class="dashboard-card d-flex align-items-center gap-3 p-3 h-100 text-decoration-none text-dark" href="dashboard?menu=cmhs&amp;kampus=unassigned">
                <span class="campus-logo-preview flex-shrink-0 d-flex align-items-center justify-content-center text-secondary" aria-hidden="true">
                  <i class="bi bi-person-question fs-3"></i>
                </span>
                <span>
                  <span class="d-block fw-bold">Belum memilih kampus</span>
                  <span class="d-block small text-secondary"><?= $unassignedCandidateCount ?> calon mahasiswa</span>
                </span>
                <i class="bi bi-chevron-right ms-auto text-secondary" aria-hidden="true"></i>
              </a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <?php
      $campusPageTitle = $cmhsCampusFilter === 'unassigned'
          ? 'Belum memilih kampus'
          : (string) ($cmhsSelectedCampus['nama'] ?? 'Pendaftar kampus');
      ?>
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div class="d-flex align-items-center gap-3">
          <?php if ($cmhsSelectedCampus !== null): ?>
            <?php
            $selectedCampusLogo = $cmhsSelectedCampus['logo'] ?? '';
            $hasSelectedCampusLogo = is_string($selectedCampusLogo)
                && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $selectedCampusLogo) === 1;
            ?>
            <?php if ($hasSelectedCampusLogo): ?>
              <img class="campus-logo-thumbnail" src="<?= dashboard_h($selectedCampusLogo) ?>" alt="Logo <?= dashboard_h($campusPageTitle) ?>">
            <?php endif; ?>
          <?php endif; ?>
          <div>
            <h2 class="h5 fw-bold mb-1"><?= dashboard_h($campusPageTitle) ?></h2>
            <p class="small text-secondary mb-0"><?= count($filteredCandidates) ?> calon mahasiswa</p>
          </div>
        </div>
        <a class="btn btn-outline-secondary" href="dashboard?menu=cmhs">
          <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke daftar kampus
        </a>
      </div>
      <?php if ($filteredCandidates === []): ?>
        <p class="text-secondary mb-0">Belum ada calon mahasiswa pada daftar ini.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" data-datatable="cmhs">
            <thead>
              <tr>
                <th scope="col">Nama</th>
                <th scope="col">Email</th>
                <th scope="col">WhatsApp</th>
                <th scope="col">Sekolah asal</th>
                <th scope="col">Kampus</th>
                <th scope="col">Status data</th>
                <th scope="col">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($filteredCandidates as $candidate): ?>
                <?php
                $createdAt = strtotime((string) ($candidate['akun_dibuat'] ?? ''));
                $whatsappUrl = dashboard_whatsapp_url($candidate['whatsapp'] ?? null);
                $missingFields = dashboard_candidate_missing_fields($candidate, $records['jurusan']);
                ?>
                <tr>
                  <td class="fw-semibold"><?= dashboard_h($candidate['nama_lengkap'] ?: $candidate['nama_akun']) ?></td>
                  <td>
                    <?= dashboard_h($candidate['email']) ?>
                    <form class="mt-2" method="post" action="dashboard?menu=cmhs<?= dashboard_h($cmhsCampusQuery) ?>" onsubmit="return confirm('Buat password sementara baru? Password lama tidak dapat digunakan setelah reset.')">
                      <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
                      <input type="hidden" name="menu" value="cmhs">
                      <input type="hidden" name="action" value="reset-cmhs-password">
                      <input type="hidden" name="candidate_id" value="<?= (int) $candidate['cmhs_id'] ?>">
                      <button class="btn btn-sm btn-outline-secondary py-0" type="submit">Reset kata sandi</button>
                    </form>
                  </td>
                  <td>
                    <?php if ($whatsappUrl !== null): ?>
                      <a class="d-block small text-success text-decoration-none mt-1" href="<?= dashboard_h($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                        <?= dashboard_h($candidate['whatsapp']) ?>
                      </a>
                    <?php else: ?>
                      <span>Belum diisi</span>
                    <?php endif; ?>
                  </td>
                  <td><?= dashboard_h($candidate['sekolah_asal'] ?? 'Belum diisi') ?></td>
                  <td><?= dashboard_h($candidate['kampus_nama'] ?? 'Belum dipilih') ?></td>
                  <td>
                    <?php if ($missingFields === []): ?>
                      <span class="badge text-bg-success">Data wajib lengkap</span>
                    <?php else: ?>
                      <span class="badge text-bg-secondary">Belum lengkap</span>
                      <small class="d-block text-secondary mt-1">
                        <?= dashboard_h(implode(', ', array_slice($missingFields, 0, 2))) ?>
                        <?php if (count($missingFields) > 2): ?>
                          + <?= count($missingFields) - 2 ?> lainnya
                        <?php endif; ?>
                      </small>
                    <?php endif; ?>
                    <small class="d-block text-secondary mt-1"><?= $createdAt === false ? 'Tanggal tidak tersedia' : dashboard_h(date('d/m/Y', $createdAt)) ?></small>
                  </td>
                  <td>
                    <a class="btn btn-sm btn-navy" href="dashboard?menu=cmhs<?= dashboard_h($cmhsCampusQuery) ?>&amp;lihat=<?= (int) $candidate['cmhs_id'] ?>">
                      <i class="bi bi-search me-1" aria-hidden="true"></i>Periksa
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
<?php endif; ?>
