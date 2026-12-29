<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extract_csrf_token($_POST);
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $noHp = normalize_whatsapp((string) ($_POST['no_hp'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $jumlahGalonRaw = trim((string) ($_POST['jumlah_galon'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) {
        $error = 'Nama lengkap harus 3 sampai 120 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!is_valid_whatsapp($noHp)) {
        $error = 'Nomor WhatsApp / HP tidak valid. Contoh: 081234567890.';
    } elseif (!ctype_digit($jumlahGalonRaw) || (int) $jumlahGalonRaw < 0 || (int) $jumlahGalonRaw > 100) {
        $error = 'Jumlah galon yang dimiliki harus berupa angka bulat antara 0 sampai 100.';
    } elseif ($password !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $error = 'Password baru minimal 8 karakter dan memuat huruf serta angka.';
    } elseif ($password !== '' && $password !== $confirm) {
        $error = 'Konfirmasi password baru tidak sama.';
    } else {
        $jumlahGalon = (int) $jumlahGalonRaw;
        try {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, jumlah_galon = ?, password = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
                );
                mysqli_stmt_bind_param($stmt, 'ssssisi', $nama, $email, $noHp, $alamat, $jumlahGalon, $hashed, $userId);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, jumlah_galon = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
                );
                mysqli_stmt_bind_param($stmt, 'ssssii', $nama, $email, $noHp, $alamat, $jumlahGalon, $userId);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['name'] = $nama;
            $_SESSION['email'] = $email;
            $user['nama'] = $nama;
            $user['email'] = $email;
            $user['no_hp'] = $noHp;
            $user['alamat'] = $alamat;
            $user['jumlah_galon'] = $jumlahGalon;
            $success = 'Perubahan profil berhasil disimpan.';
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $error = 'Email tersebut sudah digunakan oleh akun lain.';
            } else {
                error_log('[pelanggan/profil] ' . $e->getMessage());
                $error = 'Gagal menyimpan perubahan profil. Silakan coba lagi.';
            }
        }
    }
}

$avatarInitial = strtoupper(mb_substr(trim((string) $user['nama']), 0, 1) ?: 'P');

$pageTitle = 'Edit Profil';
$activeMenu = 'profil';
$layout = 'pelanggan';
include __DIR__ . '/../layouts/header.php';
?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Pengaturan akun</span>
    <h1>Edit Profil Pelanggan</h1>
    <p>Perbarui data akun yang digunakan untuk pemesanan dan kontak pengiriman.</p>
  </div>
</section>

<div class="hf-profile-grid">
  <section class="hf-card" aria-labelledby="profile-form-title">
    <div class="hf-card-header">
      <div>
        <h2 id="profile-form-title">Data Akun</h2>
        <p>Kolom password boleh dikosongkan jika tidak ingin mengganti password.</p>
      </div>
    </div>

    <?php if ($error !== ''): ?>
    <div class="hf-alert is-danger" role="alert">
      <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
      <span><?= e($error) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <div class="hf-alert is-success" role="status">
      <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
      <span><?= e($success) ?></span>
    </div>
    <?php endif; ?>

    <form method="post" action="profil.php">
      <?= csrf_field() ?>
      <div class="hf-field">
        <label class="hf-label" for="nama">Nama lengkap</label>
        <input class="hf-input" type="text" id="nama" name="nama" value="<?= e($user['nama']) ?>" maxlength="120" required>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="email">Email</label>
          <input class="hf-input" type="email" id="email" name="email" value="<?= e($user['email']) ?>" maxlength="150" required>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="no_hp">Nomor WhatsApp / HP</label>
          <input class="hf-input" type="tel" id="no_hp" name="no_hp" value="<?= e($user['no_hp']) ?>" pattern="[0-9+ ]{10,16}" required>
          <span class="hf-field-help">Nomor akan dinormalisasi ke format 62.</span>
        </div>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="alamat">Alamat pengiriman utama</label>
        <textarea class="hf-input" id="alamat" name="alamat" rows="3" maxlength="255"><?= e($user['alamat'] ?? '') ?></textarea>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="jumlah_galon">Jumlah galon yang dimiliki</label>
        <input class="hf-input" type="number" id="jumlah_galon" name="jumlah_galon" min="0" max="100" step="1" value="<?= e((string) ($user['jumlah_galon'] ?? 1)) ?>" required>
        <span class="hf-field-help">Jumlah total galon yang Anda miliki saat ini (0–100).</span>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="password">Password baru</label>
          <input class="hf-input" type="password" id="password" name="password" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tetap">
          <span class="hf-field-help">Minimal 8 karakter (huruf dan angka).</span>
        </div>
        <div class="hf-field">
          <label class="hf-label" for="password_confirmation">Konfirmasi password baru</label>
          <input class="hf-input" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password baru">
        </div>
      </div>

      <div class="hf-reg-actions">
        <button type="reset" class="hf-btn hf-btn-outline">Batal</button>
        <button type="submit" class="hf-btn hf-btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </section>

  <aside class="hf-card hf-profile-aside">
    <div class="hf-profile-avatar-lg" aria-hidden="true"><?= e($avatarInitial) ?></div>
    <span class="hf-eyebrow">Akun Pelanggan</span>
    <h2 class="h5 fw-bold mb-1"><?= e($user['nama']) ?></h2>
    <p class="text-muted small mb-3"><?= e($user['email']) ?></p>
    <span class="hf-badge is-primary">
      <i class="bi bi-droplet-fill" aria-hidden="true"></i>
      <?= (int) ($user['jumlah_galon'] ?? 1) ?> Galon Dimiliki
    </span>
  </aside>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
