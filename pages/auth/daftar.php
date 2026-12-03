<?php
$pageTitle = 'Registrasi Pengguna';
$bodyClass = 'reg';
include __DIR__ . '/../../includes/header-auth.php';
?>

<h1 class="page-t">Halaman Registrasi Pengguna</h1>

<div class="reg-card">
  <aside class="reg-side">
    <span>💧</span>
    <h2>Pesan galon &amp; gas tanpa ribet</h2>
    <p>Estimasi kebutuhan galon otomatis</p>
    <p>Pengingat sebelum stok habis</p>
    <p>Riwayat pesanan terekam rapi</p>
  </aside>

  <form id="reg" class="reg-form" novalidate onsubmit="return false;">
    <ol class="st">
      <li class="on"><i>1</i> Akun</li>
      <li class="ln"></li>
      <li><i>2</i> Data pengiriman</li>
    </ol>

    <ul class="msg bad" id="regErr" role="alert" hidden></ul>

    <section data-s="1">
      <label for="username">Username</label>
      <input id="username" name="username">
      <small class="h" data-h="username"></small>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" placeholder="budi@contoh.com">
      <small class="h" data-h="email"></small>

      <label for="password">Password</label>
      <div class="pw">
        <input id="password" name="password" type="password">
        <button type="button" data-show="password">Tampilkan</button>
      </div>
      <small class="h" data-h="password"></small>

      <label for="konfirmasi">Konfirmasi Password</label>
      <div class="pw">
        <input id="konfirmasi" name="konfirmasi" type="password">
        <button type="button" data-show="konfirmasi">Tampilkan</button>
      </div>
      <small class="h" data-h="konfirmasi"></small>

      <button type="button" class="btn" id="lanjut">Lanjut</button>
      <p class="c small">Sudah punya akun? <a href="/aplikasi-depot-air/pages/auth/login.php">Masuk</a></p>
    </section>

    <section data-s="2" hidden>
      <div class="g2">
        <div>
          <label for="hp">Nomor Handphone</label>
          <input id="hp" name="hp" type="tel" placeholder="08xx xxxx xxxx">
          <small class="h" data-h="hp">Untuk konfirmasi pengesahan</small>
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
        <button type="button" class="btn" id="daftarSelesai">Daftar</button>
      </div>
    </section>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

