<?php
$submittedCount = count(array_filter(
    $records['cmhs'],
    static fn (array $candidate): bool => !empty($candidate['pendaftaran_id'])
));
$pendingPaymentCount = count(array_filter(
    $records['payments'],
    static fn (array $payment): bool => ($payment['status'] ?? '') === 'Menunggu verifikasi'
));
$paymentsByCandidate = [];
foreach ($records['payments'] as $payment) {
    $paymentsByCandidate[(int) $payment['cmhs_id']][] = $payment;
}
?>
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <section class="dashboard-card p-4 h-100">
      <p class="small text-secondary fw-semibold mb-2">Total akun CMHS</p>
      <p class="display-6 fw-bold text-navy mb-0"><?= count($records['cmhs']) ?></p>
    </section>
  </div>
  <div class="col-md-4">
    <section class="dashboard-card p-4 h-100">
      <p class="small text-secondary fw-semibold mb-2">Pendaftaran masuk</p>
      <p class="display-6 fw-bold text-navy mb-0"><?= $submittedCount ?></p>
    </section>
  </div>
  <div class="col-md-4">
    <section class="dashboard-card p-4 h-100">
      <p class="small text-secondary fw-semibold mb-2">Bukti bayar menunggu</p>
      <p class="display-6 fw-bold text-navy mb-0"><?= $pendingPaymentCount ?></p>
    </section>
  </div>
</div>

<section class="dashboard-card p-3 p-md-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="h5 fw-bold mb-0">Daftar pemeriksaan berkas</h2>
    <p class="small text-secondary mb-0">Berkas yang diunggah menunggu pemeriksaan admin.</p>
  </div>
  <?php if ($records['cmhs'] === []): ?>
    <p class="text-secondary mb-0">Belum ada akun calon mahasiswa.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" data-datatable="pemeriksaan">
        <thead>
          <tr>
            <th scope="col">Pendaftar</th>
            <th scope="col">Kampus</th>
            <th scope="col">Nilai</th>
            <th scope="col">Ijazah</th>
            <th scope="col">Bukti pembayaran</th>
            <th scope="col">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records['cmhs'] as $candidate): ?>
            <?php
            $candidateId = (int) $candidate['cmhs_id'];
            $hasApplication = !empty($candidate['pendaftaran_id']);
            $candidatePayments = $paymentsByCandidate[$candidateId] ?? [];
            $whatsappUrl = dashboard_whatsapp_url($candidate['whatsapp'] ?? null);
            ?>
            <tr>
              <td>
                <span class="d-block fw-semibold"><?= dashboard_h($candidate['nama_lengkap'] ?: $candidate['nama_akun']) ?></span>
                <small class="text-secondary"><?= dashboard_h($candidate['email']) ?></small>
                <?php if ($whatsappUrl !== null): ?>
                  <a class="d-block small text-success text-decoration-none mt-1" href="<?= dashboard_h($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-whatsapp me-1" aria-hidden="true"></i><?= dashboard_h($candidate['whatsapp']) ?>
                  </a>
                <?php endif; ?>
                <?php if (!$hasApplication): ?>
                  <span class="badge text-bg-secondary d-block mt-2">Form admisi belum dikirim</span>
                <?php endif; ?>
              </td>
              <td><?= dashboard_h($candidate['kampus_nama'] ?? 'Belum dipilih') ?></td>
              <td>
                <?php if (!empty($candidate['ada_file_nilai'])): ?>
                  <a class="btn btn-sm btn-outline-primary" href="dashboard/cmhs/dokumen?id=<?= $candidateId ?>&amp;file=file_nilai" target="_blank" rel="noopener">Perlu diperiksa</a>
                <?php else: ?>
                  <span class="text-secondary"><?= $hasApplication ? 'Belum diunggah' : 'Belum ada data' ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($candidate['ada_file_ijazah'])): ?>
                  <a class="btn btn-sm btn-outline-primary" href="dashboard/cmhs/dokumen?id=<?= $candidateId ?>&amp;file=file_ijazah" target="_blank" rel="noopener">Perlu diperiksa</a>
                <?php else: ?>
                  <span class="text-secondary"><?= $hasApplication ? 'Belum diunggah' : 'Belum ada data' ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($candidatePayments === []): ?>
                  <span class="text-secondary">Belum ada bukti</span>
                <?php else: ?>
                  <?php foreach ($candidatePayments as $payment): ?>
                    <?php
                    $paymentStatus = (string) ($payment['status'] ?? 'Menunggu verifikasi');
                    $paymentStatusClass = $paymentStatus === 'Terverifikasi'
                        ? 'text-bg-success'
                        : ($paymentStatus === 'Perlu perbaikan' ? 'text-bg-warning' : 'text-bg-secondary');
                    ?>
                    <span class="d-block mb-1">
                      <span class="badge <?= dashboard_h($paymentStatusClass) ?>"><?= dashboard_h($paymentStatus) ?></span>
                      <small class="d-block mt-1">Rp <?= dashboard_h(number_format((float) $payment['nominal'], 2, ',', '.')) ?></small>
                    </span>
                  <?php endforeach; ?>
                <?php endif; ?>
              </td>
              <td>
                <a class="btn btn-sm btn-navy" href="dashboard?menu=cmhs&amp;lihat=<?= $candidateId ?>">Periksa data</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
