<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Pemilihan depot
// ================================
//
// 1. Ganti $depotResults demo dengan GET /api/depot-langganan dan POST /api/depot-terdekat.
//
// 2. POST /api/depot-langganan menerima nama_depot dan nomor_whatsapp.
//    Validasi nama dan nomor, normalisasi nomor ke format 62, lalu simpan ke depot_langganan.
//
// 3. POST /api/depot-terdekat menerima latitude, longitude, dan radius_km maksimal 3.
//
// 4. Gabungkan hasil depots dan Overpass, hapus duplikat, lalu urutkan berdasarkan jarak.
//
// 5. POST /api/depot/konfirmasi memvalidasi depot database atau data OSM yang dikonfirmasi.
//
// 6. Untuk depot OSM, jangan dianggap terverifikasi sampai nama dan WhatsApp dikonfirmasi.
//
// Pengujian:
//
// 7. Uji depot tersimpan.
//
// 8. Uji lokasi ditolak, radius lebih dari 3 km, duplikat, dan OSM tanpa WhatsApp.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Pemesanan';
$activeMenu = 'pemesanan';
$layout = 'pelanggan';

$depotResults = [
    [
        'id' => '0',
        'nama' => 'Depot Air Segar',
        'alamat' => 'Jl. Pelita Batam Centre Blok A2',
        'whatsapp' => '6281234567890',
        'jarak' => 0.8,
        'sumber' => 'Terdaftar di Hydro Flow',
        'status' => 'Buka',
    ],
    [
        'id' => '1',
        'nama' => 'Depot Tirta Murni',
        'alamat' => 'Jl. Gajah Mada No. 8',
        'whatsapp' => '6281287654321',
        'jarak' => 1.6,
        'sumber' => 'Ditemukan dari OpenStreetMap',
        'status' => 'Buka',
    ],
    [
        'id' => '2',
        'nama' => 'Depot Aqua Jaya',
        'alamat' => 'Jl. Sudirman No. 12',
        'whatsapp' => '6281299988877',
        'jarak' => 2.7,
        'sumber' => 'Terdaftar + OpenStreetMap',
        'status' => 'Buka',
    ],
];

include __DIR__ . '/../layouts/header.php';
?>

<section class="banner">
  <h1>Mulai Pemesanan</h1>
  <p>Pilih depot langganan atau cari depot terdekat dari lokasi Anda.</p>
</section>

<section class="depot-choice-grid" aria-label="Cara menentukan depot">
  <button type="button" class="depot-choice-card active" data-depot-choice="langganan" aria-selected="true" role="tab">
    <span class="depot-choice-icon" aria-hidden="true">★</span>
    <b>Gunakan depot langganan</b>
    <small>Masukkan nama dan WhatsApp depot yang biasa Anda gunakan.</small>
  </button>
  <button type="button" class="depot-choice-card" data-depot-choice="lokasi" aria-selected="false" role="tab">
    <span class="depot-choice-icon" aria-hidden="true">⌖</span>
    <b>Cari depot terdekat</b>
    <small>Izinkan lokasi dan cari depot dalam radius maksimal 3 km.</small>
  </button>
</section>

<section class="card depot-choice-panel" data-depot-panel="langganan">
  <div class="depot-panel-heading">
    <div>
      <h2>Depot Langganan</h2>
      <p>Nomor yang dimasukkan adalah nomor WhatsApp depot, bukan nomor pelanggan.</p>
    </div>
  </div>

  <div id="savedDepot" class="saved-depot" hidden>
    <div>
      <span class="badge info">Depot tersimpan</span>
      <b id="savedDepotName"></b>
      <small id="savedDepotPhone"></small>
    </div>
    <button type="button" class="btn" id="useSavedDepot">Gunakan Depot Ini</button>
  </div>

  <form id="langgananForm" class="langganan-form">
    <div>
      <label for="namaDepotLangganan">Nama depot</label>
      <input type="text" id="namaDepotLangganan" name="nama_depot" maxlength="100" required>
    </div>
    <div>
      <label for="whatsappDepotLangganan">Nomor WhatsApp depot</label>
      <input type="tel" id="whatsappDepotLangganan" name="whatsapp_depot" inputmode="tel" placeholder="0812..." required>
      <small>Contoh: 0812 3456 7890. Nomor akan dikonversi ke format WhatsApp.</small>
    </div>
    <button type="submit" class="btn">Simpan dan Lanjut</button>
  </form>

  <p id="langgananFeedback" class="depot-feedback" role="status" hidden></p>
</section>

<section class="card depot-choice-panel" data-depot-panel="lokasi" hidden>
  <div class="depot-panel-heading">
    <div>
      <h2>Cari Depot Terdekat</h2>
      <p>Lokasi digunakan hanya untuk mencari depot dalam radius maksimal 3 km.</p>
    </div>
  </div>

  <button type="button" class="btn" id="lokasi">Izinkan Lokasi dan Cari Depot</button>
  <p id="lokasiInfo" class="depot-feedback" role="status" hidden></p>

  <div id="locationResults" class="location-results" hidden>
    <div class="location-toolbar">
      <label for="cariDepot">Cari nama atau alamat depot</label>
      <input type="search" id="cariDepot" placeholder="Cari depot..." autocomplete="off">
      <div id="radiusFilter" class="radius-filter" aria-label="Filter radius">
        <button type="button" class="active" data-radius="3">Semua 3 km</button>
        <button type="button" data-radius="1">1 km</button>
        <button type="button" data-radius="2">2 km</button>
      </div>
    </div>

    <ul id="daftarDepot" class="depot-result-list" aria-label="Hasil pencarian depot">
      <?php foreach ($depotResults as $depot): ?>
      <li data-nama="<?= htmlspecialchars(mb_strtolower($depot['nama'] . ' ' . $depot['alamat']), ENT_QUOTES, 'UTF-8') ?>"
          data-distance="<?= (float)$depot['jarak'] ?>">
        <button type="button" class="depot-result"
                data-i="<?= htmlspecialchars($depot['id'], ENT_QUOTES, 'UTF-8') ?>"
                data-nama-depot="<?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?>"
                data-phone="<?= htmlspecialchars($depot['whatsapp'], ENT_QUOTES, 'UTF-8') ?>"
                data-address="<?= htmlspecialchars($depot['alamat'], ENT_QUOTES, 'UTF-8') ?>"
                data-distance="<?= (float)$depot['jarak'] ?>"
                aria-pressed="false">
          <span class="depot-result-main">
            <b><?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?></b>
            <small><?= htmlspecialchars($depot['alamat'], ENT_QUOTES, 'UTF-8') ?></small>
            <span class="depot-source"><?= htmlspecialchars($depot['sumber'], ENT_QUOTES, 'UTF-8') ?></span>
          </span>
          <span class="depot-result-meta">
            <b><?= number_format($depot['jarak'], 1, ',', '.') ?> km</b>
            <span class="badge ok"><?= htmlspecialchars($depot['status'], ENT_QUOTES, 'UTF-8') ?></span>
          </span>
        </button>
      </li>
      <?php endforeach; ?>
    </ul>

    <p id="depotKosong" class="depot-feedback warning" hidden>Tidak ada depot yang cocok dengan pencarian ini.</p>
  </div>
</section>

<section class="card depot-confirmation">
  <div>
    <span class="badge info">Depot tujuan</span>
    <h2 id="pilihInfo">Belum ada depot yang dipilih.</h2>
    <p>Pilih depot untuk melanjutkan ke formulir pemesanan.</p>
  </div>
  <a id="linkPesan" class="btn" href="#" hidden>Lanjut ke Formulir Pemesanan</a>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
