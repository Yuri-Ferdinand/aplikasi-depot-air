<?php
require_once __DIR__ . '/../includes/config.php';

// ================================
// TODO BACKEND — Registrasi pelanggan
// ================================
//
// 1. Validasi nama, email, password, konfirmasi password, nomor WhatsApp, dan alamat.
//
// 2. Pastikan password minimal 8 karakter memuat huruf dan angka, lalu hash.
//
// 3. Simpan users.role "pelanggan" melalui prepared statement.
//
// 4. Tangani email duplikat sebagai pesan yang ramah.
//
// Pengujian:
//
// 5. Uji nama pendek, email duplikat, password salah, nomor tidak valid, dan registrasi berhasil.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['nama_lengkap'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmation = $_POST['konfirmasi'] ?? '';
    $phone = preg_replace('/\D/', '', $_POST['hp'] ?? '');
    $address = trim(implode(', ', array_filter([
        $_POST['alamat'] ?? '',
        $_POST['rt'] ?? '',
        $_POST['kel'] ?? '',
        $_POST['kec'] ?? '',
        $_POST['kota'] ?? '',
        $_POST['prov'] ?? '',
    ])));

    if (strlen($name) < 3) {
        $error = 'Nama lengkap minimal 3 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $error = 'Password minimal 8 karakter dan memuat huruf serta angka.';
    } elseif ($password !== $confirmation) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = 'Nomor WhatsApp / HP tidak valid.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, password, no_hp, alamat, role) VALUES (?, ?, ?, ?, ?, "pelanggan")');
            mysqli_stmt_bind_param($stmt, 'sssss', $name, $email, $hashedPassword, $phone, $address);
            mysqli_stmt_execute($stmt);
            $success = 'Akun pelanggan berhasil dibuat. Silakan login.';
        } catch (mysqli_sql_exception $e) {
            $error = $e->getCode() === 1062 ? 'Email sudah digunakan.' : 'Registrasi gagal. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Registrasi Pengguna';
$layout = 'auth';
$bodyClass = 'reg';
include __DIR__ . '/../layouts/header.php';
?>

<header class="auth-page-header">
  <a class="auth-brand" href="/aplikasi-depot-air/landing.php" aria-label="Kembali ke beranda Hydro Flow">
    <span aria-hidden="true">💧</span>
    <b>Hydro Flow</b>
  </a>
  <a class="auth-login-link" href="/aplikasi-depot-air/auth/login.php">Sudah punya akun? <b>Masuk</b></a>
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

  <form id="reg" class="reg-form" method="post" novalidate>
    <ol class="st">
      <li class="on"><i>1</i> Informasi Akun</li>
      <li class="ln"></li>
      <li><i>2</i> Data Pengiriman</li>
    </ol>

    <ul class="msg bad" id="regErr" role="alert" hidden></ul>
    <?php if ($error !== ''): ?><p class="registration-feedback" style="color:#b42318"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
    <?php if ($success !== ''): ?><p class="registration-feedback success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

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
<?php include __DIR__ . '/../layouts/footer.php'; ?>

