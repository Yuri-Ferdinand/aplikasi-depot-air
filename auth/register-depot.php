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
                 VALUES (?, ?, ?, ?, NULL, NULL, ?, ?, "", "menunggu", "buka")'
            );
            mysqli_stmt_bind_param($stmt, 'isssss', $ownerId, $depotName, $description, $address, $phone, $hours);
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
$pageStylesheets = [
    'css/register-depot.css',
    'css/register-depot-2.css',
    'css/register-depot-3.css',
];
$layout = 'auth';
$useJakartaFont = true;
include __DIR__ . '/../layouts/header.php';
?>
    <header class="auth-page-header depot-auth-header">
        <a class="auth-brand" href="<?= e(APP_BASE_URL . '/landing.php') ?>" aria-label="Kembali ke beranda Hydro Flow">
            <span aria-hidden="true">💧</span>
            <b>Hydro Flow</b>
        </a>
        <a class="auth-login-link" href="login.php">Sudah punya akun? <b>Masuk</b></a>
    </header>

    <div class="auth-registration-heading depot-registration-heading">
        <span>Registrasi Pemilik Depot</span>
        <h1>Buat Akun Pemilik Depot</h1>
        <p>Daftarkan depot Anda dan mulai terima pesanan.</p>
    </div>

    <div class="card-container">
        <aside class="sidebar-section">
            <div class="water-icon-badge" aria-hidden="true">
                <svg width="22" height="26" viewBox="0 0 24 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2.5C12 2.5 4 12.8 4 19.2C4 23.6 7.6 27.2 12 27.2C16.4 27.2 20 23.6 20 19.2C20 12.8 12 2.5 12 2.5Z" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>

            <nav class="steps-nav" aria-label="Tahap registrasi depot">
                <div class="step-card active" data-depot-indicator="1" aria-current="step">
                    <span class="step-circle active">1</span>
                </div>
                <div class="step-card" data-depot-indicator="2">
                    <span class="step-circle">2</span>
                </div>
                <div class="step-card" data-depot-indicator="3">
                    <span class="step-circle">3</span>
                </div>
                <div class="step-card" data-depot-indicator="4">
                    <span class="step-circle">4</span>
                </div>
            </nav>
        </aside>

        <form class="form-section depot-form" id="depotWizard" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if ($error !== ''): ?><p class="registration-feedback" style="color:#b42318" role="alert"><?= e($error) ?></p><?php endif; ?>
            <?php if ($success !== ''): ?><p class="registration-feedback success" role="status"><?= e($success) ?> <a href="login.php">Login di sini</a></p><?php endif; ?>
            <section data-depot-step="1" aria-labelledby="step-title-1">
                <div class="form-header">
                    <h2 class="form-title" id="step-title-1" tabindex="-1">Akun Pemilik Depot</h2>
                    <p class="form-subtitle">Buat akun untuk mengelola depot dan pesanan.</p>
                </div>

                <div class="form-group">
                    <label for="nama_pemilik">Nama lengkap pemilik</label>
                    <input type="text" id="nama_pemilik" name="nama_pemilik" class="form-control" maxlength="100" autocomplete="name" required value="<?= e($_POST['nama_pemilik'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="email_pemilik">Email</label>
                    <input type="email" id="email_pemilik" name="email_pemilik" class="form-control" autocomplete="email" required value="<?= e($_POST['email_pemilik'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group flex-1">
                        <label for="password_pemilik">Password</label>
                        <input type="password" id="password_pemilik" name="password_pemilik" class="form-control" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="form-group flex-1">
                        <label for="konfirmasi_password">Konfirmasi password</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" autocomplete="new-password" required>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="login.php" class="btn-cancel">Batal</a>
                    <button type="button" class="btn-next" data-depot-next>Lanjut</button>
                </div>
            </section>

            <section data-depot-step="2" aria-labelledby="step-title-2" hidden>
                <div class="form-header">
                    <h2 class="form-title" id="step-title-2" tabindex="-1">Informasi Depot</h2>
                    <p class="form-subtitle">Lengkapi nama, kontak, dan deskripsi depot Anda.</p>
                </div>

                <div class="form-group">
                    <label for="nama_depot">Nama depot</label>
                    <input type="text" id="nama_depot" name="nama_depot" class="form-control" maxlength="100" placeholder="mis. Depot Air Tirta Jaya" required value="<?= e($_POST['nama_depot'] ?? '') ?>">
                    <span class="helper-text">Nama yang tampil di pencarian depot</span>
                </div>

                <div class="form-group">
                    <label for="no_whatsapp">Nomor WhatsApp depot</label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp" class="form-control" inputmode="tel" pattern="[0-9]{10,15}" placeholder="6281234567890" required value="<?= e($_POST['no_whatsapp'] ?? '') ?>">
                    <span class="helper-text">Gunakan format angka, tanpa spasi atau tanda hubung.</span>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control textarea-deskripsi" maxlength="300" placeholder="Ceritakan layanan, area antar, dan keunggulan depot Anda"><?= e($_POST['deskripsi'] ?? '') ?></textarea>
                    <div class="char-count-row">
                        <span class="helper-text">Maksimal 300 karakter</span>
                        <span id="char-counter" class="char-counter" aria-live="polite">0 / 300</span>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" data-depot-prev>Kembali</button>
                    <button type="button" class="btn-next" data-depot-next>Lanjut</button>
                </div>
            </section>

            <section data-depot-step="3" aria-labelledby="step-title-3" hidden>
                <div class="form-header">
                    <h2 class="form-title" id="step-title-3" tabindex="-1">Lokasi Depot</h2>
                    <p class="form-subtitle">Tentukan alamat lengkap depot agar pelanggan lebih mudah menemukannya.</p>
                </div>

                <div class="form-row">
                    <div class="form-group flex-1">
                        <label for="provinsi">Provinsi</label>
                        <input type="text" id="provinsi" name="provinsi" class="form-control" required value="<?= e($_POST['provinsi'] ?? '') ?>">
                    </div>
                    <div class="form-group flex-1">
                        <label for="kota">Kota / Kabupaten</label>
                        <input type="text" id="kota" name="kota" class="form-control" required value="<?= e($_POST['kota'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group flex-1">
                        <label for="kecamatan">Kecamatan</label>
                        <input type="text" id="kecamatan" name="kecamatan" class="form-control" required value="<?= e($_POST['kecamatan'] ?? '') ?>">
                    </div>
                    <div class="form-group flex-1">
                        <label for="kelurahan">Kelurahan</label>
                        <input type="text" id="kelurahan" name="kelurahan" class="form-control" required value="<?= e($_POST['kelurahan'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-row align-start">
                    <div class="form-group rtrw-col">
                        <label for="rtrw">RT / RW</label>
                        <input type="text" id="rtrw" name="rtrw" class="form-control" placeholder="003 / 005" value="<?= e($_POST['rtrw'] ?? '') ?>">
                    </div>
                    <div class="form-group flex-1">
                        <label for="alamat_detail">Alamat detail depot</label>
                        <textarea id="alamat_detail" name="alamat_detail" class="form-control textarea-detail" maxlength="255" placeholder="Nama jalan, nomor bangunan / toko, patokan lokasi" required><?= e($_POST['alamat_detail'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" data-depot-prev>Kembali</button>
                    <button type="button" class="btn-next" data-depot-next>Lanjut</button>
                </div>
            </section>

            <section data-depot-step="4" aria-labelledby="step-title-4" hidden>
                <div class="form-header">
                    <h2 class="form-title" id="step-title-4" tabindex="-1">Operasional &amp; Harga</h2>
                    <p class="form-subtitle">Atur jam operasional dan daftar harga produk depot Anda.</p>
                </div>

                <div class="schedule-section">
                    <span class="section-label">Jam Operasional</span>
                    <div class="schedule-toggle-group" role="group" aria-label="Pilihan jadwal operasional">
                        <button type="button" class="btn-toggle-schedule active" data-schedule="semua">
                            <span class="check-circle-icon" aria-hidden="true">✓</span> Semua hari
                        </button>
                        <button type="button" class="btn-toggle-schedule" data-schedule="hari">Atur per hari</button>
                    </div>

                    <div class="form-row">
                        <div class="form-group flex-1">
                            <label for="jam_buka">Jam buka</label>
                            <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="<?= e($_POST['jam_buka'] ?? '08:00') ?>">
                        </div>
                        <div class="form-group flex-1">
                            <label for="jam_tutup">Jam tutup</label>
                            <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="<?= e($_POST['jam_tutup'] ?? '20:00') ?>">
                        </div>
                    </div>
                    <span class="helper-text schedule-note">Berlaku untuk Senin sampai Minggu</span>
                </div>

                <div class="pricing-section">
                    <h3 class="section-subtitle">Harga Produk</h3>
                    <div class="form-row">
                        <div class="form-group flex-1">
                            <label for="harga_galon">Harga galon</label>
                            <div class="price-box">
                                <span aria-hidden="true">Rp</span>
                                <input type="number" id="harga_galon" name="harga_galon" class="price-input" min="0" value="<?= e($_POST['harga_galon'] ?? '5000') ?>">
                                <span class="price-unit">/ Galon</span>
                            </div>
                            <span class="helper-text">Harga per galon isi ulang</span>
                        </div>
                        <div class="form-group flex-1">
                            <label for="harga_gas">Harga gas</label>
                            <div class="price-box">
                                <span aria-hidden="true">Rp</span>
                                <input type="number" id="harga_gas" name="harga_gas" class="price-input" min="0" value="<?= e($_POST['harga_gas'] ?? '22000') ?>">
                                <span class="price-unit">/ Gas</span>
                            </div>
                            <span class="helper-text">Harga per tabung gas</span>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" data-depot-prev>Kembali</button>
                    <button type="submit" class="btn-submit-depot">Ajukan Registrasi Depot</button>
                </div>
                <p id="registrasiDepotFeedback" class="registration-feedback" role="status" hidden></p>
            </section>
        </form>
    </div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
