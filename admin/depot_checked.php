<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('admin');
// ================================
// TODO BACKEND — Pemeriksaan depot terdaftar
// ================================
//
// 1. Ambil seluruh depots beserta owner, status verifikasi, status operasional, produk, dan koordinat.
//
// 2. Tambahkan pencarian, filter status, pagination, detail, dan perubahan status operasional.
//
// 3. Pisahkan data verifikasi admin dari status buka/tutup depot.
//
// 4. Jangan mengubah status verifikasi berdasarkan status operasional.
//
// Pengujian:
//
// 5. Uji depot menunggu, buka/tutup, tanpa produk, koordinat kosong, dan akses non-admin.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$verified_depots = [
    [
        'id' => 'DEP-012',
        'tanggal' => '14 Mei 2026',
        'nama' => 'Depot Tirta Sejuk',
        'pemilik' => 'Ibu Dewi Lestari',
        'status' => 'aktif',
        'filter' => 'aktif baru',
        'wilayah' => 'Sukajadi, Batam',
        'layanan' => 'Galon & Gas',
        'alamat' => 'Jl. Sudirman No. 12, Sukajadi, Batam',
        'telepon' => '6281234567890',
        'deskripsi' => 'Depot isi ulang galon dan gas dengan layanan antar area Batam Center.',
        'catatan' => 'Pengajuan telah diverifikasi.',
        'produk' => [
            ['nama' => 'Aqua (19L)', 'harga' => 18000],
            ['nama' => 'Gas Melon 3 kg', 'harga' => 22000],
        ],
    ],
    [
        'id' => 'DEP-011',
        'tanggal' => '12 Mei 2026',
        'nama' => 'Depot Banyu Lestari',
        'pemilik' => 'Rahmat Hidayat',
        'status' => 'aktif',
        'filter' => 'aktif',
        'wilayah' => 'Batam Kota',
        'layanan' => 'Galon',
        'alamat' => 'Jl. Gajah Mada No. 8, Batam Kota',
        'telepon' => '6281287654321',
        'deskripsi' => 'Layanan isi ulang galon air mineral untuk pelanggan sekitar Batam Kota.',
        'catatan' => '',
        'produk' => [
            ['nama' => 'Le Minerale (19L)', 'harga' => 18000],
        ],
    ],
    [
        'id' => 'DEP-010',
        'tanggal' => '09 Mei 2026',
        'nama' => 'Depot Sumber Jaya',
        'pemilik' => 'Pak Anton Wijaya',
        'status' => 'tutup',
        'filter' => 'tutup',
        'wilayah' => 'Sekupang, Batam',
        'layanan' => 'Galon & Gas',
        'alamat' => 'Jl. Raya Sekupang No. 44',
        'telepon' => '6281211112233',
        'deskripsi' => 'Depot isi ulang dengan layanan antar untuk wilayah Sekupang.',
        'catatan' => 'Tutup sementara untuk perawatan fasilitas.',
        'produk' => [
            ['nama' => 'Aqua (19L)', 'harga' => 19000],
            ['nama' => 'Bright Gas 12 kg', 'harga' => 200000],
        ],
    ],
    [
        'id' => 'DEP-009',
        'tanggal' => '04 Mei 2026',
        'nama' => 'Depot Segar Alami',
        'pemilik' => 'Ibu Rina Kartika',
        'status' => 'aktif',
        'filter' => 'aktif',
        'wilayah' => 'Lubuk Baja, Batam',
        'layanan' => 'Gas',
        'alamat' => 'Jl. Pahlawan No. 21, Lubuk Baja',
        'telepon' => '6281299988877',
        'deskripsi' => 'Penyedia gas LPG untuk pelanggan di sekitar Lubuk Baja.',
        'catatan' => '',
        'produk' => [
            ['nama' => 'Gas Melon 3 kg', 'harga' => 22000],
        ],
    ],
];

$pageTitle = 'Depot Terverifikasi';
$layout = 'admin';
$activeMenu = 'depot-terverifikasi';
include __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
  <h1>Depot Terverifikasi</h1>
  <p>Pantau depot yang telah disetujui dan status operasionalnya.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan depot terverifikasi">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-shop"></i></span>
    <div><span class="admin-stat-label">Depot Disetujui</span><strong class="admin-stat-value">12</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-check-circle"></i></span>
    <div><span class="admin-stat-label">Depot Beroperasi</span><strong class="admin-stat-value">8</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-calendar-check"></i></span>
    <div><span class="admin-stat-label">Disetujui Bulan Ini</span><strong class="admin-stat-value">2</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-box-seam"></i></span>
    <div><span class="admin-stat-label">Pesanan Hari Ini</span><strong class="admin-stat-value">38</strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Depot Terverifikasi</h2>
      <p>Klik baris untuk melihat detail depot dan produk.</p>
    </div>
    <span class="admin-count" id="adminCountText">Menampilkan 4 dari 4 depot</span>
  </div>

  <div class="admin-toolbar">
    <label class="admin-search">
      <span class="visually-hidden">Cari depot terverifikasi</span>
      <input class="form-control" id="adminSearch" type="search" placeholder="Cari nama depot, pemilik, atau wilayah..." autocomplete="off">
    </label>
  </div>

  <div class="admin-filter-chips" aria-label="Filter depot">
    <button class="admin-filter-chip active" type="button" data-admin-filter="semua">Semua <span>4</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="aktif">Aktif <span>3</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="baru">Baru Disetujui <span>1</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="tutup">Tutup Sementara <span>1</span></button>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
      <thead>
        <tr>
          <th>Tgl Approve</th>
          <th>Nama Depot</th>
          <th>Pemilik</th>
          <th>Status</th>
          <th>Wilayah &amp; Layanan</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="adminRows">
        <?php foreach ($verified_depots as $depot): ?>
        <?php
          $search_text = mb_strtolower($depot['nama'] . ' ' . $depot['pemilik'] . ' ' . $depot['wilayah']);
          $detail_json = json_encode($depot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
        <tr data-filter="<?= htmlspecialchars($depot['filter'], ENT_QUOTES, 'UTF-8') ?>"
            data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8') ?>">
          <td><?= htmlspecialchars($depot['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><strong><?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?></strong></td>
          <td><?= htmlspecialchars($depot['pemilik'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <span class="admin-status <?= $depot['status'] === 'aktif' ? 'active' : 'process' ?>">
              <?= $depot['status'] === 'aktif' ? 'Aktif' : 'Tutup Sementara' ?>
            </span>
          </td>
          <td>
            <?= htmlspecialchars($depot['wilayah'], ENT_QUOTES, 'UTF-8') ?><br>
            <small class="text-muted"><?= htmlspecialchars($depot['layanan'], ENT_QUOTES, 'UTF-8') ?></small>
          </td>
          <td>
            <button class="btn btn-sm btn-outline-primary admin-action-button" type="button"
                    data-depot-detail data-detail="<?= htmlspecialchars($detail_json, ENT_QUOTES, 'UTF-8') ?>">
              Detail
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p class="admin-empty" id="adminEmpty" hidden>Tidak ada depot yang cocok.</p>
</section>

<div class="modal fade" id="depotDetailModal" tabindex="-1" aria-labelledby="depotDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="depotDetailTitle">Detail Depot</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-4">
          <div class="col-md-4">
            <div class="admin-modal-photo"><i class="bi bi-shop"></i></div>
          </div>
          <div class="col-md-8">
            <dl class="admin-detail-grid">
              <dt>Nama depot</dt><dd id="depotDetailName"></dd>
              <dt>Pemilik</dt><dd id="depotDetailOwner"></dd>
              <dt>Alamat</dt><dd id="depotDetailAddress"></dd>
              <dt>Telepon</dt><dd id="depotDetailPhone"></dd>
              <dt>Deskripsi</dt><dd id="depotDetailDescription"></dd>
              <dt>Catatan admin</dt><dd id="depotDetailNote"></dd>
            </dl>
          </div>
        </div>
        <h3 class="fs-6 mt-4 mb-2">Produk &amp; Harga</h3>
        <ul class="admin-product-list" id="depotDetailProducts"></ul>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
