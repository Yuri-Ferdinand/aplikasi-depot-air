<?php
$pageTitle = 'Login';
include __DIR__ . '/../../includes/header-auth.php';
?>
<div class="split">
  <div class="water" aria-hidden="true"></div>
  <main class="side-form">
    <form id="formLogin" class="lf">
      <h1>Login Form</h1>
      <p class="sub">Masuk ke halaman dashboard</p>

      <label for="username">Username</label>
      <input id="username" name="username" required autocomplete="username">

      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">

      <button type="button" class="btn">Login</button>

      <p class="c">Belum punya akun? <a href="/aplikasi-depot-air/pages/auth/daftar.php">Daftar Akun</a></p>
      <p class="c"><a href="/aplikasi-depot-air/pages/auth/register-depot.php">Daftar sebagai pemilik depot</a></p>
      <hr>
      <p class="c small">©Aplikasi Pengelolaan Depot Air - 2026</p>
    </form>
  </main>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
