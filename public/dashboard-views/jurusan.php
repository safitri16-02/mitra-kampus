<?php $shouldOpenMajorModal = $formRecordId !== '' || $errorMessage !== null; ?>
<section class="dashboard-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h2 class="h5 fw-bold mb-1">Data jurusan tersimpan</h2>
      <p class="small text-secondary mb-0"><?= count($records['jurusan']) ?> jurusan</p>
    </div>
    <?php if ($formRecordId !== ''): ?>
      <a class="btn btn-outline-secondary" href="dashboard?menu=jurusan">Kembali ke daftar</a>
    <?php else: ?>
      <button class="btn btn-navy fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#majorFormModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah jurusan
      </button>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" id="majorTable" data-datatable="jurusan">
      <thead>
        <tr><th scope="col">Nama jurusan</th><th scope="col">Kampus mitra</th><th scope="col">Rincian biaya</th><th scope="col">Deskripsi</th><th scope="col" class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
        <?php foreach ($records['jurusan'] as $record): ?>
          <tr>
            <td><?= dashboard_h($record['nama']) ?></td>
            <td><?= dashboard_h($record['kampus_nama'] ?? 'Belum ditautkan') ?></td>
            <td>
              <ul class="list-unstyled small mb-0">
                <li>Pendaftaran: <?= dashboard_h($record['biaya_pendaftaran'] !== '' ? $record['biaya_pendaftaran'] : 'Belum diatur') ?></li>
                <li>Biaya awal: <?= dashboard_h($record['biaya_awal'] !== '' ? $record['biaya_awal'] : 'Belum diatur') ?></li>
                <li>Per bulan: <?= dashboard_h($record['biaya'] !== '' ? $record['biaya'] : 'Belum diatur') ?></li>
                <li>Per semester: <?= dashboard_h($record['biaya_per_semester'] !== '' ? $record['biaya_per_semester'] : 'Belum diatur') ?></li>
              </ul>
            </td>
            <td class="description-cell"><?= dashboard_h($record['deskripsi']) ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-outline-primary btn-sm" href="dashboard?menu=jurusan&amp;edit=<?= dashboard_h($record['id']) ?>" aria-label="Ubah <?= dashboard_h($record['nama']) ?>">
                <i class="bi bi-pencil" aria-hidden="true"></i>
              </a>
              <form class="d-inline" method="post" action="dashboard?menu=jurusan" onsubmit="return confirm('Hapus jurusan ini?')">
                <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
                <input type="hidden" name="menu" value="jurusan">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="record_id" value="<?= dashboard_h($record['id']) ?>">
                <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Hapus <?= dashboard_h($record['nama']) ?>">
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

<div class="modal fade" id="majorFormModal" tabindex="-1" aria-labelledby="majorFormModalTitle" aria-hidden="true" data-modal-open="<?= $shouldOpenMajorModal ? 'true' : 'false' ?>">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="majorFormModalTitle"><?= $formRecordId === '' ? 'Tambah jurusan' : 'Ubah jurusan' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" action="dashboard?menu=jurusan">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
          <input type="hidden" name="menu" value="jurusan">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="record_id" value="<?= dashboard_h($formRecordId) ?>">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold" for="major-campus">Kampus mitra</label>
              <select class="form-select" id="major-campus" name="campus_id" required>
                <option value="">Pilih kampus mitra</option>
                <?php foreach ($records['kampus'] as $campus): ?>
                  <option value="<?= dashboard_h($campus['id']) ?>" data-jalur="<?= dashboard_h($campus['jalur']) ?>" <?= (string) ($formValues['campus_id'] ?? '') === (string) $campus['id'] ? 'selected' : '' ?>>
                    <?= dashboard_h($campus['nama']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if ($records['kampus'] === []): ?>
                <div class="form-text text-danger">Tambahkan kampus terlebih dahulu sebelum membuat jurusan.</div>
              <?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold" for="major-name">Nama jurusan</label>
              <input class="form-control" id="major-name" name="nama" type="text" maxlength="120" required value="<?= dashboard_h($formValues['nama'] ?? '') ?>">
            </div>
            <div class="col-12">
              <div id="major-fee-fields" class="row g-3">
                <div class="col-12 col-sm-6">
                  <label class="form-label fw-semibold" for="major-registration-fee">Biaya pendaftaran</label>
                  <input class="form-control" id="major-registration-fee" name="biaya_pendaftaran" type="text" maxlength="80" value="<?= dashboard_h($formValues['biaya_pendaftaran'] ?? '') ?>">
                </div>
                <div class="col-12 col-sm-6">
                  <label class="form-label fw-semibold" for="major-initial-fee">Biaya awal</label>
                  <input class="form-control" id="major-initial-fee" name="biaya_awal" type="text" maxlength="80" value="<?= dashboard_h($formValues['biaya_awal'] ?? '') ?>">
                </div>
                <div class="col-12 col-sm-6">
                  <label class="form-label fw-semibold" for="major-monthly-fee">Biaya per bulan</label>
                  <input class="form-control" id="major-monthly-fee" name="biaya" type="text" maxlength="80" value="<?= dashboard_h($formValues['biaya'] ?? '') ?>">
                </div>
                <div class="col-12 col-sm-6">
                  <label class="form-label fw-semibold" for="major-semester-fee">Biaya per semester</label>
                  <input class="form-control" id="major-semester-fee" name="biaya_per_semester" type="text" maxlength="80" value="<?= dashboard_h($formValues['biaya_per_semester'] ?? '') ?>">
                </div>
                <p class="col-12 form-text mb-0">Untuk jalur reguler, biaya pendaftaran dan biaya awal wajib diisi. Biaya jalur beasiswa boleh dikosongkan.</p>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold" for="major-description">Deskripsi</label>
              <textarea class="form-control" id="major-description" name="deskripsi" rows="3" maxlength="800"><?= dashboard_h($formValues['deskripsi'] ?? '') ?></textarea>
            </div>
          </div>

          <script>
            (function () {
              const campusSelect = document.getElementById('major-campus');
              const feeFields = document.getElementById('major-fee-fields');
              if (!campusSelect || !feeFields) return;

              const feeInputs = Array.from(feeFields.querySelectorAll('input'));
              const requiredFeeInputs = ['major-registration-fee', 'major-initial-fee'];
              const updateMajorFees = function () {
                const selectedCampus = campusSelect.options[campusSelect.selectedIndex];
                const isRegular = selectedCampus && selectedCampus.dataset.jalur === 'reguler';
                feeInputs.forEach(function (input) {
                  input.disabled = false;
                  input.required = isRegular && requiredFeeInputs.includes(input.id);
                });
              };

              campusSelect.addEventListener('change', updateMajorFees);
              updateMajorFees();
            }());
          </script>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-navy fw-semibold" type="submit">
            <?= $formRecordId === '' ? 'Tambah jurusan' : 'Simpan perubahan' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
