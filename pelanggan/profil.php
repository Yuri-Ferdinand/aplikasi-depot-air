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
    } elseif ($password !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $error = 'Password baru minimal 8 karakter dan memuat huruf serta angka.';
    } elseif ($password !== '' && $password !== $confirm) {
        $error = 'Konfirmasi password baru tidak sama.';
    } else {
        try {
            if ($password !== '') {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, password = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
                );
                mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $email, $noHp, $alamat, $hashed, $userId);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
                );
                mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $email, $noHp, $alamat, $userId);
            }
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['name'] = $nama;
            $_SESSION['email'] = $email;
            $user['nama'] = $nama;
            $user['email'] = $email;
            $user['no_hp'] = $noHp;
            $user['alamat'] = $alamat;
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
$footerScripts = [APP_BASE_URL . '/assets/js/auth.js'];
include __DIR__ . '/../layouts/header.php';
?>

<section class="banner">
  <h1>Edit Profil Pelanggan</h1>
  <p>Perbarui data akun yang digunakan untuk pemesanan dan kontak pengiriman.</p>
</section>

<div class="profile-grid">
  <section class="card profile-card" aria-labelledby="profile-form-title">
    <h2 id="profile-form-title">Data Akun</h2>
    <p class="note">Kolom password boleh dikosongkan jika tidak ingin mengganti password.</p>

    <?php if ($error !== ''): ?>
    <div class="profile-feedback" style="background:#fdecea;color:#b42318;" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <div class="profile-feedback" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" action="profil.php" class="profile-form">
      <?= csrf_field() ?>
      <label for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" value="<?= e($user['nama']) ?>" maxlength="120" required>

      <div class="field-grid">
        <div>
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" maxlength="150" required>
        </div>
        <div>
          <label for="no_hp">Nomor WhatsApp / HP</label>
          <input type="tel" id="no_hp" name="no_hp" value="<?= e($user['no_hp']) ?>" pattern="[0-9+ ]{10,16}" required>
          <span class="field-help">Nomor akan dinormalisasi ke format 62.</span>
        </div>
      </div>

      <label for="alamat">Alamat pengiriman utama</label>
      <textarea id="alamat" name="alamat" rows="3" maxlength="255"><?= e($user['alamat'] ?? '') ?></textarea>

      <div class="field-grid">
        <div>
          <label for="password">Password baru</label>
          <input type="password" id="password" name="password" minlength="8" autocomplete="new-password">
          <span class="field-help">Minimal 8 karakter (huruf dan angka).</span>
        </div>
        <div>
          <label for="password_confirmation">Konfirmasi password baru</label>
          <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
      </div>

      <div class="profile-actions">
        <button type="reset" class="btn-out">Batal</button>
        <button type="submit" class="btn">Simpan Perubahan</button>
      </div>
    </form>
  </section>

  <aside class="card profile-summary">
    <div class="profile-avatar" aria-hidden="true"><?= e($avatarInitial) ?></div>
    <h2><?= e($user['nama']) ?></h2>
    <p>Pelanggan HydroFlow</p>
  </aside>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
