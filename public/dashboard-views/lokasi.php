<?php
$shouldOpenLocationModal = $formRecordId !== '' || $errorMessage !== null;
$provinceOptions = [
  'Aceh',
  'Bali',
  'Banten',
  'Bengkulu',
  'DI Yogyakarta',
  'DKI Jakarta',
  'Gorontalo',
  'Jambi',
  'Jawa Barat',
  'Jawa Tengah',
  'Jawa Timur',
  'Kalimantan Barat',
  'Kalimantan Selatan',
  'Kalimantan Tengah',
  'Kalimantan Timur',
  'Kalimantan Utara',
  'Kepulauan Bangka Belitung',
  'Kepulauan Riau',
  'Lampung',
  'Maluku',
  'Maluku Utara',
  'Nusa Tenggara Barat',
  'Nusa Tenggara Timur',
  'Papua',
  'Papua Barat',
  'Papua Barat Daya',
  'Papua Pegunungan',
  'Papua Selatan',
  'Papua Tengah',
  'Riau',
  'Sulawesi Barat',
  'Sulawesi Selatan',
  'Sulawesi Tengah',
  'Sulawesi Tenggara',
  'Sulawesi Utara',
  'Sumatera Barat',
  'Sumatera Selatan',
  'Sumatera Utara',
];
?>
<section class="dashboard-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h2 class="h5 fw-bold mb-1">Data lokasi tersimpan</h2>
      <p class="small text-secondary mb-0"><?= count($records['lokasi']) ?> lokasi</p>
    </div>
    <?php if ($formRecordId !== ''): ?>
      <a class="btn btn-outline-secondary" href="dashboard?menu=lokasi">Kembali ke daftar</a>
    <?php else: ?>
      <button class="btn btn-navy fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#locationFormModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah lokasi
      </button>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" id="locationTable" data-datatable="lokasi">
      <thead>
        <tr><th scope="col">Kota</th><th scope="col">Provinsi</th><th scope="col">Jumlah kampus</th><th scope="col" class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($records['lokasi'] as $record): ?>
          <tr>
            <td><?= dashboard_h($record['nama']) ?></td>
            <td><?= dashboard_h($record['provinsi']) ?></td>
            <td><?= dashboard_h($record['campus_count']) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-outline-primary btn-sm" href="dashboard?menu=lokasi&amp;edit=<?= dashboard_h($record['id']) ?>" aria-label="Ubah lokasi <?= dashboard_h($record['nama']) ?>">
                <i class="bi bi-pencil" aria-hidden="true"></i>
              </a>
              <form class="d-inline" method="post" action="dashboard?menu=lokasi" onsubmit="return confirm('Hapus lokasi ini?')">
                <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
                <input type="hidden" name="menu" value="lokasi">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="record_id" value="<?= dashboard_h($record['id']) ?>">
                <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Hapus lokasi <?= dashboard_h($record['nama']) ?>">
                  <i class="bi bi-trash" aria-hidden="true"></i>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<div class="modal fade" id="locationFormModal" tabindex="-1" aria-labelledby="locationFormModalTitle" aria-hidden="true" data-modal-open="<?= $shouldOpenLocationModal ? 'true' : 'false' ?>">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="locationFormModalTitle"><?= $formRecordId === '' ? 'Tambah lokasi' : 'Ubah lokasi' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" action="dashboard?menu=lokasi">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
          <input type="hidden" name="menu" value="lokasi">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="record_id" value="<?= dashboard_h($formRecordId) ?>">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="location-name">Nama kota</label>
              <input class="form-control" id="location-name" name="nama" type="text" maxlength="100" required value="<?= dashboard_h($formValues['nama'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="location-province">Provinsi</label>
              <select class="form-select" id="location-province" name="provinsi" required>
                <option value="">Pilih provinsi</option>
                <?php foreach ($provinceOptions as $province): ?>
                  <option value="<?= dashboard_h($province) ?>" <?= ($formValues['provinsi'] ?? '') === $province ? 'selected' : '' ?>>
                    <?= dashboard_h($province) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-navy fw-semibold" type="submit">
            <?= $formRecordId === '' ? 'Tambah lokasi' : 'Simpan perubahan' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
