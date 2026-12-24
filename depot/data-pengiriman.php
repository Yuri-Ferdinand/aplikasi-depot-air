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
    ['label' => 'Baru',             'slug' => 'baru',             'badge' => 'is-primary'],
    ['label' => 'Diproses',         'slug' => 'diproses',         'badge' => 'is-warning'],
    ['label' => 'Dalam Pengiriman', 'slug' => 'dalam-pengiriman', 'badge' => 'is-indigo'],
    ['label' => 'Selesai',          'slug' => 'selesai',          'badge' => 'is-success'],
    ['label' => 'Dibatalkan',       'slug' => 'dibatalkan',       'badge' => 'is-danger'],
];
$statusBadgeMap = array_column($status_list, 'badge', 'slug');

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
    try {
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
    } catch (mysqli_sql_exception $e) {
        error_log('[depot/data-pengiriman] ' . $e->getMessage());
    }
}

$transitions = order_allowed_transitions();
$statusChoices = depot_status_choices();
$choiceDotMap = [
    'diterima' => 'is-info',
    'diproses' => 'is-warning',
    'dalam_perjalanan' => 'is-indigo',
    'selesai' => 'is-success',
    'dibatalkan' => 'is-danger',
];
$csrfToken = csrf_token();

$buildUrl = static function (array $overrides) use ($search, $statusFilter): string {
    $params = array_merge(['q' => $search, 'status' => $statusFilter], $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$pageTitle = 'Data Pengiriman';
$layout = 'depot';
$activeMenu = 'pengiriman';
include __DIR__ . '/../layouts/header.php';
?>

<?= depot_status_notice($depot) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Operasional Depot</span>
    <h1>Data Pengiriman</h1>
    <p>Kelola status pengiriman pesanan pelanggan dari baru masuk hingga selesai diantar.</p>
  </div>
</section>

<div id="deliveryAlert" class="hf-alert is-info" role="alert" hidden></div>

<section class="hf-stat-grid cols-5" aria-label="Ringkasan status pengiriman">
  <?php foreach ([
    ['Baru',             'Pesanan Baru',     '',           'bi-inbox',        'Perlu diterima'],
    ['Diproses',         'Diproses',         'is-warning', 'bi-gear',         'Sedang dikerjakan'],
    ['Dalam Pengiriman', 'Dalam Pengiriman', 'is-indigo',  'bi-truck',        'Sedang dikirim'],
    ['Selesai',          'Selesai',          'is-success', 'bi-check-circle', 'Total selesai'],
    ['Dibatalkan',       'Dibatalkan',       'is-danger',  'bi-x-circle',     'Total dibatalkan'],
  ] as [$key, $label, $cls, $icon, $sub]): ?>
  <article class="hf-stat-card">
    <span class="hf-stat-icon <?= $cls ?>" aria-hidden="true"><i class="bi <?= $icon ?>"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label"><?= e($label) ?></span>
      <strong class="hf-stat-value"><?= $status_counts[$key] ?></strong>
      <span class="hf-stat-sub"><?= e($sub) ?></span>
    </div>
  </article>
  <?php endforeach; ?>
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Daftar Pengiriman</h2>
      <p>Ubah status pengiriman langsung melalui tombol aksi di tiap baris.</p>
    </div>
    <form class="d-flex align-items-center gap-2 flex-wrap" method="get" action="data-pengiriman.php">
      <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <div class="hf-search-wrap">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" class="hf-input" name="q" value="<?= e($search) ?>" placeholder="Cari pesanan / nama pelanggan..." aria-label="Cari pesanan atau nama pelanggan">
      </div>
      <button class="hf-btn hf-btn-primary hf-btn-sm" type="submit">Cari</button>
      <?php if ($search !== '' || $statusFilter !== 'semua'): ?>
      <a class="hf-btn hf-btn-outline hf-btn-sm" href="data-pengiriman.php">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="hf-filter-chips" aria-label="Filter status pengiriman">
    <a class="hf-chip <?= $statusFilter === 'semua' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'semua', 'page' => 1])) ?>">
      Semua <span class="hf-chip-count"><?= $total_pengiriman ?></span>
    </a>
    <?php foreach ($status_list as $status): ?>
    <a class="hf-chip <?= $statusFilter === $status['slug'] ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => $status['slug'], 'page' => 1])) ?>">
      <span class="hf-dot-sm <?= e($status['badge']) ?>" aria-hidden="true"></span>
      <?= e($status['label']) ?>
      <span class="hf-chip-count"><?= $status_counts[$status['label']] ?></span>
    </a>
    <?php endforeach; ?>
  </div>

  <div class="table-responsive">
    <table class="hf-table">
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
          <td colspan="8" class="hf-empty">Tidak ada data pengiriman yang cocok.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($pengiriman as $p): ?>
        <?php $allowedNext = $transitions[$p['status_db']] ?? []; ?>
        <tr data-status="<?= e($p['slug']) ?>" data-order-id="<?= (int) $p['db_id'] ?>">
          <td><span class="text-primary fw-semibold"><?= e($p['id']) ?></span></td>
          <td class="fw-semibold"><?= e($p['pelanggan']) ?></td>
          <td class="text-muted hf-cell-address"><?= e($p['alamat']) ?></td>
          <td><?= e($p['item']) ?></td>
          <td class="fw-semibold text-nowrap"><?= e(format_rupiah($p['total'])) ?></td>
          <td><?= e($p['kurir']) ?></td>
          <td>
            <span class="hf-badge <?= e($statusBadgeMap[$p['slug']] ?? 'is-primary') ?>">
              <span class="hf-dot" aria-hidden="true"></span>
              <?= e($p['status']) ?>
            </span>
          </td>
          <td>
            <?php if ($allowedNext === []): ?>
            <span class="text-muted small">Status akhir</span>
            <?php else: ?>
            <div class="dropdown">
              <button class="hf-btn hf-btn-outline hf-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                Ubah status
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
                      <span class="hf-dot-sm <?= e($choiceDotMap[$stKey] ?? 'is-primary') ?>" aria-hidden="true"></span>
                      <span><?= e($stMeta['label']) ?></span>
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

  <div class="hf-pager">
    <span>Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pengiriman</span>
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
</section>

<?php
$csrfJson = json_encode($csrfToken);
$inlineScript = <<<JS
const csrfToken = {$csrfJson};
const alertBox = document.getElementById('deliveryAlert');

function showDeliveryAlert(type, message) {
  if (!alertBox) return;
  alertBox.className = 'hf-alert is-' + type;
  alertBox.textContent = message;
  alertBox.hidden = false;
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
