<form class="row g-3 align-items-end bg-light p-3 p-lg-4 rounded-4 border mb-4" method="get" action="./jurusan" role="search">
  <div class="col-12 col-md-6 col-xl-3">
    <label class="form-label fw-bold small text-muted" for="majorNameFilter">JURUSAN</label>
    <input class="form-control" id="majorNameFilter" name="nama" type="search" placeholder="Cari nama jurusan" value="<?= site_h($majorFilters['nama']) ?>">
  </div>
  <div class="col-12 col-md-6 col-xl-3">
    <label class="form-label fw-bold small text-muted" for="majorCampusFilter">KAMPUS</label>
    <select class="form-select" id="majorCampusFilter" name="kampus">
      <option value="all">Semua Kampus</option>
      <?php foreach ($majorCampuses as $campusId => $campusName): ?>
        <option value="<?= site_h($campusId) ?>" <?= $majorFilters['kampus'] === (string) $campusId ? 'selected' : '' ?>><?= site_h($campusName) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12 col-md-6 col-xl-3">
    <label class="form-label fw-bold small text-muted" for="majorLocationFilter">LOKASI</label>
    <select class="form-select" id="majorLocationFilter" name="lokasi">
      <option value="all">Semua Lokasi</option>
      <?php foreach (array_keys($majorLocations) as $location): ?>
        <option value="<?= site_h($location) ?>" <?= $majorFilters['lokasi'] === $location ? 'selected' : '' ?>><?= site_h($location) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12 col-md-6 col-xl-3 d-grid">
    <button type="submit" class="btn btn-navy"><i class="bi bi-search me-1" aria-hidden="true"></i> Cari</button>
  </div>
</form>

<?php if ($siteDataError !== null): ?>
  <div class="alert alert-warning" role="alert"><?= site_h($siteDataError) ?></div>
<?php endif; ?>

<p class="small text-secondary mb-3" aria-live="polite">
  Menampilkan <?= count($filteredMajors) ?> dari <?= count($siteData['jurusan']) ?> jurusan
</p>
<div class="row g-4" aria-live="polite">
  <?php if ($filteredMajors === []): ?>
    <p class="col-12 text-secondary"><?= $siteData['jurusan'] === [] ? 'Belum ada jurusan yang terdaftar.' : 'Tidak ada jurusan yang sesuai dengan pencarian.' ?></p>
  <?php else: ?>
    <?php foreach ($filteredMajors as $major): ?>
      <div class="col-lg-6">
        <article class="card-custom h-100 p-4">
          <h2 class="h4 text-navy"><?= site_h($major['nama']) ?></h2>
          <?php if (!empty($major['kampus_nama'])): ?>
            <p class="small text-secondary fw-semibold"><?= site_h($major['kampus_nama']) ?></p>
          <?php endif; ?>
          <a class="btn btn-outline-primary btn-sm mt-2" href="./jurusan-detail?id=<?= rawurlencode((string) $major['id']) ?>">Lihat detail jurusan</a>
        </article>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
