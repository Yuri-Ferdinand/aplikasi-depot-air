<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

$statusLabels = order_status_labels();
$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
if ($statusFilter !== '' && !isset($statusLabels[$statusFilter])) {
    $statusFilter = '';
}
$produkFilter = (string) ($_GET['produk'] ?? '');
if (!in_array($produkFilter, ['', 'galon', 'gas'], true)) {
    $produkFilter = '';
}
$sortOrder = ($_GET['urut'] ?? 'baru') === 'lama' ? 'lama' : 'baru';
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Ringkasan total pesanan & pengeluaran pelanggan
$sStmt = mysqli_prepare(
    $conn,
    'SELECT COUNT(*) AS total_pesanan,
            SUM(CASE WHEN status <> "dibatalkan" THEN total ELSE 0 END) AS total_pengeluaran
     FROM pesanan WHERE pelanggan_id = ?'
);
mysqli_stmt_bind_param($sStmt, 'i', $userId);
mysqli_stmt_execute($sStmt);
$sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($sStmt)) ?: [];
mysqli_stmt_close($sStmt);

$totalSemuaPesanan = (int) ($sRow['total_pesanan'] ?? 0);
$totalPengeluaran = (int) ($sRow['total_pengeluaran'] ?? 0);

// Bangun WHERE clause
$where = ['p.pelanggan_id = ?'];
$params = [$userId];
$types = 'i';

if ($statusFilter !== '') {
    $where[] = 'p.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

if ($produkFilter !== '') {
    $where[] = 'EXISTS (SELECT 1 FROM pesanan_item pi WHERE pi.pesanan_id = p.id AND pi.jenis_produk = ?)';
    $params[] = $produkFilter;
    $types .= 's';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(p.kode_pesanan LIKE ? OR p.nama_depot LIKE ? OR p.alamat_pengiriman LIKE ? OR EXISTS (SELECT 1 FROM pesanan_item pi2 WHERE pi2.pesanan_id = p.id AND pi2.nama_produk LIKE ?))';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$cStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM pesanan p ' . $whereSql);
mysqli_stmt_bind_param($cStmt, $types, ...$params);
mysqli_stmt_execute($cStmt);
$totalFiltered = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['total'] ?? 0);
mysqli_stmt_close($cStmt);

$pagination = pagination_meta($totalFiltered, $requestedPage, $perPage);
$orderSql = $sortOrder === 'lama' ? 'ORDER BY p.created_at ASC, p.id ASC' : 'ORDER BY p.created_at DESC, p.id DESC';

$lStmt = mysqli_prepare(
    $conn,
    'SELECT p.id, p.kode_pesanan, p.nama_depot, p.nama_penerima, p.alamat_pengiriman,
            p.total, p.metode_pembayaran, p.is_lunas, p.status, p.created_at
     FROM pesanan p
     ' . $whereSql . '
     ' . $orderSql . '
     LIMIT ? OFFSET ?'
);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($lStmt);
$res = mysqli_stmt_get_result($lStmt);
$rows = [];
$ids = [];
while ($r = mysqli_fetch_assoc($res)) {
    $rows[] = $r;
    $ids[] = (int) $r['id'];
}
mysqli_stmt_close($lStmt);

$itemsMap = pelanggan_items_by_order($conn, $ids);

$buildUrl = static function (array $overrides) use ($search, $statusFilter, $produkFilter, $sortOrder): string {
    $params = array_merge([
        'q' => $search,
        'status' => $statusFilter,
        'produk' => $produkFilter,
        'urut' => $sortOrder,
    ], $overrides);
    $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
    return '?' . http_build_query($params);
};

$pageTitle = 'Riwayat Pemesanan';
$activeMenu = 'riwayat';
$layout = 'pelanggan';
$footerScripts = [APP_BASE_URL . '/assets/js/auth.js'];
$inlineScript = <<<'JS'
(() => {
  const dialog = document.getElementById('detail');
  const dBody = document.getElementById('dBody');
  const dTutup = document.getElementById('dTutup');
  if (!dialog) return;

  const labels = {
    id: 'ID Pesanan',
    tanggal: 'Tanggal',
    produk: 'Produk',
    penerima: 'Penerima',
    depot: 'Depot',
    alamat: 'Alamat',
    catatan: 'Catatan',
    total: 'Total',
    bayar: 'Pembayaran',
    status: 'Status',
  };

  document.querySelectorAll('[data-order-detail-id]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const id = btn.dataset.orderDetailId;
      dBody.textContent = 'Memuat detail pesanan...';
      dialog.showModal();
      try {
        const res = await fetch(`api.php?action=pesanan_detail&id=${encodeURIComponent(id)}`, {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
        });
        const data = await res.json();
        dBody.textContent = '';
        if (!res.ok || !data.success) {
          const dd = document.createElement('dd');
          dd.textContent = data.message || 'Gagal memuat detail pesanan.';
          dBody.appendChild(dd);
          return;
        }
        Object.entries(labels).forEach(([k, lbl]) => {
          const dt = document.createElement('dt');
          dt.textContent = lbl;
          const dd = document.createElement('dd');
          dd.textContent = data.order[k] ?? '-';
          dBody.append(dt, dd);
        });
      } catch {
        dBody.textContent = 'Terjadi kesalahan koneksi ke server.';
      }
    });
  });

  dTutup?.addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', e => {
    if (e.target === dialog) dialog.close();
  });
})();
JS;
include __DIR__ . '/../layouts/header.php';
?>

<section class="banner">
  <h1>Riwayat Pemesanan</h1>
  <div class="banner-stats">
    <div><small>Total Pemesanan</small><b><?= $totalSemuaPesanan ?></b></div>
    <div><small>Total Pengeluaran</small><b><?= e(format_rupiah($totalPengeluaran)) ?></b></div>
  </div>
</section>

<section class="card">
  <form class="toolbar" method="get" action="riwayat.php">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari ID, produk, depot, atau alamat..." aria-label="Cari pesanan">
    <select name="status" aria-label="Filter status">
      <option value="">Semua Status</option>
      <?php foreach ($statusLabels as $sKey => $sLabel): ?>
      <option value="<?= e($sKey) ?>" <?= $statusFilter === $sKey ? 'selected' : '' ?>><?= e($sLabel) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="produk" aria-label="Filter produk">
      <option value="">Semua Produk</option>
      <option value="galon" <?= $produkFilter === 'galon' ? 'selected' : '' ?>>Galon Air</option>
      <option value="gas" <?= $produkFilter === 'gas' ? 'selected' : '' ?>>Gas LPG</option>
    </select>
    <select name="urut" aria-label="Urutkan">
      <option value="baru" <?= $sortOrder === 'baru' ? 'selected' : '' ?>>Terbaru</option>
      <option value="lama" <?= $sortOrder === 'lama' ? 'selected' : '' ?>>Terlama</option>
    </select>
    <button type="submit" class="btn-sm">Filter</button>
    <?php if ($search !== '' || $statusFilter !== '' || $produkFilter !== ''): ?>
    <a class="btn-sm" href="riwayat.php" style="text-decoration:none;">Reset</a>
    <?php endif; ?>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>ID Pesanan</th>
          <th>Tanggal</th>
          <th>Produk</th>
          <th>Alamat</th>
          <th>Total</th>
          <th>Pembayaran</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($rows === []): ?>
        <tr>
          <td colspan="9" style="text-align:center;color:#6b7785;padding:1.5rem;">Tidak ada pesanan yang cocok. Ubah kata kunci atau filter.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($rows as $i => $o): ?>
        <?php
          $pid = (int) $o['id'];
          $items = $itemsMap[$pid] ?? [];
          $stKey = (string) $o['status'];
          $stLabel = $statusLabels[$stKey] ?? $stKey;
          $stClass = order_status_badge($stKey);
        ?>
        <tr>
          <td><?= $pagination['offset'] + $i + 1 ?></td>
          <td><b><?= e(pelanggan_order_code($o)) ?></b></td>
          <td><?= e(format_date_id($o['created_at'])) ?><small><?= e(date('H:i', strtotime((string) $o['created_at']))) ?></small></td>
          <td>
            <?php if ($items === []): ?>
              -
            <?php else: ?>
              <?php foreach ($items as $it): ?>
                <?= e($it['produk']) ?><small><?= e($it['varian']) ?> × <?= (int) $it['jumlah'] ?></small>
              <?php endforeach; ?>
            <?php endif; ?>
          </td>
          <td><?= e($o['alamat_pengiriman']) ?></td>
          <td><?= e(format_rupiah((int) $o['total'])) ?></td>
          <td><?= e($o['metode_pembayaran']) ?><small><?= (int) $o['is_lunas'] === 1 ? 'Lunas' : 'Belum bayar' ?></small></td>
          <td><span class="badge <?= e($stClass) ?>"><?= e($stLabel) ?></span></td>
          <td class="aksi">
            <button type="button" class="btn-sm" data-order-detail-id="<?= $pid ?>">Detail</button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="pager">
    <span>Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pesanan</span>
    <?php if ($pagination['total_pages'] > 1): ?>
    <div>
      <?php if ($pagination['page'] > 1): ?>
      <a class="btn-sm" href="<?= e($buildUrl(['page' => $pagination['page'] - 1])) ?>">‹</a>
      <?php endif; ?>
      <?php for ($pg = 1; $pg <= $pagination['total_pages']; $pg++): ?>
      <a class="btn-sm" style="<?= $pg === $pagination['page'] ? 'font-weight:700;text-decoration:underline;' : '' ?>" href="<?= e($buildUrl(['page' => $pg])) ?>"><?= $pg ?></a>
      <?php endfor; ?>
      <?php if ($pagination['page'] < $pagination['total_pages']): ?>
      <a class="btn-sm" href="<?= e($buildUrl(['page' => $pagination['page'] + 1])) ?>">›</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<dialog id="detail" aria-labelledby="dTitle">
  <h2 id="dTitle">Detail Pesanan</h2>
  <dl id="dBody"></dl>
  <button type="button" class="btn" id="dTutup">Tutup</button>
</dialog>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
