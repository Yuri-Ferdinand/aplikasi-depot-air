<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn);
$depot = $ctx['depot'];
$depotId = $depot !== null ? (int) $depot['id'] : 0;

$search = trim((string) ($_GET['q'] ?? ''));
$allowedFilterSlugs = ['semua', 'baru', 'diproses', 'dalam-pengiriman', 'selesai', 'dibatalkan'];
$statusFilter = (string) ($_GET['status'] ?? 'semua');
if (!in_array($statusFilter, $allowedFilterSlugs, true)) {
    $statusFilter = 'semua';
}
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$status_list = [
    ['label' => 'Baru', 'slug' => 'baru', 'color' => '#2563eb'],
    ['label' => 'Diproses', 'slug' => 'diproses', 'color' => '#d97706'],
    ['label' => 'Dalam Pengiriman', 'slug' => 'dalam-pengiriman', 'color' => '#db2777'],
    ['label' => 'Selesai', 'slug' => 'selesai', 'color' => '#059669'],
    ['label' => 'Dibatalkan', 'slug' => 'dibatalkan', 'color' => '#dc2626'],
];

$status_counts = [
    'Baru' => 0,
    'Diproses' => 0,
    'Dalam Pengiriman' => 0,
    'Selesai' => 0,
    'Dibatalkan' => 0,
];
$total_pengiriman = 0;
$pengiriman = [];
$pagination = pagination_meta(0, 1, $perPage);

if ($depotId > 0) {
    // Hitung status keseluruhan depot ini
    $stmt = mysqli_prepare(
        $conn,
        'SELECT
            COUNT(*) AS total_all,
            SUM(CASE WHEN status IN ("disiapkan", "baru", "diterima") THEN 1 ELSE 0 END) AS cnt_baru,
            SUM(CASE WHEN status = "diproses" THEN 1 ELSE 0 END) AS cnt_diproses,
            SUM(CASE WHEN status IN ("dalam_perjalanan", "dikirim") THEN 1 ELSE 0 END) AS cnt_kirim,
            SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS cnt_selesai,
            SUM(CASE WHEN status = "dibatalkan" THEN 1 ELSE 0 END) AS cnt_batal
         FROM pesanan WHERE depot_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $cRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);

    $total_pengiriman = (int) ($cRow['total_all'] ?? 0);
    $status_counts = [
        'Baru' => (int) ($cRow['cnt_baru'] ?? 0),
        'Diproses' => (int) ($cRow['cnt_diproses'] ?? 0),
        'Dalam Pengiriman' => (int) ($cRow['cnt_kirim'] ?? 0),
        'Selesai' => (int) ($cRow['cnt_selesai'] ?? 0),
        'Dibatalkan' => (int) ($cRow['cnt_batal'] ?? 0),
    ];

    // Bangun WHERE clause
    $where = ['p.depot_id = ?'];
    $params = [$depotId];
    $types = 'i';

    if ($statusFilter === 'baru') {
        $where[] = 'p.status IN ("disiapkan", "baru", "diterima")';
    } elseif ($statusFilter === 'diproses') {
        $where[] = 'p.status = "diproses"';
    } elseif ($statusFilter === 'dalam-pengiriman') {
        $where[] = 'p.status IN ("dalam_perjalanan", "dikirim")';
    } elseif ($statusFilter === 'selesai') {
        $where[] = 'p.status = "selesai"';
    } elseif ($statusFilter === 'dibatalkan') {
        $where[] = 'p.status = "dibatalkan"';
    }

    if ($search !== '') {
        $like = '%' . $search . '%';
        $where[] = '(p.kode_pesanan LIKE ? OR p.nama_penerima LIKE ? OR u.nama LIKE ? OR p.alamat_pengiriman LIKE ?)';
        array_push($params, $like, $like, $like, $like);
        $types .= 'ssss';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $cStmt = mysqli_prepare(
        $conn,
        'SELECT COUNT(*) AS total FROM pesanan p LEFT JOIN users u ON u.id = p.pelanggan_id ' . $whereSql
    );
    mysqli_stmt_bind_param($cStmt, $types, ...$params);
    mysqli_stmt_execute($cStmt);
    $totalFiltered = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['total'] ?? 0);
    mysqli_stmt_close($cStmt);

    $pagination = pagination_meta($totalFiltered, $requestedPage, $perPage);

    $lSql = 'SELECT p.id, p.kode_pesanan, p.nama_penerima, p.alamat_pengiriman,
                    p.total, p.kurir, p.status, p.created_at,
                    u.nama AS pelanggan_nama
             FROM pesanan p
             LEFT JOIN users u ON u.id = p.pelanggan_id
             ' . $whereSql . '
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ? OFFSET ?';
    $lStmt = mysqli_prepare($conn, $lSql);
    $listTypes = $types . 'ii';
    $listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
    mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
    mysqli_stmt_execute($lStmt);
    $lRes = mysqli_stmt_get_result($lStmt);
    $rows = [];
    $orderIds = [];
    while ($r = mysqli_fetch_assoc($lRes)) {
        $rows[] = $r;
        $orderIds[] = (int) $r['id'];
    }
    mysqli_stmt_close($lStmt);

    $itemsMap = depot_items_by_order($conn, $orderIds);
    foreach ($rows as $r) {
        $pid = (int) $r['id'];
        $view = depot_status_view((string) $r['status']);
        $pengiriman[] = [
            'db_id' => $pid,
            'id' => depot_order_code($r),
            'pelanggan' => (string) ($r['pelanggan_nama'] ?: $r['nama_penerima']),
            'alamat' => (string) $r['alamat_pengiriman'],
            'item' => $itemsMap[$pid]['text'] ?? '-',
            'total' => (int) $r['total'],
            'kurir' => (string) ($r['kurir'] ?: '-'),
            'status_db' => (string) $r['status'],
            'status' => $view['label'],
            'slug' => $view['slug'],
        ];
    }
}

$transitions = order_allowed_transitions();
$statusChoices = depot_status_choices();
$csrfToken = csrf_token();

$buildUrl = static function (array $overrides) use ($search, $statusFilter): string {
    $params = array_merge(['q' => $search, 'status' => $statusFilter], $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$pageTitle = 'Data Pengiriman';
$layout = 'depot';
$activeMenu = 'pengiriman';
$pageCss = 'data-pengiriman.css';
include __DIR__ . '/../layouts/header.php';
?>

  <?= depot_status_notice($depot) ?>

  <!-- Banner -->
  <section class="banner-pengiriman mb-4">
    <h1>Data Pengiriman</h1>
  </section>

  <div id="deliveryAlert" class="alert d-none" role="alert"></div>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <?php foreach ([
      ['Baru',             'Pesanan Baru',     'baru',       'bi-inbox',        'perlu diterima'],
      ['Diproses',         'Diproses',         'diproses',   'bi-gear',         'sedang dikerjakan'],
      ['Dalam Pengiriman', 'Dalam Pengiriman', 'pengiriman', 'bi-truck',        'sedang dikirim'],
      ['Selesai',          'Selesai',          'selesai',    'bi-check-circle', 'total selesai'],
      ['Dibatalkan',       'Dibatalkan',       'dibatalkan', 'bi-x-circle',     'total dibatalkan'],
    ] as [$key, $label, $cls, $icon, $sub]): ?>
    <div class="col-xl col-md-4 col-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon <?= $cls ?>">
              <i class="bi <?= $icon ?>"></i>
            </div>
            <span class="stat-label"><?= e($label) ?></span>
          </div>
          <h2 class="stat-value"><?= $status_counts[$key] ?></h2>
          <span class="stat-sub"><?= e($sub) ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Data Pengiriman Table Card -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">

      <!-- Title & Search Row -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h5 class="fw-bold mb-0">Data Pengiriman</h5>
        <form class="d-flex align-items-center gap-2" method="get" action="data-pengiriman.php">
          <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari pesanan / nama pelanggan">
          </div>
          <button class="btn btn-sm btn-primary" type="submit">Cari</button>
          <?php if ($search !== '' || $statusFilter !== 'semua'): ?>
          <a class="btn btn-sm btn-outline-secondary" href="data-pengiriman.php">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- Filter Tabs -->
      <div class="filter-tabs mb-3">
        <a class="filter-tab text-decoration-none <?= $statusFilter === 'semua' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'semua', 'page' => 1])) ?>">
          Semua <span class="badge-count"><?= $total_pengiriman ?></span>
        </a>
        <?php foreach ($status_list as $status): ?>
        <a class="filter-tab text-decoration-none <?= $statusFilter === $status['slug'] ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => $status['slug'], 'page' => 1])) ?>">
          <i class="bi bi-circle-fill" style="font-size:.45rem;color:<?= e($status['color']) ?>"></i> <?= e($status['label']) ?>
          <span class="badge-count"><?= $status_counts[$status['label']] ?></span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Table -->
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-2">
          <thead>
            <tr>
              <th>ID Pesanan</th>
              <th>Pelanggan</th>
              <th>Alamat</th>
              <th>Item</th>
              <th>Total</th>
              <th>Kurir</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php if ($pengiriman === []): ?>
            <tr>
              <td colspan="8" class="text-center text-muted py-4">Tidak ada data pengiriman yang cocok.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($pengiriman as $p): ?>
            <?php $allowedNext = $transitions[$p['status_db']] ?? []; ?>
            <tr data-status="<?= e($p['slug']) ?>" data-order-id="<?= (int) $p['db_id'] ?>">
              <td><span class="text-primary fw-semibold"><?= e($p['id']) ?></span></td>
              <td class="fw-medium"><?= e($p['pelanggan']) ?></td>
              <td class="text-muted" style="max-width:200px"><?= e($p['alamat']) ?></td>
              <td><?= e($p['item']) ?></td>
              <td class="fw-medium"><?= e(format_rupiah($p['total'])) ?></td>
              <td><?= e($p['kurir']) ?></td>
              <td>
                <span class="status-badge status-<?= e($p['slug']) ?>">
                  <span class="dot"></span>
                  <?= e($p['status']) ?>
                </span>
              </td>
              <td>
                <?php if ($allowedNext === []): ?>
                <span class="text-muted small">Status akhir</span>
                <?php else: ?>
                <div class="dropdown">
                  <button class="btn-ubah-status dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Ubah status <i class="bi bi-chevron-down" style="font-size:.65rem"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header text-muted small">Ubah status menjadi:</li>
                    <?php foreach ($statusChoices as $stKey => $stMeta): ?>
                      <?php if (in_array($stKey, $allowedNext, true)): ?>
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2"
                           href="#"
                           data-order-id="<?= (int) $p['db_id'] ?>"
                           data-new-status="<?= e($stKey) ?>"
                           data-cur-kurir="<?= e($p['kurir'] === '-' ? '' : $p['kurir']) ?>"
                           onclick="updateStatus(this, event)">
                          <span class="dot-sm" style="background:<?= e($stMeta['color']) ?>"></span>
                          <?= e($stMeta['label']) ?>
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

      <!-- Pagination -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
        <span class="pagination-info">
          Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pengiriman
        </span>
        <?php if ($pagination['total_pages'] > 1): ?>
        <nav aria-label="Halaman data pengiriman">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => max(1, $pagination['page'] - 1)])) ?>">&laquo;</a>
            </li>
            <?php for ($pg = 1; $pg <= $pagination['total_pages']; $pg++): ?>
            <li class="page-item <?= $pg === $pagination['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => $pg])) ?>"><?= $pg ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $pagination['page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => min($pagination['total_pages'], $pagination['page'] + 1)])) ?>">&raquo;</a>
            </li>
          </ul>
        </nav>
        <?php endif; ?>
      </div>

    </div>
  </div>

<?php
$csrfJson = json_encode($csrfToken);
$inlineScript = <<<JS
const csrfToken = {$csrfJson};
const alertBox = document.getElementById('deliveryAlert');

function showDeliveryAlert(type, message) {
  if (!alertBox) return;
  alertBox.className = 'alert alert-' + type;
  alertBox.textContent = message;
}

async function updateStatus(statusLink, event) {
  event.preventDefault();
  const orderId = Number(statusLink.dataset.orderId);
  const newStatus = statusLink.dataset.newStatus;
  let kurir = statusLink.dataset.curKurir || '';

  if (newStatus === 'dalam_perjalanan' && !kurir) {
    const input = window.prompt('Masukkan nama kurir (opsional):', '');
    if (input === null) return;
    kurir = input.trim();
  }

  try {
    const res = await fetch('api.php', {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'fetch',
        'X-CSRF-Token': csrfToken,
      },
      body: JSON.stringify({
        action: 'update_status',
        pesanan_id: orderId,
        status: newStatus,
        kurir,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      showDeliveryAlert('danger', data.message || 'Gagal memperbarui status.');
      return;
    }
    window.location.reload();
  } catch {
    showDeliveryAlert('danger', 'Terjadi kesalahan koneksi ke server.');
  }
}
JS;
include __DIR__ . '/../layouts/footer.php';
?>
