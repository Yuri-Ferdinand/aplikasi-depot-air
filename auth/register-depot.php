<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extract_csrf_token($_POST);
    $ownerName = trim((string) ($_POST['nama_pemilik'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email_pemilik'] ?? '')));
    $password = (string) ($_POST['password_pemilik'] ?? '');
    $confirmation = (string) ($_POST['konfirmasi_password'] ?? '');
    $depotName = trim((string) ($_POST['nama_depot'] ?? ''));
    $phone = normalize_whatsapp((string) ($_POST['no_whatsapp'] ?? ''));
    $description = trim((string) ($_POST['deskripsi'] ?? ''));
    $address = trim(implode(', ', array_filter([
        trim((string) ($_POST['alamat_detail'] ?? '')),
        trim((string) ($_POST['rtrw'] ?? '')),
        trim((string) ($_POST['kelurahan'] ?? '')),
        trim((string) ($_POST['kecamatan'] ?? '')),
        trim((string) ($_POST['kota'] ?? '')),
        trim((string) ($_POST['provinsi'] ?? '')),
    ])));
    $jamBuka = trim((string) ($_POST['jam_buka'] ?? '08:00'));
    $jamTutup = trim((string) ($_POST['jam_tutup'] ?? '20:00'));
    $hours = $jamBuka . ' - ' . $jamTutup;
    $latRaw = trim((string) ($_POST['latitude'] ?? ''));
    $lngRaw = trim((string) ($_POST['longitude'] ?? ''));
    $latitude = is_numeric($latRaw) ? (float) $latRaw : null;
    $longitude = is_numeric($lngRaw) ? (float) $lngRaw : null;
    $hasValidCoords = $latitude !== null
        && $longitude !== null
        && $latitude >= -90.0 && $latitude <= 90.0
        && $longitude >= -180.0 && $longitude <= 180.0
        && !($latitude === 0.0 && $longitude === 0.0);
    $galonPrice = isset($_POST['harga_galon']) && is_numeric($_POST['harga_galon']) ? (int) $_POST['harga_galon'] : -1;
    $gasPrice = isset($_POST['harga_gas']) && is_numeric($_POST['harga_gas']) ? (int) $_POST['harga_gas'] : -1;

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (mb_strlen($ownerName) < 3 || mb_strlen($depotName) < 3) {
        $error = 'Nama pemilik dan nama depot minimal 3 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password) || $password !== $confirmation) {
        $error = 'Password minimal 8 karakter (memuat huruf dan angka) serta konfirmasi harus sama.';
    } elseif (!is_valid_whatsapp($phone)) {
        $error = 'Nomor WhatsApp depot tidak valid.';
    } elseif ($address === '') {
        $error = 'Alamat depot wajib diisi.';
    } elseif (!$hasValidCoords) {
        $error = 'Silakan pilih titik lokasi depot Anda pada peta.';
    } elseif ($galonPrice < 0 || $gasPrice < 0) {
        $error = 'Harga galon dan gas tidak boleh bernilai negatif.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'INSERT INTO users (nama, email, password, no_hp, alamat, role, aktif) VALUES (?, ?, ?, ?, ?, "depot", 1)');
            mysqli_stmt_bind_param($stmt, 'sssss', $ownerName, $email, $hashedPassword, $phone, $address);
            mysqli_stmt_execute($stmt);
            $ownerId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO depots (owner_id, nama_depot, deskripsi, alamat, latitude, longitude, no_telepon, jam_operasional, foto_usaha, status_verifikasi, status_operasional)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "", "menunggu", "buka")'
            );
            mysqli_stmt_bind_param($stmt, 'isssddss', $ownerId, $depotName, $description, $address, $latitude, $longitude, $phone, $hours);
            mysqli_stmt_execute($stmt);
            $depotId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO products (depot_id, jenis, nama_produk, harga, is_available)
                 VALUES (?, "galon", "Isi Ulang Air 19L", ?, 1), (?, "gas", "Gas LPG 3 kg", ?, 1)'
            );
            mysqli_stmt_bind_param($stmt, 'iiii', $depotId, $galonPrice, $depotId, $gasPrice);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            $success = 'Registrasi depot berhasil diajukan. Menunggu persetujuan admin.';
        } catch (mysqli_sql_exception $e) {
            mysqli_rollback($conn);
            if ($e->getCode() === 1062) {
                $error = 'Email sudah digunakan. Gunakan email lain atau silakan login.';
            } else {
                error_log('[auth/register-depot] ' . $e->getMessage());
                $error = 'Registrasi depot gagal. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Registrasi Depot';
$layout = 'auth';
$extraStyles = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css',
];
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js',
    APP_BASE_URL . '/assets/js/depot-map.js',
];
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
  <span class="hf-eyebrow">Registrasi Pemilik Depot</span>
  <h1>Buat Akun Pemilik Depot</h1>
  <p>Daftarkan usaha depot air Anda untuk mulai menerima pesanan pelanggan.</p>
</div>

<div class="hf-reg-shell">
  <aside class="hf-reg-aside">
    <div>
      <div class="hf-reg-aside-icon mb-3" aria-hidden="true"><i class="bi bi-shop"></i></div>
      <h2>Pendaftaran Depot</h2>
      <p>Lengkapi 4 bagian berikut untuk mengajukan verifikasi depot Anda.</p>
    </div>

    <ol class="hf-reg-steps" aria-label="Tahap registrasi depot">
      <li class="hf-reg-step active" data-depot-indicator="1" aria-current="step">
        <span class="hf-reg-step-num">1</span>
        <span>Akun Pemilik</span>
      </li>
      <li class="hf-reg-step" data-depot-indicator="2">
        <span class="hf-reg-step-num">2</span>
        <span>Informasi Depot</span>
      </li>
      <li class="hf-reg-step" data-depot-indicator="3">
        <span class="hf-reg-step-num">3</span>
        <span>Lokasi Depot</span>
      </li>
      <li class="hf-reg-step" data-depot-indicator="4">
        <span class="hf-reg-step-num">4</span>
        <span>Operasional &amp; Harga</span>
      </li>
    </ol>
  </aside>

  <form class="hf-reg-form-wrap" id="depotWizard" method="post" novalidate>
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
      <span><?= e($success) ?> <a href="<?= e(APP_BASE_URL . '/auth/login.php') ?>" class="fw-bold text-decoration-underline">Ke halaman login</a></span>
    </div>
    <?php endif; ?>

    <section data-depot-step="1" aria-labelledby="step-title-1">
      <div class="hf-reg-section-head">
        <h2 id="step-title-1" tabindex="-1">1. Akun Pemilik Depot</h2>
        <p>Buat akun utama untuk mengelola depot dan pesanan masuk.</p>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="nama_pemilik">Nama lengkap pemilik <span class="hf-req">*</span></label>
        <input type="text" id="nama_pemilik" name="nama_pemilik" class="hf-input" maxlength="100" autocomplete="name" placeholder="Masukkan nama pemilik" value="<?= e($_POST['nama_pemilik'] ?? '') ?>" required>
        <span class="hf-field-error" data-depot-err="nama_pemilik"></span>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="email_pemilik">Email <span class="hf-req">*</span></label>
        <input type="email" id="email_pemilik" name="email_pemilik" class="hf-input" autocomplete="email" placeholder="pemilik@contoh.com" value="<?= e($_POST['email_pemilik'] ?? '') ?>" required>
        <span class="hf-field-error" data-depot-err="email_pemilik"></span>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="password_pemilik">Password <span class="hf-req">*</span></label>
          <div class="hf-pw-wrap">
            <input type="password" id="password_pemilik" name="password_pemilik" class="hf-input" minlength="8" autocomplete="new-password" placeholder="Min. 8 karakter" required>
            <button type="button" class="hf-pw-toggle" data-show="password_pemilik">Tampilkan</button>
          </div>
          <span class="hf-field-help">Minimal 8 karakter, kombinasi huruf dan angka.</span>
          <span class="hf-field-error" data-depot-err="password_pemilik"></span>
        </div>

        <div class="hf-field">
          <label class="hf-label" for="konfirmasi_password">Konfirmasi password <span class="hf-req">*</span></label>
          <div class="hf-pw-wrap">
            <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="hf-input" autocomplete="new-password" placeholder="Ulangi password" required>
            <button type="button" class="hf-pw-toggle" data-show="konfirmasi_password">Tampilkan</button>
          </div>
          <span class="hf-field-error" data-depot-err="konfirmasi_password"></span>
        </div>
      </div>

      <div class="hf-reg-actions">
        <a href="<?= e(APP_BASE_URL . '/auth/login.php') ?>" class="hf-btn hf-btn-outline">Kembali ke Login</a>
        <button type="button" class="hf-btn hf-btn-primary" data-depot-next>Lanjut ke Informasi Depot <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>
    </section>

    <section data-depot-step="2" aria-labelledby="step-title-2" hidden>
      <div class="hf-reg-section-head">
        <h2 id="step-title-2" tabindex="-1">2. Informasi Depot</h2>
        <p>Lengkapi nama, nomor WhatsApp, dan deskripsi singkat depot Anda.</p>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="nama_depot">Nama depot <span class="hf-req">*</span></label>
        <input type="text" id="nama_depot" name="nama_depot" class="hf-input" maxlength="100" placeholder="mis. Depot Air Tirta Jaya" value="<?= e($_POST['nama_depot'] ?? '') ?>" required>
        <span class="hf-field-help">Nama yang akan tampil di pencarian depot pelanggan.</span>
        <span class="hf-field-error" data-depot-err="nama_depot"></span>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="no_whatsapp">Nomor WhatsApp depot <span class="hf-req">*</span></label>
        <input type="tel" id="no_whatsapp" name="no_whatsapp" class="hf-input" inputmode="tel" pattern="[0-9]{10,15}" placeholder="6281234567890" value="<?= e($_POST['no_whatsapp'] ?? '') ?>" required>
        <span class="hf-field-help">Gunakan format angka 10–15 digit tanpa spasi atau tanda hubung.</span>
        <span class="hf-field-error" data-depot-err="no_whatsapp"></span>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" class="hf-input" rows="4" maxlength="300" placeholder="Ceritakan layanan, area antar, dan keunggulan depot Anda"><?= e($_POST['deskripsi'] ?? '') ?></textarea>
        <div class="hf-char-row">
          <span class="hf-field-help mt-0">Maksimal 300 karakter</span>
          <span id="char-counter" class="hf-field-help mt-0" aria-live="polite">0 / 300</span>
        </div>
      </div>

      <div class="hf-reg-actions">
        <button type="button" class="hf-btn hf-btn-outline" data-depot-prev><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</button>
        <button type="button" class="hf-btn hf-btn-primary" data-depot-next>Lanjut ke Lokasi Depot <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>
    </section>

    <section data-depot-step="3" aria-labelledby="step-title-3" hidden>
      <div class="hf-reg-section-head">
        <h2 id="step-title-3" tabindex="-1">3. Lokasi Depot</h2>
        <p>Tentukan alamat lengkap depot agar pelanggan lebih mudah menemukannya.</p>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="provinsi">Provinsi <span class="hf-req">*</span></label>
          <select id="provinsi" name="provinsi" class="form-select" data-initial-value="<?= e($_POST['provinsi'] ?? '') ?>" required>
            <option value="">Memuat provinsi...</option>
          </select>
          <span class="hf-field-error" data-depot-err="provinsi"></span>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kota">Kota / Kabupaten <span class="hf-req">*</span></label>
          <select id="kota" name="kota" class="form-select" data-initial-value="<?= e($_POST['kota'] ?? '') ?>" required disabled>
            <option value="">Pilih kota / kabupaten</option>
          </select>
          <span class="hf-field-error" data-depot-err="kota"></span>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kecamatan">Kecamatan <span class="hf-req">*</span></label>
          <select id="kecamatan" name="kecamatan" class="form-select" data-initial-value="<?= e($_POST['kecamatan'] ?? '') ?>" required disabled>
            <option value="">Pilih kecamatan</option>
          </select>
          <span class="hf-field-error" data-depot-err="kecamatan"></span>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="kelurahan">Kelurahan <span class="hf-req">*</span></label>
          <select id="kelurahan" name="kelurahan" class="form-select" data-initial-value="<?= e($_POST['kelurahan'] ?? '') ?>" required disabled>
            <option value="">Pilih kelurahan</option>
          </select>
          <span class="hf-field-error" data-depot-err="kelurahan"></span>
        </div>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="rtrw">RT / RW</label>
          <input type="text" id="rtrw" name="rtrw" class="hf-input" placeholder="003 / 005" value="<?= e($_POST['rtrw'] ?? '') ?>">
        </div>
        <div class="hf-field">
          <label class="hf-label" for="alamat_detail">Alamat detail depot <span class="hf-req">*</span></label>
          <textarea id="alamat_detail" name="alamat_detail" class="hf-input" rows="2" maxlength="255" placeholder="Nama jalan, nomor bangunan / toko, patokan lokasi" required><?= e($_POST['alamat_detail'] ?? '') ?></textarea>
          <span class="hf-field-error" data-depot-err="alamat_detail"></span>
        </div>
      </div>

      <div class="hf-field">
        <span class="hf-label">Titik lokasi depot pada peta <span class="hf-req">*</span></span>
        <div class="hf-map-picker" data-depot-map-picker>
          <div class="hf-map-toolbar">
            <span class="small text-muted">Klik pada peta atau geser pin ke lokasi tepat depot Anda.</span>
            <button type="button" class="hf-btn hf-btn-outline hf-btn-sm" data-map-locate>
              <i class="bi bi-crosshair" aria-hidden="true"></i> Gunakan lokasi saya
            </button>
          </div>
          <div class="hf-map-canvas" data-map-canvas aria-label="Peta pilih lokasi depot"></div>
          <div class="hf-map-coords">
            <div>
              <label class="hf-label" for="latitude">Latitude</label>
              <input type="text" id="latitude" name="latitude" class="hf-input" data-map-lat readonly placeholder="Belum dipilih" value="<?= e($_POST['latitude'] ?? '') ?>" required>
            </div>
            <div>
              <label class="hf-label" for="longitude">Longitude</label>
              <input type="text" id="longitude" name="longitude" class="hf-input" data-map-lng readonly placeholder="Belum dipilih" value="<?= e($_POST['longitude'] ?? '') ?>" required>
            </div>
          </div>
          <div class="hf-map-status" data-map-status aria-live="polite"></div>
        </div>
        <span class="hf-field-error" data-depot-err="lokasi_peta"></span>
      </div>

      <div class="hf-reg-actions">
        <button type="button" class="hf-btn hf-btn-outline" data-depot-prev><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</button>
        <button type="button" class="hf-btn hf-btn-primary" data-depot-next>Lanjut ke Operasional <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>
    </section>

    <section data-depot-step="4" aria-labelledby="step-title-4" hidden>
      <div class="hf-reg-section-head">
        <h2 id="step-title-4" tabindex="-1">4. Operasional &amp; Harga</h2>
        <p>Atur jam buka depot dan daftar harga awal produk Anda.</p>
      </div>

      <h3 class="hf-reg-group-title mt-0">Jam Operasional</h3>
      <div class="hf-schedule-group" role="group" aria-label="Pilihan jadwal operasional">
        <button type="button" class="hf-schedule-btn active" data-schedule="semua">
          <i class="bi bi-check-circle-fill" aria-hidden="true"></i> Semua hari
        </button>
        <button type="button" class="hf-schedule-btn" data-schedule="hari">
          <i class="bi bi-calendar-week" aria-hidden="true"></i> Atur per hari
        </button>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="jam_buka">Jam buka</label>
          <input type="time" id="jam_buka" name="jam_buka" class="hf-input" value="<?= e($_POST['jam_buka'] ?? '08:00') ?>">
        </div>
        <div class="hf-field">
          <label class="hf-label" for="jam_tutup">Jam tutup</label>
          <input type="time" id="jam_tutup" name="jam_tutup" class="hf-input" value="<?= e($_POST['jam_tutup'] ?? '20:00') ?>">
        </div>
      </div>
      <span class="hf-field-help mb-3">Berlaku untuk Senin sampai Minggu.</span>

      <h3 class="hf-reg-group-title">Harga Produk</h3>
      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="harga_galon">Harga galon</label>
          <div class="hf-price-box">
            <span class="text-muted small fw-semibold" aria-hidden="true">Rp</span>
            <input type="number" id="harga_galon" name="harga_galon" min="0" value="<?= e($_POST['harga_galon'] ?? '5000') ?>">
            <span class="hf-price-unit">/ Galon</span>
          </div>
          <span class="hf-field-help">Harga per galon isi ulang.</span>
          <span class="hf-field-error" data-depot-err="harga_galon"></span>
        </div>

        <div class="hf-field">
          <label class="hf-label" for="harga_gas">Harga gas</label>
          <div class="hf-price-box">
            <span class="text-muted small fw-semibold" aria-hidden="true">Rp</span>
            <input type="number" id="harga_gas" name="harga_gas" min="0" value="<?= e($_POST['harga_gas'] ?? '22000') ?>">
            <span class="hf-price-unit">/ Gas</span>
          </div>
          <span class="hf-field-help">Harga per tabung gas 3 kg.</span>
          <span class="hf-field-error" data-depot-err="harga_gas"></span>
        </div>
      </div>

      <div class="hf-reg-actions">
        <button type="button" class="hf-btn hf-btn-outline" data-depot-prev><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali</button>
        <button type="submit" class="hf-btn hf-btn-primary">Ajukan Registrasi Depot</button>
      </div>
    </section>

    <div class="hf-login-links mt-3">
      <span>Mendaftar sebagai pelanggan biasa? <a href="<?= e(APP_BASE_URL . '/auth/daftar.php') ?>">Daftar sebagai Pelanggan</a></span>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
