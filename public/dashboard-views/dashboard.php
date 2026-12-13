<?php
$analyticsAvailable = is_array($dashboardAnalytics);
$summary = $dashboardAnalytics['summary'] ?? [];
$monthlyGrowth = $dashboardAnalytics['monthly_growth'] ?? [];
$yearlyGrowth = $dashboardAnalytics['yearly_growth'] ?? [];
$accountsByLocation = $dashboardAnalytics['accounts_by_location'] ?? [];
$accountsByMajor = $dashboardAnalytics['accounts_by_major'] ?? [];
$campusDetails = $dashboardAnalytics['campuses'] ?? [];
$accountTotalsByLocation = [];
foreach ($accountsByLocation as $location) {
  $accountTotalsByLocation[$location['location']] = $location;
}
$dashboardLocationRows = [];
foreach ($records['lokasi'] as $location) {
  $label = trim((string) $location['nama']) . ', ' . trim((string) $location['provinsi']);
  if (!isset($dashboardLocationRows[$label])) {
    $dashboardLocationRows[$label] = [
      'location' => $label,
      'campuses' => 0,
      'accounts' => (int) ($accountTotalsByLocation[$label]['accounts'] ?? 0),
    ];
  }
  $dashboardLocationRows[$label]['campuses'] += (int) $location['campus_count'];
}
foreach ($accountsByLocation as $location) {
  if (!isset($dashboardLocationRows[$location['location']])) {
    $dashboardLocationRows[$location['location']] = $location;
  }
}
$dashboardLocationRows = array_values($dashboardLocationRows);
usort($dashboardLocationRows, static function (array $first, array $second): int {
  $accountComparison = (int) $second['accounts'] <=> (int) $first['accounts'];
  return $accountComparison !== 0
    ? $accountComparison
    : strcasecmp((string) $first['location'], (string) $second['location']);
});
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Total Calon Mahasiswa</p>
      <p class="h2 fw-bold text-navy mb-0"><?= $analyticsAvailable ? number_format($summary['total'], 0, ',', '.') : '—' ?></p>
    </section>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Akun baru bulan ini</p>
      <p class="h2 fw-bold text-navy mb-0"><?= $analyticsAvailable ? number_format($summary['this_month'], 0, ',', '.') : '—' ?></p>
    </section>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Akun baru tahun ini</p>
      <p class="h2 fw-bold text-navy mb-0"><?= $analyticsAvailable ? number_format($summary['this_year'], 0, ',', '.') : '—' ?></p>
    </section>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Total kampus</p>
      <p class="h2 fw-bold text-navy mb-0"><?= number_format(count($records['kampus']), 0, ',', '.') ?></p>
    </section>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Total jurusan</p>
      <p class="h2 fw-bold text-navy mb-0"><?= number_format(count($records['jurusan']), 0, ',', '.') ?></p>
    </section>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <section class="dashboard-card p-3 h-100">
      <p class="small text-secondary fw-semibold mb-2">Total lokasi</p>
      <p class="h2 fw-bold text-navy mb-0"><?= number_format(count($records['lokasi']), 0, ',', '.') ?></p>
    </section>
  </div>
</div>

<?php if (!$analyticsAvailable): ?>
  <div class="alert alert-warning" role="status">Data persebaran dan pertumbuhan akun belum dapat dimuat.</div>
<?php else: ?>
  <section class="dashboard-card p-4 p-md-5 mb-4">
    <div class="mb-4">
      <h2 class="h5 fw-bold mb-1">Pertumbuhan akun CMHS</h2>
      <p class="small text-secondary mb-0">Berdasarkan tanggal akun dibuat. Grafik bulanan menampilkan 12 bulan terakhir.</p>
    </div>
    <div class="row g-4">
      <div class="col-xl-7">
        <h3 class="h6 fw-bold">Akun baru per bulan</h3>
        <div style="height:300px">
          <canvas id="cmhsMonthlyGrowthChart" role="img" aria-label="Grafik jumlah akun CMHS baru per bulan"></canvas>
        </div>
      </div>
      <div class="col-xl-5">
        <h3 class="h6 fw-bold">Akun baru per tahun</h3>
        <div style="height:300px">
          <canvas id="cmhsYearlyGrowthChart" role="img" aria-label="Grafik jumlah akun CMHS baru per tahun"></canvas>
        </div>
      </div>
    </div>
  </section>

  <div class="row g-4 mb-4">
    <div class="col-xl-6">
      <section class="dashboard-card p-4 h-100">
        <div class="mb-3">
          <h2 class="h5 fw-bold mb-1">Persebaran akun menurut lokasi kampus</h2>
          <p class="small text-secondary mb-0">Lokasi mengikuti kampus yang dipilih. Lokasi tanpa akun tetap ditampilkan.</p>
        </div>
        <?php if ($dashboardLocationRows === []): ?>
          <p class="text-secondary mb-0">Belum ada data lokasi kampus.</p>
        <?php else: ?>
          <div class="mb-3" style="height:280px">
            <canvas id="cmhsLocationChart" role="img" aria-label="Grafik persebaran akun CMHS menurut lokasi kampus"></canvas>
          </div>
          <div class="table-responsive">
            <table class="table table-sm mb-0" data-datatable="dashboard">
              <thead>
                <tr><th scope="col">Lokasi kampus</th><th scope="col" class="text-end">Kampus</th><th scope="col" class="text-end">Akun CMHS</th></tr>
              </thead>
              <tbody>
                <?php foreach ($dashboardLocationRows as $location): ?>
                  <tr>
                    <td><?= dashboard_h($location['location']) ?></td>
                    <td class="text-end"><?= number_format((int) $location['campuses'], 0, ',', '.') ?></td>
                    <td class="text-end"><?= number_format((int) $location['accounts'], 0, ',', '.') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
    <div class="col-xl-6">
      <section class="dashboard-card p-4 h-100">
        <div class="mb-3">
          <h2 class="h5 fw-bold mb-1">Akun menurut jurusan pilihan pertama</h2>
          <p class="small text-secondary mb-0">Setiap akun hanya dihitung pada pilihan jurusan pertamanya.</p>
        </div>
        <?php if ($accountsByMajor === []): ?>
          <p class="text-secondary mb-0">Belum ada akun CMHS untuk ditampilkan.</p>
        <?php else: ?>
          <div class="mb-3" style="height:280px">
            <canvas id="cmhsMajorChart" role="img" aria-label="Grafik jumlah akun CMHS menurut jurusan pilihan pertama"></canvas>
          </div>
          <div class="table-responsive">
            <table class="table table-sm mb-0" data-datatable="dashboard">
              <thead>
                <tr><th scope="col">Jurusan pilihan pertama</th><th scope="col">Kampus</th><th scope="col" class="text-end">Akun CMHS</th></tr>
              </thead>
              <tbody>
                <?php foreach ($accountsByMajor as $major): ?>
                  <tr>
                    <td><?= dashboard_h($major['major']) ?></td>
                    <td><?= dashboard_h($major['campus']) ?></td>
                    <td class="text-end"><?= number_format((int) $major['accounts'], 0, ',', '.') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <section class="dashboard-card p-4 p-md-5 mb-4">
    <div class="mb-4">
      <h2 class="h5 fw-bold mb-1">Detail persebaran kampus mitra</h2>
      <p class="small text-secondary mb-0">Jumlah jurusan yang dikelola dan akun CMHS yang memilih masing-masing kampus.</p>
    </div>
    <?php if ($campusDetails === []): ?>
      <p class="text-secondary mb-0">Belum ada data kampus mitra.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-datatable="dashboard">
          <thead>
            <tr>
              <th scope="col">Kampus mitra</th>
              <th scope="col">Kota</th>
              <th scope="col">Provinsi</th>
              <th scope="col" class="text-end">Jurusan</th>
              <th scope="col" class="text-end">Akun CMHS</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($campusDetails as $campus): ?>
              <tr>
                <td><?= dashboard_h($campus['nama']) ?></td>
                <td><?= dashboard_h($campus['kota'] ?? 'Belum ditentukan') ?></td>
                <td><?= dashboard_h($campus['provinsi'] ?? 'Belum ditentukan') ?></td>
                <td class="text-end"><?= number_format((int) $campus['major_count'], 0, ',', '.') ?></td>
                <td class="text-end"><?= number_format((int) $campus['account_count'], 0, ',', '.') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="dashboard-card p-4 p-md-5">
  <div class="mb-4">
    <h2 class="h5 fw-bold mb-1">Sebaran kampus per provinsi</h2>
    <p class="small text-secondary mb-0">Wilayah dibaca dari lokasi kampus mitra yang tersimpan.</p>
  </div>
  <?php if ($campusCountsByProvince === []): ?>
    <p class="text-secondary mb-0">Belum ada data kampus untuk ditampilkan pada grafik.</p>
  <?php else: ?>
    <div style="max-width:560px;margin:0 auto;">
      <canvas id="campusProvinceChart" role="img" aria-label="Grafik sebaran kampus mitra per provinsi"></canvas>
    </div>
    <div class="table-responsive mt-4">
      <table class="table table-sm mb-0" data-datatable="dashboard">
        <thead>
          <tr><th scope="col">Provinsi</th><th scope="col" class="text-end">Jumlah kampus</th></tr>
        </thead>
        <tbody>
          <?php foreach ($campusCountsByProvince as $province => $count): ?>
            <tr><td><?= dashboard_h($province) ?></td><td class="text-end"><?= number_format($count, 0, ',', '.') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($campusCountsByProvince !== [] || $analyticsAvailable): ?>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script>
    const chartColors = ['#0f2b5c', '#f59e0b', '#0ea5e9', '#10b981', '#8b5cf6', '#ef4444'];

    <?php if ($analyticsAvailable): ?>
      const monthlyGrowth = <?= json_encode($monthlyGrowth, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
      const yearlyGrowth = <?= json_encode($yearlyGrowth, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
      const locationGrowth = <?= json_encode(array_slice($dashboardLocationRows, 0, 10), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
      const majorGrowth = <?= json_encode(array_slice($accountsByMajor, 0, 10), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;

      new Chart(document.getElementById('cmhsMonthlyGrowthChart'), {
        type: 'line',
        data: {
          labels: monthlyGrowth.map(function (item) { return item.label; }),
          datasets: [{
            label: 'Akun baru',
            data: monthlyGrowth.map(function (item) { return item.total; }),
            borderColor: chartColors[0],
            backgroundColor: 'rgba(15, 43, 92, .12)',
            fill: true,
            tension: .25
          }]
        },
        options: { maintainAspectRatio: false, responsive: true }
      });

      new Chart(document.getElementById('cmhsYearlyGrowthChart'), {
        type: 'bar',
        data: {
          labels: yearlyGrowth.map(function (item) { return item.year; }),
          datasets: [{
            label: 'Akun baru',
            data: yearlyGrowth.map(function (item) { return item.total; }),
            backgroundColor: chartColors[0],
            borderRadius: 6
          }]
        },
        options: { maintainAspectRatio: false, responsive: true }
      });

      const locationChart = document.getElementById('cmhsLocationChart');
      if (locationChart) {
        new Chart(locationChart, {
          type: 'bar',
          data: {
            labels: locationGrowth.map(function (item) { return item.location; }),
            datasets: [{
              label: 'Akun CMHS',
              data: locationGrowth.map(function (item) { return item.accounts; }),
              backgroundColor: chartColors[2],
              borderRadius: 6
            }]
          },
          options: { indexAxis: 'y', maintainAspectRatio: false, responsive: true }
        });
      }

      const majorChart = document.getElementById('cmhsMajorChart');
      if (majorChart) {
        new Chart(majorChart, {
          type: 'bar',
          data: {
            labels: majorGrowth.map(function (item) { return item.major + ' - ' + item.campus; }),
            datasets: [{
              label: 'Akun CMHS',
              data: majorGrowth.map(function (item) { return item.accounts; }),
              backgroundColor: majorGrowth.map(function (_, index) { return chartColors[index % chartColors.length]; }),
              borderRadius: 6
            }]
          },
          options: { indexAxis: 'y', maintainAspectRatio: false, responsive: true }
        });
      }
    <?php endif; ?>

    <?php if ($campusCountsByProvince !== []): ?>
      const provinceLabels = <?= json_encode(array_keys($campusCountsByProvince), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>;
      const provinceCounts = <?= json_encode(array_values($campusCountsByProvince), JSON_THROW_ON_ERROR) ?>;

      new Chart(document.getElementById('campusProvinceChart'), {
        type: 'doughnut',
        data: {
          labels: provinceLabels,
          datasets: [{
            data: provinceCounts,
            backgroundColor: provinceLabels.map(function (_, index) { return chartColors[index % chartColors.length]; }),
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: { position: 'bottom' }
          }
        }
      });
    <?php endif; ?>
  </script>
<?php endif; ?>
