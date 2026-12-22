<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('admin');
// ================================
// TODO BACKEND — Manajemen pesanan admin
// ================================
//
// 1. Ambil pesanan beserta pelanggan dan depot dengan pencarian, filter, dan pagination.
//
// 2. Tambahkan detail pesanan, pesanan_item, status, pembayaran, dan riwayat perubahan.
//
// 3. Batasi perubahan status sesuai aturan operasional dan gunakan endpoint admin khusus.
//
// 4. Ganti seluruh data demo dengan query database.
//
// 5. Catat tindakan admin untuk proses audit.
//
// Pengujian:
//
// 6. Uji pesanan lintas depot, status tidak valid, detail ada/tidak ada, dan akses non-admin.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$orders = [
    [
        'kode' => 'PSN-1042',
        'pelanggan' => 'Budi Santoso',
        'depot' => 'Depot Tirta Sejuk',
        'total' => 58000,
        'pembayaran' => 'COD',
        'status' => 'baru',
        'tanggal' => '14 Mei 2026, 10:20',
        'alamat' => 'Jl. Melati No. 12, Batam Center',
        'item' => '2 Galon Air Mineral',
    ],
    [
        'kode' => 'PSN-1041',
        'pelanggan' => 'Siti Khoiriya',
        'depot' => 'Depot Banyu Lestari',
        'total' => 42000,
        'pembayaran' => 'QRIS',
        'status' => 'diproses',
        'tanggal' => '14 Mei 2026, 09:15',
        'alamat' => 'Perum Bukit Indah Blok C4',
        'item' => '1 Gas Melon 3 kg',
    ],
    [
        'kode' => 'PSN-1040',
        'pelanggan' => 'Andi Pratomo',
        'depot' => 'Depot Sumber Jaya',
        'total' => 96000,
        'pembayaran' => 'COD',
        'status' => 'dalam_perjalanan',
        'tanggal' => '13 Mei 2026, 18:40',
        'alamat' => 'Jl. Pelita Raya No. 7',
        'item' => '2 Galon + 1 Gas',
    ],
    [
        'kode' => 'PSN-1039',
        'pelanggan' => 'Dewi Lestari',
        'depot' => 'Depot Segar Alami',
        'total' => 180000,
        'pembayaran' => 'QRIS',
        'status' => 'selesai',
        'tanggal' => '13 Mei 2026, 17:10',
        'alamat' => 'Ruko Nagoya Mansion, Lt. 2',
        'item' => '8 Gas Melon 3 kg',
    ],
];

$status_labels = [
    'baru' => 'Baru',
    'diproses' => 'Diproses',
    'dalam_perjalanan' => 'Dalam Perjalanan',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];

$pageTitle = 'Pesanan';
$layout = 'admin';
$activeMenu = 'pesanan';
include __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
  <h1>Pesanan</h1>
  <p>Pantau seluruh pesanan yang masuk ke depot terverifikasi.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan pesanan">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-box-seam"></i></span>
    <div><span class="admin-stat-label">Semua Pesanan</span><strong class="admin-stat-value">224</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-hourglass-split"></i></span>
    <div><span class="admin-stat-label">Pesanan Baru</span><strong class="admin-stat-value">18</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-truck"></i></span>
    <div><span class="admin-stat-label">Dalam Perjalanan</span><strong class="admin-stat-value">34</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-check-circle"></i></span>
    <div><span class="admin-stat-label">Pesanan Selesai</span><strong class="admin-stat-value">172</strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Semua Pesanan</h2>
      <p>Halaman ini hanya menampilkan data; perubahan status dilakukan oleh pemilik depot.</p>
    </div>
    <span class="admin-count" id="adminCountText">Menampilkan 4 dari 4 pesanan</span>
  </div>

  <div class="admin-toolbar">
    <label class="admin-search">
      <span class="visually-hidden">Cari pesanan</span>
      <input class="form-control" id="adminSearch" type="search" placeholder="Cari kode, pelanggan, atau depot..." autocomplete="off">
    </label>
    <select class="form-select" id="adminFilter" data-filter-field="status" aria-label="Filter status pesanan">
      <option value="semua">Semua Status</option>
      <?php foreach ($status_labels as $status => $label): ?>
      <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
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
      <tbody id="adminRows">
        <?php foreach ($orders as $order): ?>
        <?php
          $search_text = mb_strtolower($order['kode'] . ' ' . $order['pelanggan'] . ' ' . $order['depot']);
          $detail_json = json_encode($order, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
          $status_class = [
              'baru' => 'pending',
              'diproses' => 'process',
              'dalam_perjalanan' => 'delivery',
              'selesai' => 'done',
              'dibatalkan' => 'cancelled',
          ][$order['status']];
        ?>
        <tr data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8') ?>"
            data-status="<?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?>">
          <td><strong><?= htmlspecialchars($order['kode'], ENT_QUOTES, 'UTF-8') ?></strong></td>
          <td><?= htmlspecialchars($order['pelanggan'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($order['depot'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars('Rp ' . number_format($order['total'], 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($order['pembayaran'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><span class="admin-status <?= $status_class ?>"><?= htmlspecialchars($status_labels[$order['status']], ENT_QUOTES, 'UTF-8') ?></span></td>
          <td><?= htmlspecialchars($order['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <button class="btn btn-sm btn-outline-primary admin-action-button" type="button"
                    data-order-detail data-detail="<?= htmlspecialchars($detail_json, ENT_QUOTES, 'UTF-8') ?>">
              Detail
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p class="admin-empty" id="adminEmpty" hidden>Tidak ada pesanan yang cocok.</p>
</section>

<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="orderDetailTitle">Detail Pesanan</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <dl class="admin-detail-grid">
          <dt>Kode</dt><dd id="orderDetailCode"></dd>
          <dt>Pelanggan</dt><dd id="orderDetailCustomer"></dd>
          <dt>Depot</dt><dd id="orderDetailDepot"></dd>
          <dt>Alamat</dt><dd id="orderDetailAddress"></dd>
          <dt>Item</dt><dd id="orderDetailItem"></dd>
          <dt>Total</dt><dd id="orderDetailTotal"></dd>
          <dt>Pembayaran</dt><dd id="orderDetailPayment"></dd>
          <dt>Status</dt><dd id="orderDetailStatus"></dd>
          <dt>Tanggal</dt><dd id="orderDetailDate"></dd>
        </dl>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
