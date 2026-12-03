<?php
// Data demo depot terdekat (frontend preview)
$depot_list = [
    ['nama' => 'Depot Air Segar',   'jarak' => '0,4 km', 'tutup' => '21:00'],
    ['nama' => 'Depot Tirta Murni', 'jarak' => '0,9 km', 'tutup' => '20:00'],
    ['nama' => 'Depot Aqua Jaya',   'jarak' => '1,2 km', 'tutup' => '22:00'],
];

$pageTitle  = 'Pemesanan';
$activeMenu = 'pemesanan';
$layoutMode = 'app';
include __DIR__ . '/../../includes/header-pelanggan.php';
?>

<section class="banner">
  <h1>Pemesanan</h1>
</section>

<section class="order-grid">
  <aside class="card depot">
    <input type="search" id="cariDepot" placeholder="Cari depot air terdekat..." aria-label="Cari depot">
    <button type="button" class="loc" id="lokasi">📍 Gunakan lokasi saya</button>
    <p class="note" id="lokasiInfo" role="status" hidden></p>
    <h2>Depot terdekat</h2>
    <ul class="depot-list" id="daftarDepot">
      <?php foreach ($depot_list as $i => $d): ?>
      <li data-nama="<?= htmlspecialchars(mb_strtolower($d['nama']), ENT_QUOTES, 'UTF-8') ?>">
        <button type="button" class="depot-item" data-i="<?= $i ?>" data-nama="<?= htmlspecialchars($d['nama'], ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false">
          <span class="row"><b><?= htmlspecialchars($d['nama'], ENT_QUOTES, 'UTF-8') ?></b><span class="km"><?= htmlspecialchars($d['jarak'], ENT_QUOTES, 'UTF-8') ?></span></span>
          <small><span class="dot">●</span> Buka · Tutup <?= htmlspecialchars($d['tutup'], ENT_QUOTES, 'UTF-8') ?></small>
        </button>
      </li>
      <?php endforeach; ?>
      <li id="depotKosong" class="empty" hidden>Depot tidak ditemukan.</li>
    </ul>
  </aside>

  <div class="card new">
    <div>
      <a class="plus" id="linkPesan" href="pesan.php" aria-label="Buat pesanan baru">+</a>
      <h2>Buat Pesanan Baru</h2>
      <p id="pilihInfo">Pilih depot terdekat atau pesan air galon dalam hitungan menit.</p>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
