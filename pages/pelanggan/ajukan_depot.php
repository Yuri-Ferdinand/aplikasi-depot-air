<?php
$pageTitle  = 'Pengajuan Akun Depot';
$layoutMode = 'dep';
include __DIR__ . '/../../includes/header-pelanggan.php';
?>

<h1 class="page-t">Halaman Pengajuan Akun Depot</h1>

<section class="dep-card">
  <p class="sub">Lengkapi data depot Anda untuk mengajukan akun depot.</p>

  <h3>Informasi Depot</h3>
  <label for="nama">Nama depot</label>
  <input id="nama" name="nama" maxlength="60" placeholder="mis. Depot Air Tirta Jaya">
  <small class="h">Nama yang tampil di pemesanan depot</small>

  <label for="desk">Deskripsi</label>
  <textarea id="desk" name="desk" rows="3" maxlength="300" placeholder="Cantumkan layanan, area antar, dan keunggulan depot Anda"></textarea>
  <small class="h r"><span id="cnt">0</span> / 300</small>

  <h3>Lokasi</h3>
  <div class="g2">
    <div>
      <label for="alamat">Alamat lengkap</label>
      <textarea id="alamat" name="alamat" rows="5" placeholder="Nama jalan, nomor, kelurahan, kecamatan, kota"></textarea>
      <div class="g2">
        <div><label for="lat">Latitude</label><input id="lat" name="lat" placeholder="mis. 1.1301"></div>
        <div><label for="lng">Longitude</label><input id="lng" name="lng" placeholder="mis. 104.0529"></div>
      </div>
    </div>
    <div>
      <label>Titik lokasi di peta</label>
      <div class="map">
        <span>📍</span>
        <button type="button" id="geo" class="btn-sm">Gunakan lokasi saya</button>
      </div>
      <small class="h">Klik peta atau geser pin untuk menentukan titik</small>
    </div>
  </div>

  <h3>Jam Operasional</h3>
  <div class="tog">
    <button type="button" class="on" data-j="semua">Semua hari</button>
    <button type="button" class="data-j-btn" data-j="hari">Atur per hari</button>
  </div>
  <div class="g2">
    <div><label for="buka">Jam buka</label><input id="buka" name="buka" type="time" value="08:00"></div>
    <div><label for="tutup">Jam tutup</label><input id="tutup" name="tutup" type="time" value="20:00"></div>
  </div>
  <small class="h">Berlaku untuk Senin sampai Minggu</small>

  <h3>Harga Produk</h3>
  <div class="g2">
    <div>
      <label for="hgalon">Harga galon</label>
      <div class="rp"><span>Rp</span><input id="hgalon" name="hgalon" type="number" min="1" value="5000"><em>/ galon</em></div>
    </div>
    <div>
      <label for="hgas">Harga gas</label>
      <div class="rp"><span>Rp</span><input id="hgas" name="hgas" type="number" min="1" value="22000"><em>/ tabung</em></div>
    </div>
  </div>

  <p class="info">Pengajuan akan ditinjau sebelum akun depot aktif. Anda tetap dapat memakai akun pelanggan selama menunggu.</p>

  <div class="act2">
    <a class="btn-out" href="/aplikasi-depot-air/pages/landing.php">Batal</a>
    <button type="button" class="btn dark-b">Ajukan Menjadi Depot</button>
  </div>
</section>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
