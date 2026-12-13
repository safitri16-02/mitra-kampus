<?php
$formLogoPath = $formValues['logo'] ?? '';
$hasFormLogo = is_string($formLogoPath)
    && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $formLogoPath) === 1;
$formTrack = $formValues['jalur'] ?? '';
$formTrack = is_string($formTrack) && in_array($formTrack, ['reguler', 'beasiswa'], true)
    ? $formTrack
    : '';
$shouldOpenCampusModal = $formRecordId !== '' || $errorMessage !== null;
?>
<section class="dashboard-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
      <h2 class="h5 fw-bold mb-1">Data kampus tersimpan</h2>
      <p class="small text-secondary mb-0"><?= count($records['kampus']) ?> kampus</p>
    </div>
    <?php if ($formRecordId !== ''): ?>
      <a class="btn btn-outline-secondary" href="dashboard?menu=kampus">Kembali ke daftar</a>
    <?php else: ?>
      <button class="btn btn-navy fw-semibold" type="button" data-bs-toggle="modal" data-bs-target="#campusFormModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah kampus
      </button>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0" id="campusTable" data-datatable="kampus">
      <thead>
        <tr>
          <th scope="col">Logo</th>
          <th scope="col">Nama kampus</th>
          <th scope="col">Lokasi</th>
          <th scope="col">Jalur penerimaan</th>
          <th scope="col" class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($records['kampus'] as $record): ?>
          <?php
          $recordLogo = $record['logo'] ?? '';
          $hasRecordLogo = is_string($recordLogo)
              && preg_match('~\Auploads/kampus/campus-[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $recordLogo) === 1;
          ?>
          <tr>
            <td>
              <?php if ($hasRecordLogo): ?>
                <img class="campus-logo-thumbnail" src="<?= dashboard_h($recordLogo) ?>" alt="Logo <?= dashboard_h($record['nama']) ?>">
              <?php else: ?>
                <span class="small text-secondary">Belum ada logo</span>
              <?php endif; ?>
            </td>
            <td><?= dashboard_h($record['nama']) ?></td>
            <td><?= dashboard_h($record['lokasi']) ?></td>
            <td><?= dashboard_h($record['jalur'] === 'beasiswa' ? 'Beasiswa' : 'Reguler') ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-outline-primary btn-sm" href="dashboard?menu=kampus&amp;edit=<?= dashboard_h($record['id']) ?>" aria-label="Ubah <?= dashboard_h($record['nama']) ?>">
                <i class="bi bi-pencil" aria-hidden="true"></i>
              </a>
              <form class="d-inline" method="post" action="dashboard/kampus" onsubmit="return confirm('Hapus kampus ini beserta logonya?')">
                <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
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

<div class="modal fade" id="campusFormModal" tabindex="-1" aria-labelledby="campusFormModalTitle" aria-hidden="true" data-modal-open="<?= $shouldOpenCampusModal ? 'true' : 'false' ?>">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="campusFormModalTitle"><?= $formRecordId === '' ? 'Tambah kampus' : 'Ubah kampus' ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <form method="post" action="dashboard/kampus" enctype="multipart/form-data">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= dashboard_h(dashboard_csrf_token()) ?>">
          <input type="hidden" name="action" value="<?= $formRecordId === '' ? 'create' : 'update' ?>">
          <input type="hidden" name="record_id" value="<?= dashboard_h($formRecordId) ?>">
          <div class="row g-3">
            <div class="col-12">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-semibold" for="campus-name">Nama kampus</label>
                  <input class="form-control" id="campus-name" name="nama" type="text" maxlength="120" required value="<?= dashboard_h($formValues['nama'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold" for="campus-location">Lokasi</label>
                  <select class="form-select" id="campus-location" name="location_id" required>
                    <option value="">Pilih lokasi</option>
                    <?php foreach ($records['lokasi'] as $location): ?>
                      <option value="<?= dashboard_h($location['id']) ?>" <?= (string) ($formValues['location_id'] ?? '') === (string) $location['id'] ? 'selected' : '' ?>>
                        <?= dashboard_h($location['nama']) ?>, <?= dashboard_h($location['provinsi']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ($records['lokasi'] === []): ?>
                    <div class="form-text text-danger">Tambahkan lokasi terlebih dahulu sebelum membuat data kampus.</div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold" for="campus-track">Jalur penerimaan</label>
                  <select class="form-select" id="campus-track" name="jalur" required>
                    <option value="">Pilih jalur penerimaan</option>
                    <option value="reguler" <?= $formTrack === 'reguler' ? 'selected' : '' ?>>Jalur Reguler</option>
                    <option value="beasiswa" <?= $formTrack === 'beasiswa' ? 'selected' : '' ?>>Jalur Beasiswa</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label fw-semibold" for="campus-description">Deskripsi</label>
                  <textarea class="form-control" id="campus-description" name="deskripsi" rows="3" maxlength="800"><?= dashboard_h($formValues['deskripsi'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-semibold" for="campus-logo"><?= $formRecordId === '' ? 'Logo kampus' : 'Ganti logo kampus' ?></label>
                  <input
                    class="form-control"
                    id="campus-logo"
                    name="logo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    <?= $formRecordId === '' ? 'required' : '' ?>
                  >
                  <div class="form-text">JPEG, PNG, atau WebP. Maksimal 2 MB. Logo lama tetap dipakai jika file baru tidak dipilih.</div>
                </div>
                <?php if ($hasFormLogo): ?>
                  <div class="col-md-6">
                    <span class="form-label fw-semibold d-block">Logo saat ini</span>
                    <img class="campus-logo-preview" src="<?= dashboard_h($formLogoPath) ?>" alt="Logo kampus saat ini">
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-12">
              <p class="form-text mb-0">Jurusan dan rincian biayanya dikelola melalui menu Jurusan.</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Batal</button>
          <button class="btn btn-navy fw-semibold" type="submit">
            <?= $formRecordId === '' ? 'Tambah kampus' : 'Simpan perubahan' ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
