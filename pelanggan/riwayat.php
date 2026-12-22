<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Riwayat pesanan pelanggan
// ================================
//
// 1. Buat GET /api/pesanan-saya dengan filter pencarian, status, produk, dan pagination.
//
// 2. Ambil pesanan dan pesanan_item milik session user_id dari tabel database.
//
// 3. Batasi detail pesanan agar pelanggan tidak dapat membaca pesanan milik pengguna lain.
//
// 4. Gunakan status backend yang jelas dan jangan menampilkan "Terkirim" untuk status "disiapkan".
//
// Pengujian:
//
// 5. Uji filter kosong, pagination, data milik sendiri, dan percobaan akses pesanan orang lain.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
// Data demo riwayat pemesanan (frontend preview)
$pesanan = [
    [
        'id'       => 'WP-10007',
        'tanggal'  => '1 Desember 2026',
        'waktu'    => '07:45',
        'ts'       => 1796111100,
        'items'    => [
            ['produk' => 'Galon Air', 'varian' => 'Aqua (19L)',               'jumlah' => 2],
            ['produk' => 'Gas LPG',   'varian' => 'Gas Melon 3 kg (Subsidi)', 'jumlah' => 1],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Air Segar',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 58000,
        'bayar'    => 'Transfer',
        'lunas'    => false,
        'status'   => 'Diproses',
    ],
    [
        'id'       => 'WP-10006',
        'tanggal'  => '30 November 2026',
        'waktu'    => '14:30',
        'ts'       => 1796049000,
        'items'    => [
            ['produk' => 'Gas LPG', 'varian' => 'Gas Melon 3 kg (Subsidi)', 'jumlah' => 3],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Tirta Murni',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 66000,
        'bayar'    => 'Transfer',
        'lunas'    => true,
        'status'   => 'Dikirim',
    ],
    [
        'id'       => 'WP-10005',
        'tanggal'  => '28 November 2026',
        'waktu'    => '09:15',
        'ts'       => 1795857300,
        'items'    => [
            ['produk' => 'Galon Air', 'varian' => 'Aqua (19L)', 'jumlah' => 2],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Air Segar',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 36000,
        'bayar'    => 'Tunai',
        'lunas'    => true,
        'status'   => 'Selesai',
    ],
    [
        'id'       => 'WP-10004',
        'tanggal'  => '26 November 2026',
        'waktu'    => '13:10',
        'ts'       => 1795698600,
        'items'    => [
            ['produk' => 'Galon Air', 'varian' => 'Aqua (19L)', 'jumlah' => 1],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Aqua Jaya',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 18000,
        'bayar'    => 'Transfer',
        'lunas'    => false,
        'status'   => 'Dibatalkan',
    ],
    [
        'id'       => 'WP-10002',
        'tanggal'  => '23 November 2026',
        'waktu'    => '16:40',
        'ts'       => 1795452000,
        'items'    => [
            ['produk' => 'Galon Air', 'varian' => 'Le Minerale (19L)', 'jumlah' => 3],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Air Segar',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 54000,
        'bayar'    => 'QRIS',
        'lunas'    => true,
        'status'   => 'Selesai',
    ],
    [
        'id'       => 'WP-10003',
        'tanggal'  => '19 November 2026',
        'waktu'    => '08:20',
        'ts'       => 1795076400,
        'items'    => [
            ['produk' => 'Gas LPG', 'varian' => 'Gas Melon 3 kg (Subsidi)', 'jumlah' => 1],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Tirta Murni',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 22000,
        'bayar'    => 'Tunai',
        'lunas'    => true,
        'status'   => 'Selesai',
    ],
    [
        'id'       => 'WP-10001',
        'tanggal'  => '16 November 2026',
        'waktu'    => '10:05',
        'ts'       => 1794823500,
        'items'    => [
            ['produk' => 'Galon Air', 'varian' => 'Aqua (19L)', 'jumlah' => 1],
        ],
        'penerima' => 'Raihan Nawawi',
        'depot'    => 'Depot Air Segar',
        'alamat'   => 'Perumahan Citra Indah Blok B No. 12, Batam Center',
        'total'    => 18000,
        'bayar'    => 'Tunai',
        'lunas'    => true,
        'status'   => 'Selesai',
    ],
];

$badge_kelas = [
    'Selesai'    => 'ok',
    'Dikirim'    => 'info',
    'Diproses'   => 'warn',
    'Dibatalkan' => 'bad',
];

$pageTitle  = 'Riwayat Pemesanan';
$activeMenu = 'riwayat';
$layout     = 'pelanggan';
include __DIR__ . '/../layouts/header.php';
?>

<section class="banner">
  <h1>Riwayat Pemesanan</h1>
  <div class="banner-stats">
    <div><small>Total Pemesanan</small><b><?= count($pesanan) ?></b></div>
    <div><small>Total Pengeluaran</small><b><?= htmlspecialchars('Rp ' . number_format(254000, 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?></b></div>
  </div>
</section>

<section class="card">
  <div class="toolbar">
    <input type="search" id="cari" placeholder="Cari ID, produk, atau alamat..." aria-label="Cari pesanan">
    <select id="fStatus" aria-label="Filter status">
      <option value="">Semua Status</option>
      <?php foreach (['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $s): ?>
        <option><?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?></option>
      <?php endforeach; ?>
    </select>
    <select id="fProduk" aria-label="Filter produk">
      <option value="">Semua Produk</option>
      <?php foreach (['Galon Air', 'Gas LPG'] as $p): ?>
        <option><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></option>
      <?php endforeach; ?>
    </select>
    <select id="fUrut" aria-label="Urutkan">
      <option value="baru">Terbaru</option>
      <option value="lama">Terlama</option>
    </select>
  </div>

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
      <tbody id="rows">
        <?php foreach ($pesanan as $i => $o):
          $ringkas = implode(', ', array_map(fn($it) => $it['produk'] . ' × ' . $it['jumlah'], $o['items']));
          $json = [
              'id'       => $o['id'],
              'tanggal'  => $o['tanggal'] . ', ' . $o['waktu'],
              'produk'   => $ringkas,
              'penerima' => $o['penerima'],
              'depot'    => $o['depot'] ?: '-',
              'alamat'   => $o['alamat'],
              'total'    => 'Rp ' . number_format($o['total'], 0, ',', '.'),
              'bayar'    => $o['bayar'] . ' (' . ($o['lunas'] ? 'Lunas' : 'Belum bayar') . ')',
              'status'   => $o['status'],
          ];
          $searchText = mb_strtolower($o['id'] . ' ' . $ringkas . ' ' . $o['penerima'] . ' ' . $o['alamat']);
          $produkAttr = implode('|', array_column($o['items'], 'produk'));
        ?>
        <tr data-search="<?= htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8') ?>"
            data-status="<?= htmlspecialchars($o['status'], ENT_QUOTES, 'UTF-8') ?>"
            data-produk="<?= htmlspecialchars($produkAttr, ENT_QUOTES, 'UTF-8') ?>"
            data-ts="<?= (int)$o['ts'] ?>"
            data-json="<?= htmlspecialchars(json_encode($json), ENT_QUOTES, 'UTF-8') ?>">
          <td><?= $i + 1 ?></td>
          <td><b><?= htmlspecialchars($o['id'], ENT_QUOTES, 'UTF-8') ?></b></td>
          <td><?= htmlspecialchars($o['tanggal'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($o['waktu'], ENT_QUOTES, 'UTF-8') ?></small></td>
          <td>
            <?php foreach ($o['items'] as $it): ?>
              <?= htmlspecialchars($it['produk'], ENT_QUOTES, 'UTF-8') ?><small><?= htmlspecialchars($it['varian'], ENT_QUOTES, 'UTF-8') ?> × <?= (int)$it['jumlah'] ?></small>
            <?php endforeach; ?>
          </td>
          <td><?= htmlspecialchars($o['alamat'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars('Rp ' . number_format($o['total'], 0, ',', '.'), ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($o['bayar'], ENT_QUOTES, 'UTF-8') ?><small><?= $o['lunas'] ? 'Lunas' : 'Belum bayar' ?></small></td>
          <td><span class="badge <?= htmlspecialchars($badge_kelas[$o['status']] ?? 'warn', ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($o['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
          <td class="aksi">
            <button type="button" class="btn-sm" data-detail>Detail</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p id="kosong" class="empty" hidden>Tidak ada pesanan yang cocok. Ubah kata kunci atau filter.</p>

  <div class="pager">
    <span id="info"></span>
    <div id="pages"></div>
  </div>
</section>

<dialog id="detail" aria-labelledby="dTitle">
  <h2 id="dTitle">Detail Pesanan</h2>
  <dl id="dBody"></dl>
  <button type="button" class="btn" id="dTutup">Tutup</button>
</dialog>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
