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
    try {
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
    } catch (mysqli_sql_exception $e) {
        error_log('[depot/riwayat-pengiriman] ' . $e->getMessage());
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
include __DIR__ . '/../layouts/header.php';
?>

<?= depot_status_notice($depot) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Operasional Depot</span>
    <h1>Riwayat Pengiriman</h1>
    <p>Arsip seluruh pengantaran yang telah selesai maupun dibatalkan beserta ringkasan pendapatan.</p>
  </div>
</section>

<section class="hf-stat-grid cols-4" aria-label="Ringkasan riwayat pengiriman">
  <article class="hf-stat-card">
    <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Total Pengiriman</span>
      <strong class="hf-stat-value"><?= $stats['total'] ?></strong>
      <span class="hf-stat-sub">Arsip selesai &amp; batal</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Selesai</span>
      <strong class="hf-stat-value"><?= $stats['selesai'] ?></strong>
      <span class="hf-stat-sub">Telah berhasil</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-danger" aria-hidden="true"><i class="bi bi-x-circle"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Dibatalkan</span>
      <strong class="hf-stat-value"><?= $stats['dibatalkan'] ?></strong>
      <span class="hf-stat-sub">Dari total</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-indigo" aria-hidden="true"><i class="bi bi-wallet2"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Total Pendapatan</span>
      <strong class="hf-stat-value"><?= e(format_rupiah($stats['pendapatan'])) ?></strong>
      <span class="hf-stat-sub">Dari pesanan selesai</span>
    </div>
  </article>
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Arsip Pengiriman</h2>
      <p>Filter berdasarkan status, kata kunci, atau tanggal pengiriman.</p>
    </div>
  </div>

  <div class="hf-toolbar">
    <div class="hf-filter-chips mb-0" aria-label="Filter status riwayat">
      <a class="hf-chip <?= $statusFilter === 'semua' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'semua', 'page' => 1])) ?>">
        Semua <span class="hf-chip-count"><?= $stats['total'] ?></span>
      </a>
      <a class="hf-chip <?= $statusFilter === 'selesai' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'selesai', 'page' => 1])) ?>">
        <span class="hf-dot-sm is-success" aria-hidden="true"></span> Selesai <span class="hf-chip-count"><?= $stats['selesai'] ?></span>
      </a>
      <a class="hf-chip <?= $statusFilter === 'dibatalkan' ? 'active' : '' ?>" href="<?= e($buildUrl(['status' => 'dibatalkan', 'page' => 1])) ?>">
        <span class="hf-dot-sm is-danger" aria-hidden="true"></span> Dibatalkan <span class="hf-chip-count"><?= $stats['dibatalkan'] ?></span>
      </a>
    </div>

    <form class="d-flex align-items-center gap-2 flex-wrap" method="get" action="riwayat-pengiriman.php">
      <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <div class="hf-search-wrap">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" class="hf-input" name="q" value="<?= e($search) ?>" placeholder="Cari pesanan / pelanggan..." aria-label="Cari pesanan atau pelanggan">
      </div>
      <input type="date" class="form-control w-auto" name="date" value="<?= e($dateFilter) ?>" aria-label="Filter tanggal">
      <button class="hf-btn hf-btn-primary hf-btn-sm" type="submit">Filter</button>
      <?php if ($search !== '' || $dateFilter !== '' || $statusFilter !== 'semua'): ?>
      <a class="hf-btn hf-btn-outline hf-btn-sm" href="riwayat-pengiriman.php">Reset</a>
      <?php endif; ?>
      <a class="hf-btn hf-btn-outline-primary hf-btn-sm" href="api.php?<?= e($exportQuery) ?>">
        <i class="bi bi-download" aria-hidden="true"></i> Ekspor CSV
      </a>
    </form>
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
          <th>Tanggal / Waktu</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <?php if ($riwayat === []): ?>
        <tr>
          <td colspan="9" class="hf-empty">Tidak ada riwayat pengiriman untuk filter ini.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($riwayat as $r): ?>
        <tr data-status="<?= e($r['slug']) ?>">
          <td><span class="text-primary fw-semibold"><?= e($r['id']) ?></span></td>
          <td class="fw-semibold"><?= e($r['pelanggan']) ?></td>
          <td class="text-muted hf-cell-address"><?= e($r['alamat']) ?></td>
          <td><?= e($r['item']) ?></td>
          <td class="fw-semibold text-nowrap"><?= e(format_rupiah($r['total'])) ?></td>
          <td><?= e($r['kurir']) ?></td>
          <td class="text-muted small text-nowrap"><?= e($r['tanggal']) ?></td>
          <td>
            <span class="hf-badge <?= $r['slug'] === 'selesai' ? 'is-success' : 'is-danger' ?>">
              <span class="hf-dot" aria-hidden="true"></span>
              <?= e($r['status']) ?>
            </span>
          </td>
          <td>
            <button type="button" class="hf-btn hf-btn-outline-primary hf-btn-sm" data-order-id="<?= (int) $r['db_id'] ?>" onclick="showDetail(this, event)">Detail</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="hf-pager">
    <span>Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> riwayat</span>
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
</section>

<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="detailModalLabel">Detail Pengiriman</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <dl class="hf-detail-grid" id="detailBody"></dl>
      </div>
      <div class="modal-footer">
        <button type="button" class="hf-btn hf-btn-outline hf-btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
async function showDetail(detailButton, event) {
  event.preventDefault();
  const orderId = detailButton.dataset.orderId;
  const detailBody = document.getElementById('detailBody');
  detailBody.textContent = 'Memuat detail pesanan...';
  const modal = new bootstrap.Modal(document.getElementById('detailModal'));
  modal.show();

  try {
    const res = await fetch(`api.php?action=order_detail&id=${encodeURIComponent(orderId)}`, {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
    });
    const data = await res.json();
    detailBody.textContent = '';
    if (!res.ok || !data.success) {
      const dd = document.createElement('dd');
      dd.textContent = data.message || 'Gagal memuat detail pesanan.';
      detailBody.appendChild(dd);
      return;
    }

    const o = data.order;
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
      const dt = document.createElement('dt');
      dt.textContent = label;
      const dd = document.createElement('dd');
      dd.textContent = val;
      detailBody.append(dt, dd);
    });
  } catch {
    detailBody.textContent = 'Terjadi kesalahan koneksi ke server.';
  }
}
JS;
include __DIR__ . '/../layouts/footer.php';
?>
