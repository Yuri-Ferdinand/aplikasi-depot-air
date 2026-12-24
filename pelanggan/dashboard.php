<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

// 1. Statistik pesanan pelanggan
$stmt = mysqli_prepare(
    $conn,
    'SELECT
        SUM(CASE WHEN status IN ("disiapkan", "baru", "diterima", "diproses", "dalam_perjalanan", "dikirim") THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS selesai,
        SUM(CASE WHEN status = "dibatalkan" THEN 1 ELSE 0 END) AS dibatalkan,
        SUM(CASE WHEN status <> "dibatalkan" AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) THEN total ELSE 0 END) AS pengeluaran_bulan_ini
     FROM pesanan
     WHERE pelanggan_id = ?'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
mysqli_stmt_close($stmt);

$stats = [
    'aktif' => (int) ($sRow['aktif'] ?? 0),
    'selesai' => (int) ($sRow['selesai'] ?? 0),
    'dibatalkan' => (int) ($sRow['dibatalkan'] ?? 0),
    'pengeluaran' => (int) ($sRow['pengeluaran_bulan_ini'] ?? 0),
];

// 2. Pesanan aktif terbaru
$stmt = mysqli_prepare(
    $conn,
    'SELECT id, kode_pesanan, nama_depot, status, total, created_at
     FROM pesanan
     WHERE pelanggan_id = ? AND status IN ("disiapkan", "baru", "diterima", "diproses", "dalam_perjalanan", "dikirim")
     ORDER BY created_at DESC, id DESC
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$activeOrder = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
mysqli_stmt_close($stmt);

// 3. 5 pesanan terakhir
$stmt = mysqli_prepare(
    $conn,
    'SELECT id, kode_pesanan, nama_depot, total, status, created_at
     FROM pesanan
     WHERE pelanggan_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 5'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$recentRows = [];
$recentIds = [];
while ($r = mysqli_fetch_assoc($res)) {
    $recentRows[] = $r;
    $recentIds[] = (int) $r['id'];
}
mysqli_stmt_close($stmt);

$itemsMap = pelanggan_items_by_order($conn, $recentIds);
$statusLabels = order_status_labels();
$recentOrders = [];
foreach ($recentRows as $r) {
    $pid = (int) $r['id'];
    $items = $itemsMap[$pid] ?? [];
    $ringkas = implode(' + ', array_map(static fn(array $it): string => $it['jumlah'] . ' ' . $it['varian'], $items));
    $recentOrders[] = [
        'kode' => pelanggan_order_code($r),
        'depot' => (string) $r['nama_depot'],
        'produk' => $ringkas !== '' ? $ringkas : '-',
        'total' => (int) $r['total'],
        'status_key' => (string) $r['status'],
        'status' => $statusLabels[$r['status']] ?? (string) $r['status'],
        'tanggal' => format_date_id($r['created_at']),
    ];
}

// 4. Depot langganan / favorit
$savedDepot = pelanggan_saved_depot($conn, $userId);

// 5. Pengingat stok
$stmt = mysqli_prepare(
    $conn,
    'SELECT jenis, nama_item, jumlah, frekuensi_hari, pemakaian_harian, sisa_stok, mode
     FROM pengingat
     WHERE pelanggan_id = ? AND jenis IN ("galon", "gas")
     ORDER BY jenis ASC'
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$pRes = mysqli_stmt_get_result($stmt);
$remindersByType = [];
while ($pr = mysqli_fetch_assoc($pRes)) {
    $remindersByType[$pr['jenis']] = $pr;
}
mysqli_stmt_close($stmt);

// 6. Pemberitahuan terbaru (gabungan riwayat status pesanan & riwayat pengingat)
$notifications = [];
$nStmt = mysqli_prepare(
    $conn,
    'SELECT p.kode_pesanan, p.id AS pesanan_id, h.status_baru, h.catatan, h.created_at
     FROM pesanan_riwayat_status h
     INNER JOIN pesanan p ON p.id = h.pesanan_id
     WHERE p.pelanggan_id = ?
     ORDER BY h.created_at DESC, h.id DESC
     LIMIT 3'
);
mysqli_stmt_bind_param($nStmt, 'i', $userId);
mysqli_stmt_execute($nStmt);
$nRes = mysqli_stmt_get_result($nStmt);
while ($nr = mysqli_fetch_assoc($nRes)) {
    $code = !empty($nr['kode_pesanan']) ? $nr['kode_pesanan'] : 'WP-' . str_pad((string) $nr['pesanan_id'], 5, '0', STR_PAD_LEFT);
    $stLabel = $statusLabels[$nr['status_baru']] ?? (string) $nr['status_baru'];
    $notifications[] = [
        'tipe' => 'Pesanan',
        'pesan' => 'Pesanan ' . $code . ': ' . $stLabel . '.',
        'waktu' => format_date_id($nr['created_at'], true),
        'ts' => strtotime((string) $nr['created_at']) ?: 0,
    ];
}
mysqli_stmt_close($nStmt);

$rnStmt = mysqli_prepare(
    $conn,
    'SELECT jenis, saluran, status, created_at FROM pengingat_riwayat WHERE pelanggan_id = ? ORDER BY created_at DESC LIMIT 2'
);
mysqli_stmt_bind_param($rnStmt, 'i', $userId);
mysqli_stmt_execute($rnStmt);
$rnRes = mysqli_stmt_get_result($rnStmt);
while ($rnr = mysqli_fetch_assoc($rnRes)) {
    $notifications[] = [
        'tipe' => 'Pengingat',
        'pesan' => 'Pengingat ' . $rnr['jenis'] . ' (' . $rnr['saluran'] . ') — ' . $rnr['status'] . '.',
        'waktu' => format_date_id($rnr['created_at'], true),
        'ts' => strtotime((string) $rnr['created_at']) ?: 0,
    ];
}
mysqli_stmt_close($rnStmt);

usort($notifications, static fn(array $a, array $b): int => $b['ts'] <=> $a['ts']);
$notifications = array_slice($notifications, 0, 4);

$activeStep = 1;
if ($activeOrder !== null) {
    $activeStep = match ($activeOrder['status']) {
        'diproses' => 2,
        'dalam_perjalanan', 'dikirim' => 3,
        'selesai' => 4,
        default => 1,
    };
}

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$layout = 'pelanggan';
$footerScripts = [APP_BASE_URL . '/assets/js/auth.js'];
include __DIR__ . '/../layouts/header.php';
?>

<section class="customer-dashboard-banner">
  <div>
    <span>Selamat datang kembali</span>
    <h1><?= e($user['nama']) ?></h1>
    <p>Apa yang ingin Anda pesan hari ini?</p>
  </div>
  <a class="btn" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Pesan Sekarang</a>
</section>

<section class="customer-stat-grid" aria-label="Ringkasan pesanan">
  <article class="customer-stat-card">
    <span class="customer-stat-icon blue" aria-hidden="true">⌁</span>
    <div>
      <small>Pesanan Aktif</small>
      <b><?= $stats['aktif'] ?></b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon green" aria-hidden="true">✓</span>
    <div>
      <small>Pesanan Selesai</small>
      <b><?= $stats['selesai'] ?></b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon red" aria-hidden="true">×</span>
    <div>
      <small>Dibatalkan</small>
      <b><?= $stats['dibatalkan'] ?></b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon orange" aria-hidden="true">Rp</span>
    <div>
      <small>Pengeluaran Bulan Ini</small>
      <b><?= e(format_rupiah($stats['pengeluaran'])) ?></b>
    </div>
  </article>
</section>

<section class="customer-dashboard-grid">
  <article class="card active-order-card">
    <div class="dashboard-card-heading">
      <div>
        <span class="dashboard-eyebrow">Pesanan aktif</span>
        <h2>Pesanan Terbaru</h2>
      </div>
      <a href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat semua</a>
    </div>

    <?php if ($activeOrder === null): ?>
    <p class="note" style="margin:1rem 0;">Belum ada pesanan yang sedang berjalan.</p>
    <div class="active-order-footer">
      <div><small>Siap memesan?</small><b>Pilih depot terdekat atau langganan</b></div>
      <a class="btn-out" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Mulai Pesan</a>
    </div>
    <?php else: ?>
    <div class="active-order-summary">
      <div>
        <small>Kode pesanan</small>
        <b><?= e(pelanggan_order_code($activeOrder)) ?></b>
      </div>
      <div>
        <small>Depot</small>
        <b><?= e($activeOrder['nama_depot']) ?></b>
      </div>
      <span class="badge <?= e(order_status_badge((string) $activeOrder['status'])) ?>">
        <?= e($statusLabels[$activeOrder['status']] ?? (string) $activeOrder['status']) ?>
      </span>
    </div>

    <ol class="order-progress" aria-label="Progres pesanan">
      <li class="<?= $activeStep > 1 ? 'done' : 'active' ?>"><span><?= $activeStep > 1 ? '✓' : '1' ?></span><b>Pesanan dibuat</b></li>
      <li class="<?= $activeStep > 2 ? 'done' : ($activeStep === 2 ? 'active' : '') ?>"><span><?= $activeStep > 2 ? '✓' : '2' ?></span><b>Sedang diproses</b></li>
      <li class="<?= $activeStep > 3 ? 'done' : ($activeStep === 3 ? 'active' : '') ?>"><span><?= $activeStep > 3 ? '✓' : '3' ?></span><b>Dikirim</b></li>
      <li class="<?= $activeStep === 4 ? 'done' : '' ?>"><span>4</span><b>Selesai</b></li>
    </ol>

    <div class="active-order-footer">
      <div>
        <small>Tanggal pesan</small>
        <b><?= e(format_date_id($activeOrder['created_at'], true)) ?></b>
      </div>
      <a class="btn-out" href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat Detail</a>
    </div>
    <?php endif; ?>
  </article>

  <article class="card favorite-depot-card">
    <div class="dashboard-card-heading">
      <div>
        <span class="dashboard-eyebrow">Depot langganan</span>
        <h2>Depot Favorit</h2>
      </div>
    </div>

    <?php if ($savedDepot === null): ?>
    <div class="favorite-depot-icon" aria-hidden="true">💧</div>
    <h3>Belum Ada Depot Langganan</h3>
    <p>Simpan depot langganan Anda agar pemesanan berikutnya lebih cepat.</p>
    <a class="btn" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Atur Depot Langganan</a>
    <?php else: ?>
    <?php $isRegistered = $savedDepot['depot_id'] !== null && ($savedDepot['status_verifikasi'] ?? '') === 'disetujui'; ?>
    <div class="favorite-depot-icon" aria-hidden="true">💧</div>
    <h3><?= e($savedDepot['nama_depot']) ?></h3>
    <p><?= e($savedDepot['depot_alamat'] ?: $savedDepot['nomor_whatsapp']) ?></p>
    <span class="badge <?= $isRegistered ? 'ok' : 'info' ?>">
      <?= $isRegistered ? 'Terdaftar di Hydro Flow' : 'Depot Langganan Manual' ?>
    </span>
    <a class="btn" href="<?= e(APP_BASE_URL . '/pelanggan/pesan.php?depot=langganan') ?>">Pesan dari Depot Ini</a>
    <?php endif; ?>
  </article>
</section>

<section class="customer-dashboard-grid dashboard-grid-bottom">
  <article class="card recent-order-card">
    <div class="dashboard-card-heading">
      <div>
        <span class="dashboard-eyebrow">Aktivitas terbaru</span>
        <h2>Pesanan Terakhir</h2>
      </div>
      <a href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat riwayat</a>
    </div>

    <div class="table-wrap dashboard-order-table">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Depot</th>
            <th>Produk</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recentOrders === []): ?>
          <tr>
            <td colspan="5" style="text-align:center;color:#6b7785;padding:1.25rem;">Belum ada riwayat pesanan.</td>
          </tr>
          <?php else: ?>
          <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td><b><?= e($order['kode']) ?></b><small><?= e($order['tanggal']) ?></small></td>
            <td><?= e($order['depot']) ?></td>
            <td><?= e($order['produk']) ?></td>
            <td><?= e(format_rupiah($order['total'])) ?></td>
            <td><span class="badge <?= e(order_status_badge($order['status_key'])) ?>"><?= e($order['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </article>

  <div class="dashboard-side-stack">
    <article class="card stock-summary-card">
      <div class="dashboard-card-heading">
        <div>
          <span class="dashboard-eyebrow">Kebutuhan Anda</span>
          <h2>Pengingat Stok</h2>
        </div>
        <a href="<?= e(APP_BASE_URL . '/pelanggan/pengingat.php') ?>">Atur</a>
      </div>

      <?php $galonRem = $remindersByType['galon'] ?? null; ?>
      <div class="dashboard-stock-row">
        <span class="dashboard-stock-icon" aria-hidden="true">💧</span>
        <div>
          <b>Air Galon</b>
          <?php if ($galonRem !== null): ?>
          <small>Mode <?= e($galonRem['mode'] === 'auto' ? 'Otomatis' : 'Manual') ?> · setiap <?= (int) $galonRem['frekuensi_hari'] ?> hari</small>
          <?php else: ?>
          <small>Belum diatur</small>
          <?php endif; ?>
        </div>
        <b><?= $galonRem !== null ? (int) $galonRem['jumlah'] . ' gln' : '-' ?></b>
      </div>

      <?php $gasRem = $remindersByType['gas'] ?? null; ?>
      <div class="dashboard-stock-row">
        <span class="dashboard-stock-icon gas" aria-hidden="true">♨</span>
        <div>
          <b>Gas LPG</b>
          <?php if ($gasRem !== null): ?>
          <small>Mode <?= e($gasRem['mode'] === 'auto' ? 'Otomatis' : 'Manual') ?> · setiap <?= (int) $gasRem['frekuensi_hari'] ?> hari</small>
          <?php else: ?>
          <small>Belum diatur</small>
          <?php endif; ?>
        </div>
        <b><?= $gasRem !== null ? (int) $gasRem['jumlah'] . ' tbg' : '-' ?></b>
      </div>
    </article>

    <article class="card notification-summary-card">
      <div class="dashboard-card-heading">
        <div>
          <span class="dashboard-eyebrow">Pemberitahuan</span>
          <h2>Aktivitas</h2>
        </div>
      </div>
      <?php if ($notifications === []): ?>
      <p class="note" style="margin:0.5rem 0 0;">Belum ada pemberitahuan terbaru.</p>
      <?php else: ?>
      <ul class="notification-list">
        <?php foreach ($notifications as $notification): ?>
        <li>
          <span><?= e($notification['tipe']) ?></span>
          <p><?= e($notification['pesan']) ?></p>
          <small><?= e($notification['waktu']) ?></small>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </article>
  </div>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
