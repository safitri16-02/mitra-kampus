<form class="campus-filter-panel row g-3 align-items-end bg-light p-3 p-lg-4 rounded-4 border mb-4" method="get" action="./kampus">
  <div class="col-12 col-md-6 col-xl-3">
    <label class="form-label fw-bold small text-muted" for="campusKeyword">KATA KUNCI</label>
    <input class="form-control" id="campusKeyword" name="q" type="search" placeholder="Cari kampus atau program" value="<?= site_h($campusFilters['q']) ?>">
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label fw-bold small text-muted" for="campusProvinceFilter">PROVINSI</label>
    <select class="form-select" id="campusProvinceFilter" name="provinsi">
      <option value="all">Semua Provinsi</option>
      <?php foreach (array_keys($campusProvinces) as $province): ?>
        <option value="<?= site_h($province) ?>" <?= $campusFilters['provinsi'] === $province ? 'selected' : '' ?>><?= site_h($province) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label fw-bold small text-muted" for="campusCityFilter">KOTA/KABUPATEN</label>
    <select class="form-select" id="campusCityFilter" name="kota">
      <option value="all">Semua Kota/Kabupaten</option>
      <?php foreach (array_keys($campusCities) as $city): ?>
        <option value="<?= site_h($city) ?>" <?= $campusFilters['kota'] === $city ? 'selected' : '' ?>><?= site_h($city) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12 col-md-6 col-xl-2">
    <label class="form-label fw-bold small text-muted" for="campusProgramFilter">PROGRAM STUDI</label>
    <select class="form-select" id="campusProgramFilter" name="program">
      <option value="all">Semua Program Studi</option>
      <?php foreach (array_keys($campusPrograms) as $program): ?>
        <option value="<?= site_h($program) ?>" <?= $campusFilters['program'] === $program ? 'selected' : '' ?>><?= site_h($program) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-6 col-md-3 col-xl-1">
    <label class="form-label fw-bold small text-muted" for="campusDegreeFilter">JENJANG</label>
    <select class="form-select" id="campusDegreeFilter" name="jenjang">
      <option value="all" <?= $campusFilters['jenjang'] === 'all' ? 'selected' : '' ?>>Semua</option>
      <option value="S1" <?= $campusFilters['jenjang'] === 'S1' ? 'selected' : '' ?>>S1</option>
    </select>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <label class="form-label fw-bold small text-muted" for="campusSort">URUTKAN</label>
    <select class="form-select" id="campusSort" name="sort">
      <option value="recommended" <?= $campusFilters['sort'] === 'recommended' ? 'selected' : '' ?>>Rekomendasi</option>
      <option value="name" <?= $campusFilters['sort'] === 'name' ? 'selected' : '' ?>>Nama A-Z</option>
      <option value="fee-asc" <?= $campusFilters['sort'] === 'fee-asc' ? 'selected' : '' ?>>Biaya Terendah</option>
      <option value="fee-desc" <?= $campusFilters['sort'] === 'fee-desc' ? 'selected' : '' ?>>Biaya Tertinggi</option>
    </select>
  </div>
  <div class="col-12">
    <button type="submit" class="btn btn-navy px-4"><i class="bi bi-search me-1" aria-hidden="true"></i> Cari Kampus</button>
  </div>
</form>

<?php if ($siteDataError !== null): ?>
  <div class="alert alert-warning" role="alert"><?= site_h($siteDataError) ?></div>
<?php endif; ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <p class="small text-secondary mb-0" aria-live="polite">
    <?php if ($campusTotal === 0): ?>
      Tidak ada kampus yang sesuai dengan filter.
    <?php else: ?>
      Menampilkan <?= (($campusPage - 1) * $campusesPerPage) + 1 ?>–<?= min($campusPage * $campusesPerPage, $campusTotal) ?> dari <?= $campusTotal ?> kampus
    <?php endif; ?>
  </p>
</div>

<?php if ($campusPageRows === []): ?>
  <p class="text-secondary">Belum ada kampus yang sesuai dengan pencarian.</p>
<?php else: ?>
  <div class="row row-cols-1 row-cols-lg-2 g-4">
    <?php foreach ($campusPageRows as $index => $campus): ?>
      <?php $modalId = 'campusDetail' . (int) $campus['id']; ?>
      <div class="col">
        <article class="campus-list-card h-100">
          <div class="campus-list-card-header <?= $index % 2 === 0 ? 'campus-list-card-header-navy' : 'campus-list-card-header-sky' ?>">
            <div class="campus-list-logo">
              <?php if (site_managed_logo($campus['logo'] ?? null)): ?>
                <img class="campus-list-logo-image" src="./<?= site_h($campus['logo']) ?>" alt="">
              <?php else: ?>
                <i class="bi bi-buildings" aria-hidden="true"></i>
              <?php endif; ?>
            </div>
            <div>
              <h2 class="mb-1"><?= site_h($campus['nama']) ?></h2>
              <p class="mb-0"><?= site_h($campus['lokasi']) ?></p>
            </div>
          </div>
          <div class="campus-list-card-body">
            <p class="text-secondary mb-3"><?= site_h($campus['deskripsi'] ?: 'Informasi kampus belum tersedia.') ?></p>
            <p class="small fw-bold text-navy mb-2">Jurusan tersedia</p>
            <?php if ($campus['jurusan'] === []): ?>
              <p class="small text-secondary">Belum ada jurusan yang terdaftar.</p>
            <?php else: ?>
              <ul class="campus-major-list">
                <?php foreach ($campus['jurusan'] as $major): ?>
                  <li><?= site_h($major['nama']) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php
            $registrationFees = [];
            foreach ($campus['jurusan'] as $major) {
                $digits = preg_replace('/\D+/', '', (string) ($major['biaya_pendaftaran'] ?? ''));
                if (is_string($digits) && $digits !== '' && (int) $digits > 0) {
                    $registrationFees[] = (int) $digits;
                }
            }
            ?>
            <div class="campus-list-info bg-light border mb-3">
              <span class="d-block small text-secondary fw-semibold">Biaya Pendaftaran</span>
              <strong class="text-navy"><?= $registrationFees === [] ? 'Belum tersedia' : 'Biaya Pendaftaran: ' . site_fee_text((string) min($registrationFees)) ?></strong>
            </div>
            <button class="btn btn-navy w-100 mb-3" type="button" data-bs-toggle="modal" data-bs-target="#<?= site_h($modalId) ?>">Lihat Selengkapnya</button>
          </div>
        </article>
      </div>
      <div class="modal fade campus-detail-modal" id="<?= site_h($modalId) ?>" tabindex="-1" aria-labelledby="<?= site_h($modalId) ?>Title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
          <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header p-4">
              <div>
                <p class="small text-white-50 mb-1">Detail kampus mitra</p>
                <h2 class="h4 mb-0" id="<?= site_h($modalId) ?>Title"><?= site_h($campus['nama']) ?></h2>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
              <p class="text-secondary mb-3"><i class="bi bi-geo-alt-fill text-orange me-2" aria-hidden="true"></i><?= site_h($campus['lokasi']) ?></p>
              <p class="text-secondary mb-4"><?= site_h($campus['deskripsi'] ?: 'Informasi kampus belum tersedia.') ?></p>
              <h3 class="h5 fw-bold text-navy mb-3">Rincian biaya per jurusan</h3>
              <?php if ($campus['jurusan'] === []): ?>
                <p class="small text-secondary">Belum ada jurusan yang terdaftar untuk kampus ini.</p>
              <?php else: ?>
                <div class="table-responsive mb-3">
                  <table class="table table-sm table-bordered table-hover align-middle mb-0 campus-major-fees-table">
                    <thead>
                      <tr><th>Jurusan</th><th>Jalur penerimaan</th><th>Biaya pendaftaran</th><th>Biaya awal</th><th>Biaya per bulan</th><th>Biaya per semester</th></tr>
                    </thead>
                    <tbody>
                      <?php foreach ($campus['jurusan'] as $major): ?>
                        <tr>
                          <th scope="row" class="fw-bold"><a class="text-navy text-decoration-none" href="./jurusan-detail?id=<?= rawurlencode((string) $major['id']) ?>"><?= site_h($major['nama']) ?></a></th>
                          <td class="text-nowrap"><?= site_h(($campus['jalur'] ?? '') === 'beasiswa' ? 'Beasiswa' : 'Reguler') ?></td>
                          <td class="text-nowrap"><?= site_h(site_fee_text($major['biaya_pendaftaran'] ?? '')) ?></td>
                          <td class="text-nowrap"><?= site_h(site_fee_text($major['biaya_awal'] ?? '')) ?></td>
                          <td class="text-nowrap"><?= site_h(site_fee_text($major['biaya'] ?? '')) ?></td>
                          <td class="text-nowrap"><?= site_h(site_fee_text($major['biaya_per_semester'] ?? '')) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
              <a class="btn btn-navy w-100 mt-2" href="./pendaftaran?kampus=<?= rawurlencode((string) $campus['id']) ?>">Daftar Melalui Kampus Mitra</a>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($campusPageCount > 1): ?>
  <nav class="mt-4" aria-label="Halaman daftar kampus">
    <ul class="pagination campus-pagination justify-content-center mb-0">
      <?php for ($page = 1; $page <= $campusPageCount; $page++): ?>
        <?php $pageQuery = http_build_query(array_merge($campusQueryFilters, ['page' => $page])); ?>
        <li class="page-item<?= $page === $campusPage ? ' active' : '' ?>">
          <a class="page-link" href="./kampus?<?= site_h($pageQuery) ?>"<?= $page === $campusPage ? ' aria-current="page"' : '' ?>><?= $page ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
