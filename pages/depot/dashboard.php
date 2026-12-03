<?php
// Nilai statis untuk tampilan demo.
$pesanan_masuk    = 32;
$belum_diproses   = 6;
$order_selesai    = 1248;
$pengiriman_aktif = 2;
$menit_tertunda   = 20;
$order_bulan_ini  = 220;

$status_counts = [
    'Diterima' => 4,
    'Diproses' => 4,
    'Dikirim'  => 6,
    'Selesai'  => 18,
];
$total_status = 32;

$pesanan = [
    ['id' => 'DP-1042', 'nama' => 'Budi Santoso',  'lokasi' => 'Jl. Melati No. 12, Sukopong', 'galon' => 2, 'gas' => 1, 'status' => 'Diterima'],
    ['id' => 'DP-1041', 'nama' => 'Siti Khoiriya', 'lokasi' => 'Perum Bukit Indah Blok C4',   'galon' => 3, 'gas' => 0, 'status' => 'Diterima'],
    ['id' => 'DP-1040', 'nama' => 'Andi Pratomo',  'lokasi' => 'Jl. Pelita Raya No. 7',       'galon' => 1, 'gas' => 1, 'status' => 'Diterima'],
    ['id' => 'DP-1039', 'nama' => 'Dewi Lestari',  'lokasi' => 'Ruko Nagoya Mansion, Lt. 2',  'galon' => 9, 'gas' => 0, 'status' => 'Diterima'],
];

$bulan_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$data_tangki  = [20, 15, 30, 25, 35, 55, 45, 60, 50, 40, 55, 0];
$data_air_isi = [10, 8, 15, 12, 18, 30, 22, 35, 28, 20, 28, 0];

$pageTitle = 'Dashboard Depot';
$activeMenu = 'dashboard';
include __DIR__ . '/../../includes/header-depot.php';
?>

  <!-- Banner -->
  <section class="banner-depot mb-4">
    <h1 class="mb-0">Dashboard Pemilik Depot</h1>
  </section>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <p class="stat-label text-muted mb-1">Pesanan masuk bulan ini</p>
          <h2 class="stat-value"><?= $pesanan_masuk ?></h2>
          <small class="text-primary"><?= $belum_diproses ?> belum diproses</small>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <p class="stat-label text-muted mb-1">Order selesai bulan ini</p>
          <h2 class="stat-value"><?= number_format($order_selesai, 0, ',', '.') ?></h2>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <p class="stat-label text-muted mb-1">Pengiriman berlangsung</p>
          <h2 class="stat-value text-success"><?= $pengiriman_aktif ?></h2>
          <small class="text-warning">Lebih dari <?= $menit_tertunda ?> menit belum diproses</small>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <p class="stat-label text-muted mb-1">Order masuk bulan ini</p>
          <h2 class="stat-value"><?= $order_bulan_ini ?></h2>
        </div>
      </div>
    </div>
  </div>

  <!-- Filters & Search -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <div class="row mb-3">
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
            <input type="search" class="form-control border-start-0" placeholder="Cari ID atau nama pemesan" id="searchInput">
          </div>
        </div>
      </div>

      <div class="filter-tabs mb-3">
        <button class="filter-tab" data-filter="semua">Semua <span class="tab-close">&times;</span></button>
        <button class="filter-tab active" data-filter="diterima">Diterima <span class="tab-close">&times;</span></button>
        <button class="filter-tab" data-filter="diproses">Diproses <span class="tab-close">&times;</span></button>
        <button class="filter-tab" data-filter="dikirim">Dikirim <span class="tab-close">&times;</span></button>
        <button class="filter-tab" data-filter="selesai">Selesai <span class="tab-close">&times;</span></button>
      </div>

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-2">
          <thead>
            <tr>
              <th>ID Pesanan</th>
              <th>Nama Pemesan</th>
              <th>Lokasi</th>
              <th class="text-center">Galon</th>
              <th class="text-center">Gas</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php foreach ($pesanan as $p): ?>
            <tr data-status="<?= htmlspecialchars(strtolower($p['status']), ENT_QUOTES, 'UTF-8') ?>">
              <td><span class="text-primary fw-semibold"><?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8') ?></span></td>
              <td><?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-muted"><?= htmlspecialchars($p['lokasi'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-center fw-semibold"><?= $p['galon'] ?></td>
              <td class="text-center fw-semibold"><?= $p['gas'] ?: '' ?></td>
              <td>
                <div class="dropdown">
                  <button class="btn btn-action dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-play-fill me-1"></i>Mulai proses
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header text-muted small">Ubah status ke:</li>
                    <?php foreach ([
                      ['Diterima', 'text-info'],
                      ['Diproses', 'text-warning'],
                      ['Dikirim',  'text-primary'],
                      ['Selesai',  'text-success'],
                    ] as [$st, $cls]): ?>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2 <?= $p['status'] === $st ? 'active' : '' ?>" href="#">
                        <i class="bi bi-circle-fill <?= $cls ?>" style="font-size:.5rem"></i> <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($p['status'] === $st): ?><i class="bi bi-check2 ms-auto"></i><?php endif; ?>
                      </a>
                    </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="text-muted small mb-0">Menampilkan <?= count($pesanan) ?> dari <?= count($pesanan) ?> pesanan</p>
    </div>
  </div>

  <!-- Bottom Section: Chart + Status -->
  <div class="row g-3 mb-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Penjualan Produk</h6>
            <div class="btn-group btn-group-sm" role="group">
              <button class="btn btn-outline-secondary btn-sm active" data-range="mingguan">Tangki</button>
              <button class="btn btn-outline-secondary btn-sm" data-range="bulanan">Air Isi</button>
              <button class="btn btn-outline-secondary btn-sm" data-range="tahunan">Botolan</button>
            </div>
          </div>
          <div class="d-flex gap-3 mb-3">
            <span class="legend-item"><span class="legend-dot" style="background:#f59e0b"></span> Galon</span>
            <span class="legend-item"><span class="legend-dot" style="background:#0ea5e9"></span> Gas</span>
          </div>
          <canvas id="salesChart" height="220"></canvas>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Status Pengiriman</h6>
            <a href="/aplikasi-depot-air/pages/depot/data-pengiriman.php" class="text-primary text-decoration-none small">Lihat semua</a>
          </div>

          <div class="row g-3 mb-3">
            <?php foreach ([
              ['Diterima', 'status-diterima'],
              ['Diproses', 'status-diproses'],
              ['Dikirim',  'status-dikirim'],
              ['Selesai',  'status-selesai'],
            ] as [$st, $cls]): ?>
            <div class="col-6 col-sm-3">
              <div class="status-box <?= $cls ?> text-center p-3 rounded-3">
                <h3 class="fw-bold mb-1"><?= $status_counts[$st] ?></h3>
                <small><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></small>
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <p class="text-muted small mb-0 text-center">
            Total <?= $total_status ?> pesanan bulan ini
          </p>
        </div>
      </div>
    </div>
  </div>

<?php
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js'];
$labelsJson = json_encode($bulan_labels);
$tangkiJson = json_encode($data_tangki);
$airIsiJson = json_encode($data_air_isi);
$inlineScript = <<<JS
const rows = document.querySelectorAll('#tableBody tr');
const filterTabs = document.querySelectorAll('.filter-tab');

filterTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    filterTabs.forEach(otherTab => otherTab.classList.remove('active'));
    tab.classList.add('active');

    const selectedFilter = tab.dataset.filter;
    rows.forEach(row => {
      const shouldShowRow =
        selectedFilter === 'semua' || row.dataset.status === selectedFilter;
      row.style.display = shouldShowRow ? '' : 'none';
    });
  });
});

const searchInput = document.getElementById('searchInput');

searchInput?.addEventListener('input', () => {
  const searchTerm = searchInput.value.toLowerCase();

  rows.forEach(row => {
    const matchesSearch = row.textContent.toLowerCase().includes(searchTerm);
    row.style.display = matchesSearch ? '' : 'none';
  });
});

const salesChartCanvas = document.getElementById('salesChart');

if (salesChartCanvas) {
  new Chart(salesChartCanvas, {
    type: 'bar',
    data: {
      labels: {$labelsJson},
      datasets: [
        {
          label: 'Galon',
          data: {$tangkiJson},
          backgroundColor: '#f59e0b',
          borderRadius: 4,
          barPercentage: 0.6,
          categoryPercentage: 0.7,
        },
        {
          label: 'Gas',
          data: {$airIsiJson},
          backgroundColor: '#0ea5e9',
          borderRadius: 4,
          barPercentage: 0.6,
          categoryPercentage: 0.7,
        },
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: '#f1f5f9' },
          ticks: { font: { size: 11 } },
        },
        x: {
          grid: { display: false },
          ticks: { font: { size: 11 } },
        },
      },
    },
  });
}
JS;
include __DIR__ . '/../../includes/footer.php';
?>
