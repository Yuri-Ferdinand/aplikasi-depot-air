<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Dashboard pelanggan
// ================================
//
// 1. Ambil profil users berdasarkan session user_id.
//
// 2. Hitung pesanan aktif, selesai, dibatalkan, pengeluaran bulanan, dan pesanan terbaru.
//
// 3. Ambil depot langganan, pengingat stok, dan pemberitahuan dari database.
//
// 4. Ganti seluruh $recentOrders, $notifications, jumlah statis, dan nama demo.
//
// Pengujian:
//
// 5. Uji pelanggan tanpa pesanan, pesanan lintas bulan, depot kosong, dan pengingat kosong.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$layout = 'pelanggan';

$recentOrders = [
    [
        'kode' => 'WP-10007',
        'depot' => 'Depot Air Segar',
        'produk' => '2 Galon + 1 Gas',
        'total' => 58000,
        'status' => 'Diproses',
        'tanggal' => '17 Des 2026',
    ],
    [
        'kode' => 'WP-10006',
        'depot' => 'Depot Tirta Murni',
        'produk' => '3 Gas LPG',
        'total' => 66000,
        'status' => 'Dikirim',
        'tanggal' => '15 Des 2026',
    ],
    [
        'kode' => 'WP-10005',
        'depot' => 'Depot Air Segar',
        'produk' => '2 Galon Air',
        'total' => 36000,
        'status' => 'Selesai',
        'tanggal' => '12 Des 2026',
    ],
];

$notifications = [
    ['tipe' => 'Pesanan', 'pesan' => 'Pesanan WP-10007 sedang diproses depot.', 'waktu' => '10 menit lalu'],
    ['tipe' => 'Pengingat', 'pesan' => 'Stok air galon diperkirakan habis dalam 2 hari.', 'waktu' => '2 jam lalu'],
    ['tipe' => 'Pesanan', 'pesan' => 'Pesanan WP-10006 sedang dalam perjalanan.', 'waktu' => 'Kemarin'],
];

include __DIR__ . '/../layouts/header.php';
?>

<section class="customer-dashboard-banner">
  <div>
    <span>Selamat datang kembali</span>
    <h1>Raihan Nawawi</h1>
    <p>Apa yang ingin Anda pesan hari ini?</p>
  </div>
  <a class="btn" href="/aplikasi-depot-air/pelanggan/pemesanan.php">Pesan Sekarang</a>
</section>

<section class="customer-stat-grid" aria-label="Ringkasan pesanan">
  <article class="customer-stat-card">
    <span class="customer-stat-icon blue" aria-hidden="true">⌁</span>
    <div>
      <small>Pesanan Aktif</small>
      <b>2</b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon green" aria-hidden="true">✓</span>
    <div>
      <small>Pesanan Selesai</small>
      <b>12</b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon red" aria-hidden="true">×</span>
    <div>
      <small>Dibatalkan</small>
      <b>1</b>
    </div>
  </article>
  <article class="customer-stat-card">
    <span class="customer-stat-icon orange" aria-hidden="true">Rp</span>
    <div>
      <small>Pengeluaran Bulan Ini</small>
      <b>Rp254.000</b>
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
      <a href="/aplikasi-depot-air/pelanggan/riwayat.php">Lihat semua</a>
    </div>

    <div class="active-order-summary">
      <div>
        <small>Kode pesanan</small>
        <b>WP-10007</b>
      </div>
      <div>
        <small>Depot</small>
        <b>Depot Air Segar</b>
      </div>
      <span class="badge warn">Diproses</span>
    </div>

    <ol class="order-progress" aria-label="Progres pesanan">
      <li class="done"><span>✓</span><b>Pesanan dibuat</b></li>
      <li class="active"><span>2</span><b>Sedang diproses</b></li>
      <li><span>3</span><b>Dikirim</b></li>
      <li><span>4</span><b>Selesai</b></li>
    </ol>

    <div class="active-order-footer">
      <div>
        <small>Estimasi</small>
        <b>30–60 menit</b>
      </div>
      <a class="btn-out" href="/aplikasi-depot-air/pelanggan/riwayat.php">Lihat Detail</a>
    </div>
  </article>

  <article class="card favorite-depot-card">
    <div class="dashboard-card-heading">
      <div>
        <span class="dashboard-eyebrow">Depot langganan</span>
        <h2>Depot Favorit</h2>
      </div>
    </div>

    <div class="favorite-depot-icon" aria-hidden="true">💧</div>
    <h3>Depot Air Segar</h3>
    <p>Jl. Pelita Batam Centre Blok A2</p>
    <span class="badge ok">Terdaftar di Hydro Flow</span>

    <a class="btn" href="/aplikasi-depot-air/pelanggan/pemesanan.php?mode=langganan">Pesan dari Depot Ini</a>
  </article>
</section>

<section class="customer-dashboard-grid dashboard-grid-bottom">
  <article class="card recent-order-card">
    <div class="dashboard-card-heading">
      <div>
        <span class="dashboard-eyebrow">Aktivitas terbaru</span>
        <h2>Pesanan Terakhir</h2>
      </div>
      <a href="/aplikasi-depot-air/pelanggan/riwayat.php">Lihat riwayat</a>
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
          <?php foreach ($recentOrders as $order): ?>
          <?php
            $statusClass = match ($order['status']) {
                'Selesai' => 'ok',
                'Dibatalkan' => 'bad',
                'Diproses' => 'warn',
                default => 'info',
            };
          ?>
          <tr>
            <td><b><?= htmlspecialchars($order['kode'], ENT_QUOTES, 'UTF-8') ?></b><small><?= htmlspecialchars($order['tanggal'], ENT_QUOTES, 'UTF-8') ?></small></td>
            <td><?= htmlspecialchars($order['depot'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($order['produk'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars('Rp ' . number_format($order['total'], 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?></td>
            <td><span class="badge <?= $statusClass ?>"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
          </tr>
          <?php endforeach; ?>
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
        <a href="/aplikasi-depot-air/pelanggan/pengingat.php">Atur</a>
      </div>

      <div class="dashboard-stock-row">
        <span class="dashboard-stock-icon" aria-hidden="true">💧</span>
        <div>
          <b>Air Galon</b>
          <small>Estimasi habis dalam 2 hari</small>
        </div>
        <b>35%</b>
      </div>

      <div class="dashboard-stock-row">
        <span class="dashboard-stock-icon gas" aria-hidden="true">♨</span>
        <div>
          <b>Gas LPG</b>
          <small>Belum cukup data otomatis</small>
        </div>
        <b>15%</b>
      </div>
    </article>

    <article class="card notification-summary-card">
      <div class="dashboard-card-heading">
        <div>
          <span class="dashboard-eyebrow">Pemberitahuan</span>
          <h2>Aktivitas</h2>
        </div>
      </div>
      <ul class="notification-list">
        <?php foreach ($notifications as $notification): ?>
        <li>
          <span><?= htmlspecialchars($notification['tipe'], ENT_QUOTES, 'UTF-8') ?></span>
          <p><?= htmlspecialchars($notification['pesan'], ENT_QUOTES, 'UTF-8') ?></p>
          <small><?= htmlspecialchars($notification['waktu'], ENT_QUOTES, 'UTF-8') ?></small>
        </li>
        <?php endforeach; ?>
      </ul>
    </article>
  </div>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
