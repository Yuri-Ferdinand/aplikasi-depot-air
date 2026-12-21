<?php
require_once __DIR__ . '/../includes/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare($conn, 'SELECT id, nama, email, password, role, aktif FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if (!$user || !$user['aktif']) {
        $error = 'Email atau password salah.';
    } elseif (!password_verify($password, $user['password'])) {
        $error = 'Email atau password salah.';
    } else {
        session_start();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['name'] = $user['nama'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        $targets = [
            'pelanggan' => '/pelanggan/dashboard.php',
            'depot' => '/depot/dashboard.php',
            'admin' => '/admin/dashboard.php',
        ];
        header('Location: /aplikasi-depot-air' . ($targets[$user['role']] ?? '/'));
        exit;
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
      <h1>Login Form</h1>
      <p class="sub">Masuk ke halaman dashboard</p>

      <?php if ($error !== ''): ?>
      <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <label for="username">Email</label>
      <input id="username" name="email" type="email" required autocomplete="username" value="<?= htmlspecialchars($_POST['email'] ?? $_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">

      <button type="submit" class="btn">Login</button>

      <p class="c">Belum punya akun? <a href="/aplikasi-depot-air/auth/daftar.php">Daftar Akun</a></p>
      <p class="c"><a href="/aplikasi-depot-air/auth/register-depot.php">Daftar sebagai pemilik depot</a></p>
      <hr>
      <p class="c small">©Aplikasi Pengelolaan Depot Air - 2026</p>
    </form>
  </main>
</div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
