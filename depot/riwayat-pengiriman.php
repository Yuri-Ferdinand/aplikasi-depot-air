<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn);
$depot = $ctx['depot'];
$depotId = $depot !== null ? (int) $depot['id'] : 0;

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'semua')));
if (!in_array($statusFilter, ['semua', 'selesai', 'dibatalkan'], true)) {
    $statusFilter = 'semua';
}
$dateFilter = trim((string) ($_GET['date'] ?? ''));
if ($dateFilter !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
    $dateFilter = '';
}
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$stats = [
    'total' => 0,
    'selesai' => 0,
    'dibatalkan' => 0,
    'pendapatan' => 0,
];
$riwayat = [];
$pagination = pagination_meta(0, 1, $perPage);

if ($depotId > 0) {
    // Statistik arsip (selesai & dibatalkan) milik depot ini
    $stmt = mysqli_prepare(
        $conn,
        'SELECT
            COUNT(*) AS total_all,
            SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS total_selesai,
            SUM(CASE WHEN status = "dibatalkan" THEN 1 ELSE 0 END) AS total_batal,
            SUM(CASE WHEN status = "selesai" THEN total ELSE 0 END) AS total_pendapatan
         FROM pesanan
         WHERE depot_id = ? AND status IN ("selesai", "dibatalkan")'
    );
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);

    $stats = [
        'total' => (int) ($sRow['total_all'] ?? 0),
        'selesai' => (int) ($sRow['total_selesai'] ?? 0),
        'dibatalkan' => (int) ($sRow['total_batal'] ?? 0),
        'pendapatan' => (int) ($sRow['total_pendapatan'] ?? 0),
    ];

    $where = ['p.depot_id = ?'];
    $params = [$depotId];
    $types = 'i';

    if ($statusFilter === 'selesai' || $statusFilter === 'dibatalkan') {
        $where[] = 'p.status = ?';
        $params[] = $statusFilter;
        $types .= 's';
    } else {
        $where[] = 'p.status IN ("selesai", "dibatalkan")';
    }

    if ($dateFilter !== '') {
        $where[] = 'DATE(p.created_at) = ?';
        $params[] = $dateFilter;
        $types .= 's';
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

    $lStmt = mysqli_prepare(
        $conn,
        'SELECT p.id, p.kode_pesanan, p.nama_penerima, p.alamat_pengiriman,
                p.total, p.kurir, p.status, p.created_at,
                u.nama AS pelanggan_nama
         FROM pesanan p
         LEFT JOIN users u ON u.id = p.pelanggan_id
         ' . $whereSql . '
         ORDER BY p.created_at DESC, p.id DESC
         LIMIT ? OFFSET ?'
    );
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
        $isDone = $r['status'] === 'selesai';
        $riwayat[] = [
            'db_id' => $pid,
            'id' => depot_order_code($r),
            'pelanggan' => (string) ($r['pelanggan_nama'] ?: $r['nama_penerima']),
            'alamat' => (string) $r['alamat_pengiriman'],
            'item' => $itemsMap[$pid]['text'] ?? '-',
            'total' => (int) $r['total'],
            'kurir' => (string) ($r['kurir'] ?: '-'),
            'tanggal' => format_date_id($r['created_at'], true),
            'status' => $isDone ? 'Selesai' : 'Dibatalkan',
            'slug' => $isDone ? 'selesai' : 'dibatalkan',
        ];
    }
}

$buildUrl = static function (array $overrides) use ($search, $statusFilter, $dateFilter): string {
    $params = array_merge(['q' => $search, 'status' => $statusFilter, 'date' => $dateFilter], $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$exportQuery = http_build_query(array_filter([
    'action' => 'export_csv',
    'status' => $statusFilter,
    'q' => $search,
    'date' => $dateFilter,
], static fn($v) => $v !== ''));

$pageTitle = 'Riwayat Pengiriman';
$layout = 'depot';
$activeMenu = 'riwayat';
$pageCss = 'riwayat-pengiriman.css';
include __DIR__ . '/../layouts/header.php';
?>

  <?= depot_status_notice($depot) ?>

  <!-- Banner -->
  <section class="banner-riwayat mb-4">
    <h1>Riwayat Pengiriman</h1>
  </section>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon total"><i class="bi bi-box-seam"></i></div>
            <span class="stat-label">Total Pengiriman</span>
          </div>
          <h2 class="stat-value"><?= $stats['total'] ?></h2>
          <span class="stat-sub">arsip selesai &amp; batal</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon selesai"><i class="bi bi-check-circle"></i></div>
            <span class="stat-label">Selesai</span>
          </div>
          <h2 class="stat-value"><?= $stats['selesai'] ?></h2>
          <span class="stat-sub">telah berhasil</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon dibatalkan"><i class="bi bi-x-circle"></i></div>
            <span class="stat-label">Dibatalkan</span>
          </div>
          <h2 class="stat-value"><?= $stats['dibatalkan'] ?></h2>
          <span class="stat-sub">dari total</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon pendapatan"><i class="bi bi-wallet2"></i></div>
            <span class="stat-label">Total Pendapatan</span>
          </div>
          <h2 class="stat-value smaller"><?= e(format_rupiah($stats['pendapatan'])) ?></h2>
          <span class="stat-sub">dari pesanan selesai</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Arsip Pengiriman Card -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h5 class="fw-bold mb-3">Arsip Pengiriman</h5>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="filter-tabs">
          <a class="filter-tab text-decoration-none <?= $statusFilter === 'semua' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'semua', 'page' => 1])) ?>">
            Semua <span class="badge-count"><?= $stats['total'] ?></span>
          </a>
          <a class="filter-tab text-decoration-none <?= $statusFilter === 'selesai' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'selesai', 'page' => 1])) ?>">
            <i class="bi bi-circle-fill text-success" style="font-size:.45rem"></i> Selesai
            <span class="badge-count"><?= $stats['selesai'] ?></span>
          </a>
          <a class="filter-tab text-decoration-none <?= $statusFilter === 'dibatalkan' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'dibatalkan', 'page' => 1])) ?>">
            <i class="bi bi-circle-fill text-danger" style="font-size:.45rem"></i> Dibatalkan
            <span class="badge-count"><?= $stats['dibatalkan'] ?></span>
          </a>
        </div>

        <form class="d-flex align-items-center gap-2 flex-wrap" method="get" action="riwayat-pengiriman.php">
          <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Cari pesanan / pelanggan">
          </div>
          <div class="date-filter d-flex align-items-center gap-2">
            <input type="date" class="form-control" name="date" value="<?= e($dateFilter) ?>">
            <button class="btn btn-sm btn-primary" type="submit">Filter</button>
            <?php if ($search !== '' || $dateFilter !== '' || $statusFilter !== 'semua'): ?>
            <a class="btn btn-sm btn-outline-secondary" href="riwayat-pengiriman.php">Reset</a>
            <?php endif; ?>
            <a class="btn-ekspor text-decoration-none" href="api.php?<?= e($exportQuery) ?>">
              <i class="bi bi-download"></i> Ekspor CSV
            </a>
          </div>
        </form>
      </div>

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
              <th>Tanggal / Waktu</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php if ($riwayat === []): ?>
            <tr>
              <td colspan="9" class="text-center text-muted py-4">Tidak ada riwayat pengiriman untuk filter ini.</td>
            </tr>
            <?php else: ?>
            <?php foreach ($riwayat as $r): ?>
            <tr data-status="<?= e($r['slug']) ?>">
              <td><span class="text-primary fw-semibold"><?= e($r['id']) ?></span></td>
              <td class="fw-medium"><?= e($r['pelanggan']) ?></td>
              <td class="text-muted" style="max-width:200px"><?= e($r['alamat']) ?></td>
              <td><?= e($r['item']) ?></td>
              <td class="fw-medium"><?= e(format_rupiah($r['total'])) ?></td>
              <td><?= e($r['kurir']) ?></td>
              <td class="text-muted small"><?= e($r['tanggal']) ?></td>
              <td>
                <span class="status-badge status-<?= e($r['slug']) ?>">
                  <span class="dot"></span>
                  <?= e($r['status']) ?>
                </span>
              </td>
              <td>
                <a href="#" class="btn-detail" data-order-id="<?= (int) $r['db_id'] ?>" onclick="showDetail(this, event)" title="Lihat detail">Detail</a>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
        <span class="pagination-info">
          Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> riwayat
        </span>
        <?php if ($pagination['total_pages'] > 1): ?>
        <nav aria-label="Halaman riwayat pengiriman">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $pagination['page'] <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => max(1, $pagination['page'] - 1)])) ?>">&laquo; Sebelumnya</a>
            </li>
            <?php for ($pg = 1; $pg <= $pagination['total_pages']; $pg++): ?>
            <li class="page-item <?= $pg === $pagination['page'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => $pg])) ?>"><?= $pg ?></a>
            </li>
            <?php endfor; ?>
            <li class="page-item <?= $pagination['page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e($buildUrl(['page' => min($pagination['total_pages'], $pagination['page'] + 1)])) ?>">Berikutnya &raquo;</a>
            </li>
          </ul>
        </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px; border:none;">
      <div class="modal-header border-0 pb-0">
        <h6 class="modal-title fw-bold" id="detailModalLabel">Detail Pengiriman</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="detailBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
async function showDetail(detailLink, event) {
  event.preventDefault();
  const orderId = detailLink.dataset.orderId;
  const detailBody = document.getElementById('detailBody');
  detailBody.textContent = 'Memuat detail pesanan...';
  const modal = new bootstrap.Modal(document.getElementById('detailModal'));
  modal.show();

  try {
    const res = await fetch(`api.php?action=order_detail&id=${encodeURIComponent(orderId)}`, {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      detailBody.textContent = data.message || 'Gagal memuat detail pesanan.';
      return;
    }

    const o = data.order;
    const table = document.createElement('table');
    table.className = 'table table-borderless table-sm mb-0';
    const fields = [
      ['ID Pesanan', o.kode],
      ['Pelanggan', o.pelanggan],
      ['WhatsApp', o.wa_pelanggan || '-'],
      ['Alamat', o.alamat],
      ['Item', o.item_ringkas],
      ['Total', o.total_formatted],
      ['Pembayaran', o.pembayaran],
      ['Kurir', o.kurir],
      ['Tanggal', o.tanggal],
      ['Status', o.status_label],
      ['Catatan', o.catatan || '-'],
    ];
    fields.forEach(([label, val]) => {
      const tr = document.createElement('tr');
      const td1 = document.createElement('td');
      td1.className = 'text-muted';
      td1.style.width = '38%';
      td1.textContent = label;
      const td2 = document.createElement('td');
      td2.textContent = val;
      tr.append(td1, td2);
      table.appendChild(tr);
    });
    detailBody.replaceChildren(table);
  } catch {
    detailBody.textContent = 'Terjadi kesalahan koneksi ke server.';
  }
}
JS;
include __DIR__ . '/../layouts/footer.php';
?>
