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

$status_counts = [
    'Diterima' => 0,
    'Diproses' => 0,
    'Dikirim' => 0,
    'Selesai' => 0,
];
$pesanan = [];

$bulan_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$data_tangki = array_fill(0, 12, 0);
$data_air_isi = array_fill(0, 12, 0);

if ($depotId > 0) {
    try {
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
    } catch (mysqli_sql_exception $e) {
        error_log('[depot/dashboard] ' . $e->getMessage());
    }
}

$transitions = order_allowed_transitions();
$csrfToken = csrf_token();

$pageTitle = 'Dashboard Depot';
$layout = 'depot';
$activeMenu = 'dashboard';
include __DIR__ . '/../layouts/header.php';
?>

<?= depot_status_notice($depot) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Area Pemilik Depot</span>
    <h1>Dashboard <?= $depot !== null ? e($depot['nama_depot']) : 'Pemilik Depot' ?></h1>
    <p>Pantau pesanan masuk, pengiriman aktif, dan ringkasan penjualan depot Anda.</p>
  </div>
</section>

<div id="dashAlert" class="hf-alert is-info" role="alert" hidden></div>

<section class="hf-stat-grid cols-4" aria-label="Ringkasan depot">
  <article class="hf-stat-card">
    <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-inbox"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Pesanan masuk bulan ini</span>
      <strong class="hf-stat-value"><?= $pesanan_masuk ?></strong>
      <span class="hf-stat-sub text-primary fw-semibold"><?= $belum_diproses ?> belum diproses</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Order selesai bulan ini</span>
      <strong class="hf-stat-value"><?= number_format($order_selesai, 0, ',', '.') ?></strong>
      <span class="hf-stat-sub">Total selesai</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-warning" aria-hidden="true"><i class="bi bi-truck"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Pengiriman berlangsung</span>
      <strong class="hf-stat-value text-success"><?= $pengiriman_aktif ?></strong>
      <?php if ($belum_diproses > 0 && $menit_tertunda > 0): ?>
      <span class="hf-stat-sub text-warning fw-semibold">Tertunda hingga <?= $menit_tertunda ?> menit</span>
      <?php else: ?>
      <span class="hf-stat-sub">Tidak ada antrean tertunda</span>
      <?php endif; ?>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-info" aria-hidden="true"><i class="bi bi-list-check"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Total pesanan aktif</span>
      <strong class="hf-stat-value"><?= $status_counts['Diterima'] + $status_counts['Diproses'] + $status_counts['Dikirim'] ?></strong>
      <span class="hf-stat-sub">Menunggu &amp; diproses</span>
    </div>
  </article>
</section>

<section class="hf-card mb-4">
  <div class="hf-card-header">
    <div>
      <h2>Pesanan Masuk</h2>
      <p>Cari atau filter pesanan lalu perbarui status pengerjaan secara langsung.</p>
    </div>
    <span class="text-muted small fw-semibold">Menampilkan <?= count($pesanan) ?> pesanan terbaru</span>
  </div>

  <div class="hf-toolbar">
    <div class="hf-search-wrap">
      <i class="bi bi-search" aria-hidden="true"></i>
      <input type="search" class="hf-input" placeholder="Cari ID atau nama pemesan..." id="searchInput" aria-label="Cari ID atau nama pemesan">
    </div>

    <div class="hf-filter-chips mb-0" aria-label="Filter status pesanan">
      <button type="button" class="hf-chip active" data-filter="semua">Semua <span class="hf-chip-count"><?= count($pesanan) ?></span></button>
      <button type="button" class="hf-chip" data-filter="diterima">Diterima <span class="hf-chip-count"><?= $status_counts['Diterima'] ?></span></button>
      <button type="button" class="hf-chip" data-filter="diproses">Diproses <span class="hf-chip-count"><?= $status_counts['Diproses'] ?></span></button>
      <button type="button" class="hf-chip" data-filter="dikirim">Dikirim <span class="hf-chip-count"><?= $status_counts['Dikirim'] ?></span></button>
      <button type="button" class="hf-chip" data-filter="selesai">Selesai <span class="hf-chip-count"><?= $status_counts['Selesai'] ?></span></button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="hf-table">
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
          <td colspan="7" class="hf-empty">Belum ada pesanan untuk depot Anda.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($pesanan as $p): ?>
        <?php $allowedNext = $transitions[$p['status_db']] ?? []; ?>
        <tr data-status="<?= e($p['dash_slug']) ?>" data-order-id="<?= (int) $p['db_id'] ?>">
          <td><span class="text-primary fw-semibold"><?= e($p['id']) ?></span></td>
          <td class="fw-semibold"><?= e($p['nama']) ?></td>
          <td class="text-muted"><?= e($p['lokasi']) ?></td>
          <td class="text-center fw-semibold"><?= $p['galon'] ?: '-' ?></td>
          <td class="text-center fw-semibold"><?= $p['gas'] ?: '-' ?></td>
          <td><span class="hf-badge is-primary"><?= e($p['status']) ?></span></td>
          <td>
            <?php if ($allowedNext === []): ?>
            <span class="text-muted small">Selesai</span>
            <?php else: ?>
            <div class="dropdown">
              <button class="hf-btn hf-btn-primary hf-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-play-fill" aria-hidden="true"></i> Ubah status
              </button>
              <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header text-muted small">Ubah status ke:</li>
                <?php foreach ([
                  ['diterima', 'Diterima', 'is-info'],
                  ['diproses', 'Diproses', 'is-warning'],
                  ['dalam_perjalanan', 'Dikirim', 'is-primary'],
                  ['selesai', 'Selesai', 'is-success'],
                  ['dibatalkan', 'Dibatalkan', 'is-danger'],
                ] as [$stKey, $stLabel, $cls]): ?>
                  <?php if (in_array($stKey, $allowedNext, true)): ?>
                  <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="#"
                       data-dash-status="<?= e($stKey) ?>"
                       data-order-id="<?= (int) $p['db_id'] ?>">
                      <span class="hf-dot-sm <?= $cls ?>" aria-hidden="true"></span>
                      <span><?= e($stLabel) ?></span>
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
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Ringkasan Penjualan Tahun <?= date('Y') ?></h2>
      <p>Perbandingan volume galon air dan gas LPG per bulan.</p>
    </div>
    <div class="d-flex gap-3 small text-muted">
      <span class="d-inline-flex align-items-center gap-1"><span class="hf-dot-sm is-warning"></span> Galon</span>
      <span class="d-inline-flex align-items-center gap-1"><span class="hf-dot-sm is-primary"></span> Gas</span>
    </div>
  </div>
  <div class="ratio ratio-21x9">
    <canvas id="salesChart"></canvas>
  </div>
</section>

<?php
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js'];
$labelsJson = json_encode($bulan_labels);
$tangkiJson = json_encode($data_tangki);
$airIsiJson = json_encode($data_air_isi);
$csrfJson = json_encode($csrfToken);
$inlineScript = <<<JS
const csrfToken = {$csrfJson};
const rows = [...document.querySelectorAll('#tableBody tr[data-order-id]')];
const filterTabs = document.querySelectorAll('[data-filter]');
const searchInput = document.getElementById('searchInput');
const dashAlert = document.getElementById('dashAlert');
let activeFilter = 'semua';

function showDashAlert(type, message) {
  if (!dashAlert) return;
  dashAlert.className = 'hf-alert is-' + type;
  dashAlert.textContent = message;
  dashAlert.hidden = false;
}

function applyDepotDashboardFilters() {
  const searchTerm = (searchInput?.value || '').trim().toLowerCase();
  rows.forEach(row => {
    const matchesStatus = activeFilter === 'semua' || row.dataset.status === activeFilter;
    const matchesSearch = !searchTerm || row.textContent.toLowerCase().includes(searchTerm);
    row.hidden = !(matchesStatus && matchesSearch);
  });
}

filterTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    filterTabs.forEach(otherTab => otherTab.classList.remove('active'));
    tab.classList.add('active');
    activeFilter = tab.dataset.filter;
    applyDepotDashboardFilters();
  });
});

searchInput?.addEventListener('input', applyDepotDashboardFilters);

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
          backgroundColor: '#2563eb',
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
