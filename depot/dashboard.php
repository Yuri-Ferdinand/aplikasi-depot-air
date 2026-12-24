<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn);
$depot = $ctx['depot'];
$depotId = $depot !== null ? (int) $depot['id'] : 0;

$pesanan_masuk = 0;
$belum_diproses = 0;
$order_selesai = 0;
$pengiriman_aktif = 0;
$menit_tertunda = 0;
$order_bulan_ini = 0;

$status_counts = [
    'Diterima' => 0,
    'Diproses' => 0,
    'Dikirim' => 0,
    'Selesai' => 0,
];
$total_status = 0;
$pesanan = [];

$bulan_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$data_tangki = array_fill(0, 12, 0);
$data_air_isi = array_fill(0, 12, 0);

if ($depotId > 0) {
    // 1. Ringkasan pesanan milik depot ini
    $stmt = mysqli_prepare(
        $conn,
        'SELECT
            SUM(CASE WHEN YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) THEN 1 ELSE 0 END) AS bulan_ini,
            SUM(CASE WHEN status IN ("disiapkan", "baru", "diterima") THEN 1 ELSE 0 END) AS belum_diproses,
            SUM(CASE WHEN status = "selesai" AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) THEN 1 ELSE 0 END) AS selesai_bulan_ini,
            SUM(CASE WHEN status IN ("dalam_perjalanan", "dikirim") THEN 1 ELSE 0 END) AS pengiriman_aktif,
            SUM(CASE WHEN status IN ("disiapkan", "baru", "diterima") THEN 1 ELSE 0 END) AS cnt_diterima,
            SUM(CASE WHEN status = "diproses" THEN 1 ELSE 0 END) AS cnt_diproses,
            SUM(CASE WHEN status IN ("dalam_perjalanan", "dikirim") THEN 1 ELSE 0 END) AS cnt_dikirim,
            SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS cnt_selesai,
            MAX(CASE WHEN status IN ("disiapkan", "baru", "diterima") THEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) ELSE 0 END) AS max_tertunda
         FROM pesanan
         WHERE depot_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);

    $pesanan_masuk = (int) ($row['bulan_ini'] ?? 0);
    $order_bulan_ini = $pesanan_masuk;
    $belum_diproses = (int) ($row['belum_diproses'] ?? 0);
    $order_selesai = (int) ($row['selesai_bulan_ini'] ?? 0);
    $pengiriman_aktif = (int) ($row['pengiriman_aktif'] ?? 0);
    $menit_tertunda = max(0, (int) ($row['max_tertunda'] ?? 0));

    $status_counts = [
        'Diterima' => (int) ($row['cnt_diterima'] ?? 0),
        'Diproses' => (int) ($row['cnt_diproses'] ?? 0),
        'Dikirim' => (int) ($row['cnt_dikirim'] ?? 0),
        'Selesai' => (int) ($row['cnt_selesai'] ?? 0),
    ];
    $total_status = array_sum($status_counts);

    // 2. Daftar pesanan terbaru milik depot ini
    $stmt = mysqli_prepare(
        $conn,
        'SELECT p.id, p.kode_pesanan, p.nama_penerima, p.alamat_pengiriman, p.status, p.created_at,
                u.nama AS pelanggan_nama
         FROM pesanan p
         LEFT JOIN users u ON u.id = p.pelanggan_id
         WHERE p.depot_id = ? AND p.status <> "dibatalkan"
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT 20'
    );
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $orderRows = [];
    $orderIds = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $orderRows[] = $r;
        $orderIds[] = (int) $r['id'];
    }
    mysqli_stmt_close($stmt);

    $itemsMap = depot_items_by_order($conn, $orderIds);
    foreach ($orderRows as $r) {
        $pid = (int) $r['id'];
        $view = depot_status_view((string) $r['status']);
        $pesanan[] = [
            'db_id' => $pid,
            'id' => depot_order_code($r),
            'nama' => (string) ($r['pelanggan_nama'] ?: $r['nama_penerima']),
            'lokasi' => (string) $r['alamat_pengiriman'],
            'galon' => (int) ($itemsMap[$pid]['galon'] ?? 0),
            'gas' => (int) ($itemsMap[$pid]['gas'] ?? 0),
            'status_db' => (string) $r['status'],
            'status' => ucfirst($view['dash']),
            'dash_slug' => $view['dash'],
        ];
    }

    // 3. Grafik penjualan bulanan galon & gas (tahun berjalan)
    $stmt = mysqli_prepare(
        $conn,
        'SELECT MONTH(p.created_at) AS bln,
                SUM(CASE WHEN pi.jenis_produk = "galon" THEN pi.jumlah ELSE 0 END) AS total_galon,
                SUM(CASE WHEN pi.jenis_produk = "gas" THEN pi.jumlah ELSE 0 END) AS total_gas
         FROM pesanan p
         INNER JOIN pesanan_item pi ON pi.pesanan_id = p.id
         WHERE p.depot_id = ? AND p.status <> "dibatalkan" AND YEAR(p.created_at) = YEAR(CURDATE())
         GROUP BY MONTH(p.created_at)'
    );
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $cRes = mysqli_stmt_get_result($stmt);
    while ($cRow = mysqli_fetch_assoc($cRes)) {
        $idx = (int) $cRow['bln'] - 1;
        if ($idx >= 0 && $idx < 12) {
            $data_tangki[$idx] = (int) $cRow['total_galon'];
            $data_air_isi[$idx] = (int) $cRow['total_gas'];
        }
    }
    mysqli_stmt_close($stmt);
}

$transitions = order_allowed_transitions();
$csrfToken = csrf_token();

$pageTitle = 'Dashboard Depot';
$layout = 'depot';
$activeMenu = 'dashboard';
include __DIR__ . '/../layouts/header.php';
?>

  <?= depot_status_notice($depot) ?>

  <!-- Banner -->
  <section class="banner-depot mb-4">
    <h1 class="mb-0">Dashboard <?= $depot !== null ? e($depot['nama_depot']) : 'Pemilik Depot' ?></h1>
  </section>

  <div id="dashAlert" class="alert d-none" role="alert"></div>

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
          <?php if ($belum_diproses > 0 && $menit_tertunda > 0): ?>
          <small class="text-warning">Tertunda hingga <?= $menit_tertunda ?> menit</small>
          <?php else: ?>
          <small class="text-muted">Tidak ada antrean tertunda</small>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <p class="stat-label text-muted mb-1">Total pesanan aktif</p>
          <h2 class="stat-value"><?= $status_counts['Diterima'] + $status_counts['Diproses'] + $status_counts['Dikirim'] ?></h2>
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
        <button class="filter-tab active" data-filter="semua">Semua (<?= count($pesanan) ?>)</button>
        <button class="filter-tab" data-filter="diterima">Diterima (<?= $status_counts['Diterima'] ?>)</button>
        <button class="filter-tab" data-filter="diproses">Diproses (<?= $status_counts['Diproses'] ?>)</button>
        <button class="filter-tab" data-filter="dikirim">Dikirim (<?= $status_counts['Dikirim'] ?>)</button>
        <button class="filter-tab" data-filter="selesai">Selesai (<?= $status_counts['Selesai'] ?>)</button>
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
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php if ($pesanan === []): ?>
            <tr>
              <td colspan="7" class="text-center text-muted py-4">Belum ada pesanan untuk depot Anda.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($pesanan as $p): ?>
            <?php $allowedNext = $transitions[$p['status_db']] ?? []; ?>
            <tr data-status="<?= e($p['dash_slug']) ?>" data-order-id="<?= (int) $p['db_id'] ?>">
              <td><span class="text-primary fw-semibold"><?= e($p['id']) ?></span></td>
              <td><?= e($p['nama']) ?></td>
              <td class="text-muted"><?= e($p['lokasi']) ?></td>
              <td class="text-center fw-semibold"><?= $p['galon'] ?: '-' ?></td>
              <td class="text-center fw-semibold"><?= $p['gas'] ?: '-' ?></td>
              <td><span class="badge bg-light text-dark border"><?= e($p['status']) ?></span></td>
              <td>
                <?php if ($allowedNext === []): ?>
                <span class="text-muted small">Selesai</span>
                <?php else: ?>
                <div class="dropdown">
                  <button class="btn btn-action dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-play-fill me-1"></i>Ubah status
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header text-muted small">Ubah status ke:</li>
                    <?php foreach ([
                      ['diterima', 'Diterima', 'text-info'],
                      ['diproses', 'Diproses', 'text-warning'],
                      ['dalam_perjalanan', 'Dikirim', 'text-primary'],
                      ['selesai', 'Selesai', 'text-success'],
                      ['dibatalkan', 'Dibatalkan', 'text-danger'],
                    ] as [$stKey, $stLabel, $cls]): ?>
                      <?php if (in_array($stKey, $allowedNext, true)): ?>
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="#"
                           data-dash-status="<?= e($stKey) ?>"
                           data-order-id="<?= (int) $p['db_id'] ?>">
                          <i class="bi bi-circle-fill <?= $cls ?>" style="font-size:.5rem"></i> <?= e($stLabel) ?>
                        </a>
                      </li>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </ul>
                </div>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
      <p class="text-muted small mb-0">Menampilkan <?= count($pesanan) ?> pesanan terbaru</p>
    </div>
  </div>

  <!-- Grafik Penjualan Bulanan -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Ringkasan Penjualan Tahun <?= date('Y') ?></h5>
        <div class="small text-muted">
          <span class="me-3"><i class="bi bi-square-fill" style="color:#f59e0b"></i> Galon</span>
          <span><i class="bi bi-square-fill" style="color:#0ea5e9"></i> Gas</span>
        </div>
      </div>
      <div style="height:260px;">
        <canvas id="salesChart"></canvas>
      </div>
    </div>
  </div>

<?php
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js'];
$labelsJson = json_encode($bulan_labels);
$tangkiJson = json_encode($data_tangki);
$airIsiJson = json_encode($data_air_isi);
$csrfJson = json_encode($csrfToken);
$inlineScript = <<<JS
const csrfToken = {$csrfJson};
const rows = document.querySelectorAll('#tableBody tr[data-order-id]');
const filterTabs = document.querySelectorAll('.filter-tab');
const dashAlert = document.getElementById('dashAlert');

function showDashAlert(type, message) {
  if (!dashAlert) return;
  dashAlert.className = 'alert alert-' + type;
  dashAlert.textContent = message;
}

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

document.querySelectorAll('[data-dash-status]').forEach(link => {
  link.addEventListener('click', async event => {
    event.preventDefault();
    const orderId = link.dataset.orderId;
    const status = link.dataset.dashStatus;
    try {
      const res = await fetch('api.php', {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ action: 'update_status', pesanan_id: Number(orderId), status }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        showDashAlert('danger', data.message || 'Gagal memperbarui status.');
        return;
      }
      window.location.reload();
    } catch {
      showDashAlert('danger', 'Terjadi kesalahan koneksi ke server.');
    }
  });
});

const salesChartCanvas = document.getElementById('salesChart');
if (salesChartCanvas && window.Chart) {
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
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { font: { size: 11 } } },
        x: { grid: { display: false }, ticks: { font: { size: 11 } } },
      },
    },
  });
}
JS;
include __DIR__ . '/../layouts/footer.php';
?>
