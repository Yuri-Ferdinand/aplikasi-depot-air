<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Penyiapan pesanan
// ================================
//
// 1. Pastikan halaman hanya dapat diakses oleh pelanggan yang login.
//
// 2. Terima POST /api/pesanan/siapkan dengan depot, penerima, alamat, items, catatan, dan pembayaran.
//
// 3. Validasi session pelanggan, seluruh field wajib, nomor WhatsApp, jumlah item, dan metode pembayaran.
//
// 4. Untuk depot terdaftar, ambil harga dari tabel products dan abaikan harga yang dikirim frontend.
//
// 5. Hitung ulang subtotal dan total pesanan di server.
//
// 6. Buat teks pesan WhatsApp dan URL wa.me.
//
// 7. Simpan pesanan status "disiapkan" beserta pesanan_item dalam satu transaksi.
//
// 8. Kembalikan pesanan_id, status, total, pesan_whatsapp, dan wa_url sebagai response JSON.
//
// 9. Jangan menampilkan status Pesanan terkirim sebelum pelanggan menekan Kirim pada WhatsApp.
//
// Pengujian:
//
// 10. Uji harga palsu, jumlah nol, depot OSM manual, nomor invalid, dan depot database normal.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
// Data demo katalog, depot, dan layanan untuk form wizard (frontend preview)
$katalog = [
    'Galon Air' => ['Aqua (19L)' => 18000, 'Le Minerale (19L)' => 18000],
    'Gas LPG'   => ['Gas Melon 3 kg (Subsidi)' => 22000, 'Bright Gas 12 kg' => 200000],
];

$metode = [
    'Tunai'    => 'Tunai Saat Antar (COD)',
    'Transfer' => 'Transfer Bank',
    'QRIS'     => 'QRIS',
];

$depot_list = [
    [
        'nama' => 'Depot Air Segar',
        'whatsapp' => '6281234567890',
    ],
    [
        'nama' => 'Depot Tirta Murni',
        'whatsapp' => '6281287654321',
    ],
    [
        'nama' => 'Depot Aqua Jaya',
        'whatsapp' => '6281299988877',
    ],
];

$layanan = [
    'galon'    => ['💧',   'Galon Air Mineral',      'Hanya isi ulang galon air (Aqua / Le Minerale)'],
    'gas'      => ['🔥',   'Gas LPG',                'Hanya isi ulang gas LPG (3 kg Melon / 12 kg Bright Gas)'],
    'keduanya' => ['💧🔥', 'Keduanya (Galon & Gas)', 'Pesan galon air sekaligus gas LPG dalam satu pesanan'],
];

$depotParam = $_GET['depot'] ?? '';
$depotSource = '';
$depotNama = null;
$depotPhone = '';

if ($depotParam === 'langganan') {
    $depotSource = 'langganan';
    $depotNama = 'Depot Langganan';
} elseif (is_string($depotParam) && ctype_digit($depotParam) && isset($depot_list[(int)$depotParam])) {
    $depotSource = 'hasil';
    $depotNama = $depot_list[(int)$depotParam]['nama'];
    $depotPhone = $depot_list[(int)$depotParam]['whatsapp'];
} else {
    header('Location: /aplikasi-depot-air/pelanggan/pemesanan.php');
    exit;
}

$pageTitle  = 'Buat Pesanan Isi Ulang';
$layout     = 'wizard';
include __DIR__ . '/../layouts/header.php';
?>

<div class="wiz-card">
  <h1>Buat Pesanan Isi Ulang</h1>
  <section id="selectedDepot"
           class="selected-depot"
           data-depot-source="<?= htmlspecialchars($depotSource, ENT_QUOTES, 'UTF-8') ?>"
           data-depot-name="<?= htmlspecialchars($depotNama, ENT_QUOTES, 'UTF-8') ?>"
           data-depot-phone="<?= htmlspecialchars($depotPhone, ENT_QUOTES, 'UTF-8') ?>">
    <div>
      <span>Depot tujuan</span>
      <b id="selectedDepotName"><?= htmlspecialchars($depotNama, ENT_QUOTES, 'UTF-8') ?></b>
      <small id="selectedDepotPhone">
        <?= $depotPhone !== '' ? htmlspecialchars($depotPhone, ENT_QUOTES, 'UTF-8') : 'Nomor tersimpan pada depot langganan' ?>
      </small>
    </div>
    <a href="/aplikasi-depot-air/pelanggan/pemesanan.php">Ganti Depot</a>
  </section>

  <ol class="stepper" id="stepper" aria-label="Langkah pemesanan">
    <li>1<span>Data Pengiriman</span></li><li class="line" aria-hidden="true"></li>
    <li>2<span>Pilih Layanan</span></li><li class="line" aria-hidden="true"></li>
    <li>3<span>Detail Pesanan</span></li><li class="line" aria-hidden="true"></li>
    <li>4<span>Konfirmasi</span></li>
  </ol>

  <form id="wizard" novalidate>
    <section data-step="1">
      <h2 tabindex="-1">Data Alamat Pengiriman</h2>
      <p class="sub">Informasi ini digunakan untuk mengarahkan kurir ke lokasi Anda.</p>
      <div class="fld">
        <label for="nama">Nama Penerima <span class="req">*</span></label>
        <input type="text" id="nama" name="nama" maxlength="60" autocomplete="name">
        <span class="err" id="err-nama"></span>

        <label for="wa">Nomor WhatsApp / HP <span class="req">*</span></label>
        <input type="tel" id="wa" name="wa" inputmode="tel" autocomplete="tel" placeholder="081234567890">
        <span class="err" id="err-wa"></span>

        <label for="alamat">Alamat Lengkap <span class="req">*</span></label>
        <textarea id="alamat" name="alamat" rows="3" maxlength="200"></textarea>
        <span class="err" id="err-alamat"></span>

        <label for="catatan">Catatan Patokan Lokasi</label>
        <input type="text" id="catatan" name="catatan" maxlength="120" placeholder="Contoh: rumah cat biru samping pagar putih">
      </div>
    </section>

    <section data-step="2" hidden>
      <h2 tabindex="-1">Pilih Jenis Layanan</h2>
      <p class="sub">Silakan pilih item yang ingin Anda pesan untuk diantar hari ini.</p>
      <div class="opts" role="radiogroup" aria-label="Jenis layanan">
        <?php foreach ($layanan as $k => [$ikon, $judul, $ket]): ?>
        <label class="opt">
          <input type="radio" name="layanan" value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>" <?= $k === 'galon' ? 'checked' : '' ?>>
          <span class="opt-in">
            <span class="opt-ic" aria-hidden="true"><?= $ikon ?></span>
            <b><?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?></b>
            <small><?= htmlspecialchars($ket, ENT_QUOTES, 'UTF-8') ?></small>
          </span>
        </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section data-step="3" hidden>
      <h2 tabindex="-1">Jumlah dan Spesifikasi Pesanan</h2>
      <p class="sub">Tentukan jenis merk dan jumlah unit yang dipesan.</p>

      <div class="panel" data-sec="galon">
        <div class="panel-head"><b>Pilihan Galon Air</b><span class="pill" id="pill-galon"></span></div>
        <div class="panel-row">
          <div>
            <label for="merk">Merk Galon</label>
            <select id="merk" name="merk">
              <?php foreach ($katalog['Galon Air'] as $v => $h): ?>
                <option><?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="jml_galon">Jumlah Galon</label>
            <div class="qty">
              <button type="button" data-qty="jml_galon" data-delta="-1" aria-label="Kurangi">−</button>
              <input type="number" id="jml_galon" name="jml_galon" min="1" max="20" value="1">
              <button type="button" data-qty="jml_galon" data-delta="1" aria-label="Tambah">+</button>
            </div>
          </div>
        </div>
      </div>

      <div class="panel gas" data-sec="gas">
        <div class="panel-head"><b>Pilihan Gas LPG</b><span class="pill" id="pill-gas"></span></div>
        <div class="panel-row">
          <div>
            <label for="tipe">Tipe Tabung Gas</label>
            <select id="tipe" name="tipe">
              <?php foreach ($katalog['Gas LPG'] as $v => $h): ?>
                <option><?= htmlspecialchars($v, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="jml_gas">Jumlah Tabung</label>
            <div class="qty">
              <button type="button" data-qty="jml_gas" data-delta="-1" aria-label="Kurangi">−</button>
              <input type="number" id="jml_gas" name="jml_gas" min="1" max="20" value="1">
              <button type="button" data-qty="jml_gas" data-delta="1" aria-label="Tambah">+</button>
            </div>
          </div>
        </div>
      </div>

      <div class="fld">
        <label for="bayar">Metode Pembayaran</label>
        <select id="bayar" name="bayar">
          <?php foreach ($metode as $k => $lbl): ?>
            <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </section>

    <section data-step="4" hidden>
      <h2 tabindex="-1">Konfirmasi Pesanan</h2>
      <p class="sub">Pastikan semua informasi yang Anda isi sudah benar sebelum mengirim pesanan.</p>
      <div class="sum" id="ringkasan"></div>
    </section>

    <div class="wiz-nav">
      <button type="button" class="btn-out" id="prev">Kembali</button>
      <button type="button" class="btn" id="next">Lanjut ke Pilih Layanan</button>
    </div>
  </form>
</div>

<script type="application/json" id="katalog"><?= json_encode($katalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
