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
<div class="split">
  <div class="water" aria-hidden="true"></div>
  <main class="side-form">
    <form id="formLogin" class="lf" method="post">
      <?= csrf_field() ?>
      <h1>Login Form</h1>
      <p class="sub">Masuk ke halaman dashboard</p>

      <?php if ($error !== ''): ?>
      <p class="auth-error" role="alert"><?= e($error) ?></p>
      <?php endif; ?>

      <label for="username">Email</label>
      <input id="username" name="email" type="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>">

      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">

      <button type="submit" class="btn">Login</button>

      <p class="c">Belum punya akun? <a href="<?= e(APP_BASE_URL . '/auth/daftar.php') ?>">Daftar Akun</a></p>
      <p class="c"><a href="<?= e(APP_BASE_URL . '/auth/register-depot.php') ?>">Daftar sebagai pemilik depot</a></p>
      <hr>
      <p class="c small">©Aplikasi Pengelolaan Depot Air - 2026</p>
    </form>
  </main>
</div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
