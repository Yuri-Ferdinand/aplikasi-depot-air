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
        $jumlahGalon = max(0, min(100, (int) ($_POST['galon'] ?? 1)));
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, password, no_hp, alamat, jumlah_galon, role, aktif) VALUES (?, ?, ?, ?, ?, ?, "pelanggan", 1)');
        mysqli_stmt_bind_param($stmt, 'sssssi', $name, $email, $hashedPassword, $phone, $address, $jumlahGalon);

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

$startStep = ($error !== '' && preg_match('/WhatsApp|Alamat/i', $error)) ? 2 : 1;
$old = static fn(string $key): string => $success === '' ? (string) ($_POST[$key] ?? '') : '';

$pageTitle = 'Registrasi Pelanggan';
$layout = 'auth';
include __DIR__ . '/../layouts/header.php';
?>

<header class="hf-reg-header">
  <a class="hf-brand mb-0 p-0" href="<?= e(APP_BASE_URL . '/landing.php') ?>" aria-label="Kembali ke beranda Hydro Flow">
    <span class="hf-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
    <span class="hf-brand-text"><b>Hydro Flow</b></span>
  </a>
  <a class="hf-reg-login-link" href="<?= e(APP_BASE_URL . '/auth/login.php') ?>">Sudah punya akun? <strong>Masuk</strong></a>
</header>

<div class="hf-reg-heading">
  <span class="hf-eyebrow">Registrasi Pelanggan</span>
  <h1>Buat Akun Pelanggan</h1>
  <p>Lengkapi data akun dan alamat pengiriman untuk mulai memesan galon dan gas.</p>
</div>

<div class="hf-reg-shell">
  <aside class="hf-reg-aside">
    <div>
      <div class="hf-reg-aside-icon mb-3" aria-hidden="true"><i class="bi bi-droplet-fill"></i></div>
      <h2>Akun Pelanggan</h2>
      <p>Selesaikan 2 tahap singkat untuk mulai menggunakan Hydro Flow.</p>
    </div>

    <ol class="hf-reg-steps" aria-label="Tahap registrasi pelanggan">
      <li class="hf-reg-step <?= $startStep === 1 ? 'active' : 'done' ?>" data-reg-indicator="1"<?= $startStep === 1 ? ' aria-current="step"' : '' ?>>
        <span class="hf-reg-step-num">1</span>
        <span>Informasi Akun</span>
      </li>
      <li class="hf-reg-step <?= $startStep === 2 ? 'active' : '' ?>" data-reg-indicator="2"<?= $startStep === 2 ? ' aria-current="step"' : '' ?>>
        <span class="hf-reg-step-num">2</span>
        <span>Data Pengiriman</span>
      </li>
    </ol>
  </aside>

  <form id="reg" class="hf-reg-form-wrap" method="post" novalidate>
    <?= csrf_field() ?>
    <?php if ($error !== ''): ?>
    <div class="hf-alert is-danger" role="alert">
      <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
      <span><?= e($error) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <div class="hf-alert is-success" role="status">
      <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
      <span><?= e($success) ?> <a href="<?= e(APP_BASE_URL . '/auth/login.php') ?>" class="fw-bold text-decoration-underline">Login sekarang</a></span>
    </div>
    <?php endif; ?>

    <section data-s="1"<?= $startStep === 1 ? '' : ' hidden' ?>>
      <div class="hf-reg-section-head">
        <h2 tabindex="-1">1. Informasi Akun</h2>
        <p>Gunakan nama dan email aktif untuk masuk ke aplikasi.</p>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="nama_lengkap">Nama lengkap <span class="hf-req">*</span></label>
        <input class="hf-input" id="nama_lengkap" name="nama_lengkap" maxlength="120" autocomplete="name" placeholder="Masukkan nama lengkap" value="<?= e($old('nama_lengkap')) ?>" required>
        <span class="hf-field-error" data-h="nama_lengkap"></span>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="email">Email <span class="hf-req">*</span></label>
        <input class="hf-input" id="email" name="email" type="email" maxlength="150" autocomplete="email" placeholder="nama@contoh.com" value="<?= e($old('email')) ?>" required>
        <span class="hf-field-error" data-h="email"></span>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="password">Password <span class="hf-req">*</span></label>
          <div class="hf-pw-wrap">
            <input class="hf-input" id="password" name="password" type="password" autocomplete="new-password" minlength="8" placeholder="Min. 8 karakter" required>
            <button type="button" class="hf-pw-toggle" data-show="password">Tampilkan</button>
          </div>
          <span class="hf-field-help">Kombinasi huruf dan angka, minimal 8 karakter.</span>
          <span class="hf-field-error" data-h="password"></span>
        </div>

        <div class="hf-field">
          <label class="hf-label" for="konfirmasi">Konfirmasi password <span class="hf-req">*</span></label>
          <div class="hf-pw-wrap">
            <input class="hf-input" id="konfirmasi" name="konfirmasi" type="password" autocomplete="new-password" minlength="8" placeholder="Ulangi password" required>
            <button type="button" class="hf-pw-toggle" data-show="konfirmasi">Tampilkan</button>
          </div>
          <span class="hf-field-error" data-h="konfirmasi"></span>
        </div>
      </div>

      <div class="hf-reg-actions">
        <a class="hf-btn hf-btn-outline" href="<?= e(APP_BASE_URL . '/auth/login.php') ?>">Kembali ke Login</a>
        <button type="button" class="hf-btn hf-btn-primary" id="lanjut">Lanjut ke Data Pengiriman <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>
    </section>

    <section data-s="2"<?= $startStep === 2 ? '' : ' hidden' ?>>
      <div class="hf-reg-section-head">
        <h2 tabindex="-1">2. Data Pengiriman</h2>
        <p>Lengkapi kontak dan alamat utama agar pesanan mudah diantar.</p>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="hp">Nomor WhatsApp / HP <span class="hf-req">*</span></label>
          <input class="hf-input" id="hp" name="hp" type="tel" inputmode="tel" autocomplete="tel" placeholder="081234567890" value="<?= e($old('hp')) ?>" required>
          <span class="hf-field-help">Nomor akan dikonversi ke format 62.</span>
          <span class="hf-field-error" data-h="hp"></span>
        </div>

        <div class="hf-field">
          <label class="hf-label" for="galon">Jumlah galon dimiliki</label>
          <div class="hf-qty">
            <button type="button" data-d="-1" aria-label="Kurangi jumlah galon">&minus;</button>
            <input name="galon" id="galon" type="number" min="1" max="20" value="<?= e($old('galon') ?: '1') ?>">
            <button type="button" data-d="1" aria-label="Tambah jumlah galon">+</button>
          </div>
          <span class="hf-field-help">Dianggap dalam kondisi penuh saat ini.</span>
        </div>
      </div>

      <h3 class="hf-reg-group-title">Alamat Pengantaran</h3>
      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="prov">Provinsi</label>
          <select class="form-select" id="prov" name="prov" data-initial-value="<?= e($old('prov')) ?>"></select>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kota">Kota / Kabupaten</label>
          <select class="form-select" id="kota" name="kota" data-initial-value="<?= e($old('kota')) ?>"></select>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kec">Kecamatan</label>
          <select class="form-select" id="kec" name="kec" data-initial-value="<?= e($old('kec')) ?>"></select>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kel">Kelurahan</label>
          <select class="form-select" id="kel" name="kel" data-initial-value="<?= e($old('kel')) ?>"></select>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="rt">RT / RW</label>
          <input class="hf-input" id="rt" name="rt" placeholder="003 / 005" value="<?= e($old('rt')) ?>">
        </div>
        <div class="hf-field">
          <label class="hf-label" for="alamat">Alamat detail <span class="hf-req">*</span></label>
          <textarea class="hf-input" id="alamat" name="alamat" rows="2" maxlength="200" placeholder="Nama jalan, nomor rumah, patokan" required><?= e($old('alamat')) ?></textarea>
        </div>
      </div>

      <div class="hf-reg-actions">
        <button type="button" class="hf-btn hf-btn-outline" id="kembali"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</button>
        <button type="submit" class="hf-btn hf-btn-primary" id="daftarSelesai">Buat Akun Pelanggan</button>
      </div>
    </section>

    <div class="hf-login-links mt-3">
      <span>Ingin mendaftarkan depot air? <a href="<?= e(APP_BASE_URL . '/auth/register-depot.php') ?>">Daftar sebagai Pemilik Depot</a></span>
    </div>
  </form>
</div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
