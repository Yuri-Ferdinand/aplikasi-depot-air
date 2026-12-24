<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

// Redirect users who already have an active session.
$activeUser = current_user();
if ($activeUser !== null) {
    header('Location: ' . APP_BASE_URL . role_dashboard_path($activeUser['role']));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = extract_csrf_token($_POST);
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba login kembali.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Email dan password wajib diisi dengan format yang valid.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, nama, email, password, role, aktif FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$user || (int) $user['aktif'] !== 1 || !password_verify($password, (string) $user['password'])) {
            $error = 'Email atau password salah, atau akun sedang dinonaktifkan.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['name'] = (string) $user['nama'];
            $_SESSION['email'] = (string) $user['email'];
            $_SESSION['role'] = (string) $user['role'];

            header('Location: ' . APP_BASE_URL . role_dashboard_path((string) $user['role']));
            exit;
        }
    }
}

$pageTitle = 'Login';
$layout = 'auth';
include __DIR__ . '/../layouts/header.php';
?>
<div class="hf-login-split">
  <section class="hf-login-visual">
    <a class="hf-landing-brand" href="<?= e(APP_BASE_URL . '/landing.php') ?>">
      <span class="hf-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
      <span>Hydro Flow</span>
    </a>
    <div>
      <h2>Kelola pesanan galon &amp; gas lebih praktis.</h2>
      <p>Satu aplikasi terpadu untuk pelanggan, pemilik depot, dan admin dalam memantau pengiriman air isi ulang.</p>
    </div>
    <small class="opacity-75">&copy; 2026 Hydro Flow</small>
  </section>

  <main class="hf-login-panel">
    <form id="formLogin" class="hf-login-box" method="post">
      <?= csrf_field() ?>
      <h1>Masuk ke Akun</h1>
      <p class="hf-login-sub">Masukkan email dan password Anda untuk membuka dashboard.</p>

      <?php if ($error !== ''): ?>
      <div class="hf-alert is-danger" role="alert">
        <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <div class="hf-field">
        <label class="hf-label" for="username">Email</label>
        <input class="hf-input" id="username" name="email" type="email" required autocomplete="username" placeholder="nama@contoh.com" value="<?= e($_POST['email'] ?? '') ?>">
      </div>

      <div class="hf-field">
        <label class="hf-label" for="password">Password</label>
        <div class="hf-pw-wrap">
          <input class="hf-input" id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password">
          <button type="button" class="hf-pw-toggle" data-show="password">Tampilkan</button>
        </div>
      </div>

      <button type="submit" class="hf-btn hf-btn-primary hf-btn-block mt-3">Login</button>

      <div class="hf-login-links">
        <span>Belum punya akun? <a href="<?= e(APP_BASE_URL . '/auth/daftar.php') ?>">Daftar sebagai Pelanggan</a></span>
        <span>Ingin mendaftarkan usaha? <a href="<?= e(APP_BASE_URL . '/auth/register-depot.php') ?>">Daftar sebagai Pemilik Depot</a></span>
      </div>
    </form>
  </main>
</div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
