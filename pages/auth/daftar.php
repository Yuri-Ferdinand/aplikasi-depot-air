<?php
$pageTitle = 'Registrasi Pengguna';
$bodyClass = 'reg';
include __DIR__ . '/../../includes/header-auth.php';
?>

<header class="auth-page-header">
  <a class="auth-brand" href="/aplikasi-depot-air/pages/landing.php" aria-label="Kembali ke beranda Hydro Flow">
    <span aria-hidden="true">💧</span>
    <b>Hydro Flow</b>
  </a>
  <a class="auth-login-link" href="/aplikasi-depot-air/pages/auth/login.php">Sudah punya akun? <b>Masuk</b></a>
</header>

<div class="auth-registration-heading">
  <span>Registrasi Pelanggan</span>
  <h1>Buat Akun Pelanggan</h1>
  <p>Pesan galon dan gas dengan satu akun.</p>
</div>

<div class="reg-card">
  <aside class="reg-side">
    <span class="reg-side-icon" aria-hidden="true">💧</span>
    <ol class="reg-side-progress" aria-label="Tahap registrasi">
      <li class="active" aria-label="Tahap 1">1</li>
      <li aria-label="Tahap 2">2</li>
    </ol>
  </aside>

  <form id="reg" class="reg-form" novalidate>
    <ol class="st">
      <li class="on"><i>1</i> Informasi Akun</li>
      <li class="ln"></li>
      <li><i>2</i> Data Pengiriman</li>
    </ol>

    <ul class="msg bad" id="regErr" role="alert" hidden></ul>

    <section data-s="1">
      <h2 class="registration-section-title">Informasi Akun</h2>
      <p class="registration-section-subtitle">Gunakan data yang dapat dihubungi untuk pemesanan.</p>

      <label for="nama_lengkap">Nama lengkap</label>
      <input id="nama_lengkap" name="nama_lengkap" maxlength="100" autocomplete="name" required>
      <small class="h" data-h="nama_lengkap"></small>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="email" placeholder="nama@contoh.com" required>
      <small class="h" data-h="email"></small>

      <label for="password">Password</label>
      <div class="pw">
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
        <button type="button" data-show="password">Tampilkan</button>
      </div>
      <small class="h" data-h="password"></small>

      <label for="konfirmasi">Konfirmasi Password</label>
      <div class="pw">
        <input id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password" required>
        <button type="button" data-show="konfirmasi">Tampilkan</button>
      </div>
      <small class="h" data-h="konfirmasi"></small>

      <button type="button" class="btn" id="lanjut">Lanjut</button>
    </section>

    <section data-s="2" hidden>
      <h2 class="registration-section-title">Data Pengiriman</h2>
      <p class="registration-section-subtitle">Lengkapi alamat utama agar pesanan mudah diproses.</p>

      <div class="g2">
        <div>
          <label for="hp">Nomor WhatsApp / HP</label>
          <input id="hp" name="hp" type="tel" inputmode="tel" autocomplete="tel" placeholder="08xx xxxx xxxx" pattern="[0-9]{10,15}" required>
          <small class="h" data-h="hp">Gunakan angka tanpa spasi atau tanda hubung.</small>
        </div>
        <div>
          <label>Jumlah galon dimiliki</label>
          <div class="qty">
            <button type="button" data-d="-1">−</button>
            <input name="galon" id="galon" type="number" min="1" max="20" value="1">
            <button type="button" data-d="1">+</button>
          </div>
          <small class="h">Dianggap sudah penuh saat ini</small>
        </div>
      </div>

      <h3>Alamat pengantaran</h3>
      <div class="g2">
        <div><label for="prov">Provinsi</label><select id="prov" name="prov"></select></div>
        <div><label for="kota">Kota / Kabupaten</label><select id="kota" name="kota"></select></div>
        <div><label for="kec">Kecamatan</label><select id="kec" name="kec"></select></div>
        <div><label for="kel">Kelurahan</label><select id="kel" name="kel"></select></div>
        <div><label for="rt">RT / RW</label><input id="rt" name="rt" placeholder="003 / 005"></div>
        <div><label for="alamat">Alamat detail</label><textarea id="alamat" name="alamat" rows="3" maxlength="200" placeholder="Nama jalan, nomor rumah, patokan"></textarea></div>
      </div>

      <div class="g2 act">
        <button type="button" class="btn-out" id="kembali">Kembali</button>
        <button type="submit" class="btn" id="daftarSelesai">Buat Akun Pelanggan</button>
      </div>
      <p id="registrasiPelangganFeedback" class="registration-feedback" role="status" hidden></p>
    </section>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

