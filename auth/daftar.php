<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extract_csrf_token($_POST);
    $name = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['konfirmasi'] ?? '');
    $phone = normalize_whatsapp((string) ($_POST['hp'] ?? ''));
    $address = trim(implode(', ', array_filter([
        trim((string) ($_POST['alamat'] ?? '')),
        trim((string) ($_POST['rt'] ?? '')),
        trim((string) ($_POST['kel'] ?? '')),
        trim((string) ($_POST['kec'] ?? '')),
        trim((string) ($_POST['kota'] ?? '')),
        trim((string) ($_POST['prov'] ?? '')),
    ])));

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (mb_strlen($name) < 3) {
        $error = 'Nama lengkap minimal 3 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $error = 'Password minimal 8 karakter dan memuat huruf serta angka.';
    } elseif ($password !== $confirmation) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (!is_valid_whatsapp($phone)) {
        $error = 'Nomor WhatsApp / HP tidak valid. Contoh: 081234567890.';
    } elseif (trim((string) ($_POST['alamat'] ?? '')) === '') {
        $error = 'Alamat detail wajib diisi.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, password, no_hp, alamat, role, aktif) VALUES (?, ?, ?, ?, ?, "pelanggan", 1)');
        mysqli_stmt_bind_param($stmt, 'sssss', $name, $email, $hashedPassword, $phone, $address);

        try {
            mysqli_stmt_execute($stmt);
            $success = 'Akun pelanggan berhasil dibuat. Silakan login.';
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $error = 'Email sudah terdaftar. Gunakan email lain atau silakan login.';
            } else {
                error_log('[auth/daftar] ' . $e->getMessage());
                $error = 'Registrasi gagal. Silakan coba lagi.';
            }
        } finally {
            mysqli_stmt_close($stmt);
        }
    }
}

// Jika error terjadi pada data pengiriman, buka langsung tahap 2.
$startStep = ($error !== '' && preg_match('/WhatsApp|Alamat/i', $error)) ? 2 : 1;
$old = static fn(string $key): string => $success === '' ? (string) ($_POST[$key] ?? '') : '';

$pageTitle = 'Registrasi Pengguna';
$layout = 'auth';
$bodyClass = 'reg';
include __DIR__ . '/../layouts/header.php';
?>

<header class="auth-page-header">
  <a class="auth-brand" href="<?= e(APP_BASE_URL . '/landing.php') ?>" aria-label="Kembali ke beranda Hydro Flow">
    <span aria-hidden="true">💧</span>
    <b>Hydro Flow</b>
  </a>
  <a class="auth-login-link" href="<?= e(APP_BASE_URL . '/auth/login.php') ?>">Sudah punya akun? <b>Masuk</b></a>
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
      <li class="<?= $startStep === 1 ? 'active' : '' ?>" aria-label="Tahap 1">1</li>
      <li class="<?= $startStep === 2 ? 'active' : '' ?>" aria-label="Tahap 2">2</li>
    </ol>
  </aside>

  <form id="reg" class="reg-form" method="post" novalidate>
    <?= csrf_field() ?>
    <ol class="st">
      <li class="on"><i>1</i> Informasi Akun</li>
      <li class="ln"></li>
      <li class="<?= $startStep === 2 ? 'on' : '' ?>"><i>2</i> Data Pengiriman</li>
    </ol>

    <?php if ($error !== ''): ?>
    <p class="registration-feedback" style="background:#fdecea;color:#b42318" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <p class="registration-feedback success" role="status"><?= e($success) ?> <a href="<?= e(APP_BASE_URL . '/auth/login.php') ?>">Masuk sekarang</a></p>
    <?php endif; ?>

    <section data-s="1"<?= $startStep === 1 ? '' : ' hidden' ?>>
      <h2 class="registration-section-title">Informasi Akun</h2>
      <p class="registration-section-subtitle">Data ini digunakan untuk masuk ke Hydro Flow.</p>

      <label for="nama_lengkap">Nama lengkap</label>
      <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="120" autocomplete="name" required value="<?= e($old('nama_lengkap')) ?>">
      <small class="h" data-h="nama_lengkap"></small>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" maxlength="150" autocomplete="email" placeholder="nama@email.com" required value="<?= e($old('email')) ?>">
      <small class="h" data-h="email"></small>

      <label for="password">Password</label>
      <div class="pw">
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
        <button type="button" data-show="password">Tampilkan</button>
      </div>
      <small class="h" data-h="password">Minimal 8 karakter, kombinasi huruf dan angka</small>

      <label for="konfirmasi">Konfirmasi password</label>
      <div class="pw">
        <input id="konfirmasi" name="konfirmasi" type="password" minlength="8" autocomplete="new-password" required>
        <button type="button" data-show="konfirmasi">Tampilkan</button>
      </div>
      <small class="h" data-h="konfirmasi"></small>

      <button type="button" class="btn" id="lanjut">Lanjut</button>
    </section>

    <section data-s="2"<?= $startStep === 2 ? '' : ' hidden' ?>>
      <h2 class="registration-section-title">Data Pengiriman</h2>
      <p class="registration-section-subtitle">Memudahkan depot mengantar pesanan Anda.</p>

      <label for="hp">Nomor WhatsApp / HP</label>
      <input id="hp" name="hp" type="tel" inputmode="tel" placeholder="081234567890" required value="<?= e($old('hp')) ?>">
      <small class="h" data-h="hp">Nomor akan dikonversi ke format 62.</small>

      <h3>Alamat pengantaran</h3>
      <div class="g2">
        <div><label for="prov">Provinsi</label><select id="prov" name="prov" required></select></div>
        <div><label for="kota">Kota / Kabupaten</label><select id="kota" name="kota" required></select></div>
        <div><label for="kec">Kecamatan</label><select id="kec" name="kec" required></select></div>
        <div><label for="kel">Kelurahan</label><select id="kel" name="kel" required></select></div>
        <div><label for="rt">RT / RW</label><input id="rt" name="rt" placeholder="003 / 005" value="<?= e($old('rt')) ?>"></div>
        <div><label for="alamat">Alamat detail</label><textarea id="alamat" name="alamat" rows="3" maxlength="200" placeholder="Nama jalan, nomor rumah, patokan" required><?= e($old('alamat')) ?></textarea></div>
      </div>

      <div class="g2 act">
        <button type="button" class="btn-out" id="kembali">Kembali</button>
        <button type="submit" class="btn">Daftar</button>
      </div>
    </section>
  </form>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
