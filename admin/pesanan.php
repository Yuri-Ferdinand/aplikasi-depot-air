<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = admin_require_page($conn);
$flash = admin_flash_get();

$statusLabels = admin_order_status_labels();

// Filter, pencarian, dan pagination server-side
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'semua');
if ($statusFilter !== 'semua' && !array_key_exists($statusFilter, $statusLabels)) {
    $statusFilter = 'semua';
}
$depotFilter = isset($_GET['depot_id']) && ctype_digit((string) $_GET['depot_id']) ? (int) $_GET['depot_id'] : 0;
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Ringkasan statistik pesanan dari database
$statRes = mysqli_query(
    $conn,
    'SELECT
        COUNT(*) AS total_all,
        SUM(CASE WHEN status IN ("disiapkan", "baru", "diterima") THEN 1 ELSE 0 END) AS total_baru,
        SUM(CASE WHEN status IN ("dalam_perjalanan", "dikirim") THEN 1 ELSE 0 END) AS total_perjalanan,
        SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS total_selesai
     FROM pesanan'
);
$orderStats = mysqli_fetch_assoc($statRes) ?: [];
mysqli_free_result($statRes);

$stats = [
    'all' => (int) ($orderStats['total_all'] ?? 0),
    'baru' => (int) ($orderStats['total_baru'] ?? 0),
    'perjalanan' => (int) ($orderStats['total_perjalanan'] ?? 0),
    'selesai' => (int) ($orderStats['total_selesai'] ?? 0),
];

// Daftar depot untuk filter lintas depot
$depotOptions = [];
$dOptRes = mysqli_query($conn, 'SELECT id, nama_depot FROM depots ORDER BY nama_depot ASC');
while ($row = mysqli_fetch_assoc($dOptRes)) {
    $depotOptions[] = $row;
}
mysqli_free_result($dOptRes);

// Bangun WHERE clause dengan prepared statement
$where = [];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = 'p.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

if ($depotFilter > 0) {
    $where[] = 'p.depot_id = ?';
    $params[] = $depotFilter;
    $types .= 'i';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(p.kode_pesanan LIKE ? OR p.nama_penerima LIKE ? OR u.nama LIKE ? OR p.nama_depot LIKE ? OR d.nama_depot LIKE ? OR CAST(p.id AS CHAR) LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like, $like);
    $types .= 'ssssss';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql = 'SELECT COUNT(*) AS total
             FROM pesanan p
             LEFT JOIN users u ON u.id = p.pelanggan_id
             LEFT JOIN depots d ON d.id = p.depot_id
             ' . $whereSql;
$cStmt = mysqli_prepare($conn, $countSql);
if ($types !== '') {
    mysqli_stmt_bind_param($cStmt, $types, ...$params);
}
mysqli_stmt_execute($cStmt);
$totalFiltered = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['total'] ?? 0);
mysqli_stmt_close($cStmt);

$pagination = admin_pagination($totalFiltered, $requestedPage, $perPage);

$listSql = 'SELECT p.id, p.kode_pesanan, p.depot_id, p.nama_depot, p.nama_penerima,
                   p.metode_pembayaran, p.total, p.status, p.created_at,
                   u.nama AS pelanggan_nama,
                   d.nama_depot AS depot_terdaftar_nama
            FROM pesanan p
            LEFT JOIN users u ON u.id = p.pelanggan_id
            LEFT JOIN depots d ON d.id = p.depot_id
            ' . $whereSql . '
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT ? OFFSET ?';
$lStmt = mysqli_prepare($conn, $listSql);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($lStmt);
$lRes = mysqli_stmt_get_result($lStmt);
$orders = [];
while ($row = mysqli_fetch_assoc($lRes)) {
    $orders[] = $row;
}
mysqli_stmt_close($lStmt);

$badgeMap = [
    'disiapkan' => 'is-info',
    'baru' => 'is-info',
    'diterima' => 'is-info',
    'diproses' => 'is-warning',
    'dalam_perjalanan' => 'is-primary',
    'dikirim' => 'is-primary',
    'selesai' => 'is-success',
    'dibatalkan' => 'is-danger',
];

$currentReturnUrl = 'pesanan.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Pesanan';
$layout = 'admin';
$activeMenu = 'pesanan';
$inlineScript = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('adminOrderDetailModal');
  if (!modalEl || !window.bootstrap) {
    return;
  }
  const detailModal = new bootstrap.Modal(modalEl);
  const setText = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  };
  const formatRupiah = amount => `Rp ${Number(amount || 0).toLocaleString('id-ID')}`;

  document.querySelectorAll('[data-admin-order-detail]').forEach(button => {
    button.addEventListener('click', async () => {
      const orderId = button.dataset.orderId;
      const itemsEl = document.getElementById('adminOrderItems');
      const historyEl = document.getElementById('adminOrderHistory');
      const statusForm = document.getElementById('adminOrderStatusForm');
      const statusSelect = document.getElementById('adminOrderNextStatus');
      const statusNote = document.getElementById('adminOrderStatusNote');
      const statusIdInput = document.getElementById('adminOrderStatusId');
      const finalInfo = document.getElementById('adminOrderFinalInfo');

      setText('adminOrderDetailTitle', 'Memuat...');
      setText('adminOrderCode', '-');
      setText('adminOrderCustomer', '-');
      setText('adminOrderDepot', '-');
      setText('adminOrderAddress', '-');
      setText('adminOrderNote', '-');
      setText('adminOrderTotal', '-');
      setText('adminOrderPayment', '-');
      setText('adminOrderStatus', '-');
      setText('adminOrderDate', '-');
      itemsEl.textContent = '';
      historyEl.textContent = '';
      statusForm.hidden = true;
      finalInfo.hidden = true;
      statusNote.value = '';
      detailModal.show();

      try {
        const res = await fetch(`api.php?action=order_detail&id=${encodeURIComponent(orderId)}`, {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
          setText('adminOrderDetailTitle', 'Gagal memuat pesanan');
          const li = document.createElement('li');
          li.className = 'text-danger';
          li.textContent = json.message || 'Data pesanan tidak ditemukan.';
          itemsEl.appendChild(li);
          return;
        }

        const o = json.order;
        setText('adminOrderDetailTitle', `Detail ${o.kode}`);
        setText('adminOrderCode', o.kode);
        setText('adminOrderCustomer', `${o.pelanggan_nama}${o.wa_pelanggan ? ` (${o.wa_pelanggan})` : ''}`);
        setText('adminOrderDepot', `${o.depot_nama}${o.depot_terdaftar ? ' [Terdaftar]' : ' [Non-terdaftar]'}${o.wa_depot ? ` — ${o.wa_depot}` : ''}`);
        setText('adminOrderAddress', o.alamat_pengiriman || '-');
        setText('adminOrderNote', o.catatan || '-');
        setText('adminOrderTotal', formatRupiah(o.total));
        setText('adminOrderPayment', o.metode_pembayaran || '-');
        setText('adminOrderStatus', o.status_label);
        setText('adminOrderDate', o.created_at);

        if (!Array.isArray(o.items) || o.items.length === 0) {
          const li = document.createElement('li');
          li.className = 'text-muted';
          li.textContent = 'Tidak ada rincian item pesanan.';
          itemsEl.appendChild(li);
        } else {
          o.items.forEach(item => {
            const li = document.createElement('li');
            const left = document.createElement('span');
            left.textContent = `${item.jumlah} × ${item.nama_produk} (${formatRupiah(item.harga_satuan)})`;
            const right = document.createElement('strong');
            right.textContent = formatRupiah(item.subtotal);
            li.append(left, right);
            itemsEl.appendChild(li);
          });
        }

        if (!Array.isArray(o.history) || o.history.length === 0) {
          const li = document.createElement('li');
          li.className = 'text-muted';
          li.textContent = 'Belum ada riwayat perubahan status.';
          historyEl.appendChild(li);
        } else {
          o.history.forEach(h => {
            const li = document.createElement('li');
            li.className = 'flex-column align-items-start';
            const title = document.createElement('strong');
            title.textContent = `${h.status_lama_label} → ${h.status_baru_label}`;
            const meta = document.createElement('small');
            meta.className = 'text-muted';
            meta.textContent = `${h.created_at} · ${h.pengubah_nama} (${h.peran_pengubah})${h.catatan ? ` — ${h.catatan}` : ''}`;
            li.append(title, meta);
            historyEl.appendChild(li);
          });
        }

        const nextOptions = Array.isArray(o.allowed_next_statuses) ? o.allowed_next_statuses : [];
        if (nextOptions.length > 0) {
          statusIdInput.value = o.id;
          statusSelect.textContent = '';
          nextOptions.forEach(opt => {
            const option = document.createElement('option');
            option.value = opt.value;
            option.textContent = opt.label;
            statusSelect.appendChild(option);
          });
          statusForm.hidden = false;
        } else {
          finalInfo.hidden = false;
        }
      } catch {
        setText('adminOrderDetailTitle', 'Kesalahan koneksi');
      }
    });
  });
});
JS;
include __DIR__ . '/../layouts/header.php';
?>

<?= admin_render_flash($flash) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Panel Administrasi</span>
    <h1>Pesanan</h1>
    <p>Pantau seluruh pesanan lintas depot dan audit perubahan status operasional.</p>
  </div>
</section>

<section class="hf-stat-grid cols-4" aria-label="Ringkasan pesanan">
  <article class="hf-stat-card">
    <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Semua Pesanan</span><strong class="hf-stat-value"><?= $stats['all'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-warning" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Baru / Disiapkan</span><strong class="hf-stat-value"><?= $stats['baru'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-info" aria-hidden="true"><i class="bi bi-truck"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Dalam Perjalanan</span><strong class="hf-stat-value"><?= $stats['perjalanan'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Pesanan Selesai</span><strong class="hf-stat-value"><?= $stats['selesai'] ?></strong></div>
  </article>
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Daftar Semua Pesanan</h2>
      <p>Perubahan status dibatasi sesuai alur operasional dan dicatat dalam riwayat audit.</p>
    </div>
    <span class="text-muted small fw-semibold">
      Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pesanan
    </span>
  </div>

  <form class="hf-toolbar" method="get" action="pesanan.php">
    <div class="hf-search">
      <i class="bi bi-search" aria-hidden="true"></i>
      <input class="hf-input" name="q" type="search" value="<?= admin_e($search) ?>" placeholder="Cari kode, pelanggan, atau depot..." autocomplete="off">
    </div>
    <select class="form-select" style="max-width: 210px;" name="status" aria-label="Filter status pesanan">
      <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
      <?php foreach ($statusLabels as $statusKey => $label): ?>
      <option value="<?= admin_e($statusKey) ?>" <?= $statusFilter === $statusKey ? 'selected' : '' ?>>
        <?= admin_e($label) ?>
      </option>
      <?php endforeach; ?>
    </select>
    <select class="form-select" style="max-width: 210px;" name="depot_id" aria-label="Filter depot">
      <option value="0" <?= $depotFilter === 0 ? 'selected' : '' ?>>Semua Depot</option>
      <?php foreach ($depotOptions as $dOpt): ?>
      <option value="<?= (int) $dOpt['id'] ?>" <?= $depotFilter === (int) $dOpt['id'] ? 'selected' : '' ?>>
        <?= admin_e($dOpt['nama_depot']) ?>
      </option>
      <?php endforeach; ?>
    </select>
    <button class="hf-btn hf-btn-primary hf-btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
    <?php if ($search !== '' || $statusFilter !== 'semua' || $depotFilter > 0): ?>
    <a class="hf-btn hf-btn-outline hf-btn-sm" href="pesanan.php">Reset</a>
    <?php endif; ?>
  </form>

  <div class="hf-table-wrap">
    <table class="hf-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Pelanggan</th>
          <th>Depot</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Status</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($orders === []): ?>
        <tr>
          <td colspan="8" class="text-center text-muted py-4">Tidak ada pesanan yang cocok.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($orders as $order): ?>
        <?php
          $orderId = (int) $order['id'];
          $kode = !empty($order['kode_pesanan'])
              ? (string) $order['kode_pesanan']
              : 'PSN-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
          $statusKey = (string) $order['status'];
          $statusLabel = $statusLabels[$statusKey] ?? $statusKey;
          $badgeClass = $badgeMap[$statusKey] ?? 'is-info';
          $depotName = (string) ($order['depot_terdaftar_nama'] ?: $order['nama_depot']);
          $customerName = (string) ($order['pelanggan_nama'] ?: $order['nama_penerima']);
        ?>
        <tr>
          <td><strong><?= admin_e($kode) ?></strong></td>
          <td><?= admin_e($customerName) ?></td>
          <td>
            <?= admin_e($depotName) ?>
            <?php if ($order['depot_id'] === null): ?>
            <div class="small text-muted">Non-terdaftar</div>
            <?php endif; ?>
          </td>
          <td><?= admin_e(admin_format_rupiah((int) $order['total'])) ?></td>
          <td><?= admin_e($order['metode_pembayaran']) ?></td>
          <td><span class="hf-badge <?= admin_e($badgeClass) ?>"><?= admin_e($statusLabel) ?></span></td>
          <td><?= admin_e(admin_format_date($order['created_at'], true)) ?></td>
          <td>
            <button class="hf-btn hf-btn-outline hf-btn-sm" type="button"
                    data-admin-order-detail data-order-id="<?= $orderId ?>">
              Detail
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= admin_render_pagination($pagination, ['q' => $search, 'status' => $statusFilter, 'depot_id' => $depotFilter > 0 ? $depotFilter : '']) ?>
</section>

<div class="modal fade" id="adminOrderDetailModal" tabindex="-1" aria-labelledby="adminOrderDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="adminOrderDetailTitle">Detail Pesanan</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <dl class="hf-detail-grid">
          <dt>Kode</dt><dd id="adminOrderCode"></dd>
          <dt>Pelanggan</dt><dd id="adminOrderCustomer"></dd>
          <dt>Depot</dt><dd id="adminOrderDepot"></dd>
          <dt>Alamat</dt><dd id="adminOrderAddress"></dd>
          <dt>Catatan</dt><dd id="adminOrderNote"></dd>
          <dt>Total</dt><dd id="adminOrderTotal"></dd>
          <dt>Pembayaran</dt><dd id="adminOrderPayment"></dd>
          <dt>Status</dt><dd id="adminOrderStatus"></dd>
          <dt>Tanggal</dt><dd id="adminOrderDate"></dd>
        </dl>

        <h3 class="fs-6 mt-4 mb-2">Rincian Item</h3>
        <ul class="hf-detail-list" id="adminOrderItems"></ul>

        <h3 class="fs-6 mt-4 mb-2">Riwayat Perubahan Status</h3>
        <ul class="hf-detail-list" id="adminOrderHistory"></ul>

        <hr class="my-4">
        <p class="small text-muted mb-0" id="adminOrderFinalInfo" hidden>
          Pesanan sudah berstatus akhir dan tidak dapat diubah lagi.
        </p>

        <form id="adminOrderStatusForm" method="post" action="api.php" class="row g-2 align-items-end" hidden>
          <?= admin_csrf_field() ?>
          <input type="hidden" name="action" value="update_order_status">
          <input type="hidden" name="pesanan_id" id="adminOrderStatusId" value="">
          <input type="hidden" name="return_to" value="<?= admin_e($currentReturnUrl) ?>">
          <div class="col-md-4">
            <label class="form-label fw-semibold mb-1" for="adminOrderNextStatus">Ubah Status</label>
            <select class="form-select" id="adminOrderNextStatus" name="status_baru" required></select>
          </div>
          <div class="col-md-5">
            <label class="form-label fw-semibold mb-1" for="adminOrderStatusNote">Catatan Audit (opsional)</label>
            <input class="form-control" id="adminOrderStatusNote" name="catatan" type="text" maxlength="255" placeholder="Alasan perubahan status...">
          </div>
          <div class="col-md-3">
            <button class="btn btn-primary w-100" type="submit">Simpan Status</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
