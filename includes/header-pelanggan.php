<?php

$pageTitle = $pageTitle ?? 'Hydro Flow';
$activeMenu = $activeMenu ?? '';
$layoutMode = $layoutMode ?? 'app';
$footerScripts = $footerScripts ?? ['/aplikasi-depot-air/assets/js/app.js', '/aplikasi-depot-air/assets/js/auth.js'];
$closeMain = true;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/style.css">
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/auth.css">
</head>
<body class="<?= $layoutMode === 'wizard' ? 'wiz' : htmlspecialchars($layoutMode, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($layoutMode === 'wizard'): ?>
  <header class="wiz-top">
    <div>
      <a class="brand" href="/aplikasi-depot-air/pages/landing.php"><b>Hydro Flow</b></a>
      <a href="/aplikasi-depot-air/pages/pelanggan/pemesanan.php">Kembali ke pemesanan</a>
    </div>
  </header>
  <main class="wiz-main">
<?php else: ?>
  <aside class="side">
    <a class="brand" href="/aplikasi-depot-air/pages/landing.php">
      <span aria-hidden="true">💧</span><span><b>Hydro Flow</b><small>Area pelanggan</small></span>
    </a>
    <nav aria-label="Navigasi pelanggan">
      <a class="<?= $activeMenu === 'dashboard' ? 'on' : '' ?>" href="/aplikasi-depot-air/pages/pelanggan/dashboard.php">Dashboard</a>
      <a class="<?= $activeMenu === 'pemesanan' ? 'on' : '' ?>" href="/aplikasi-depot-air/pages/pelanggan/pemesanan.php">Pemesanan</a>
      <a class="<?= $activeMenu === 'riwayat' ? 'on' : '' ?>" href="/aplikasi-depot-air/pages/pelanggan/riwayat.php">Riwayat</a>
      <a class="<?= $activeMenu === 'pengingat' ? 'on' : '' ?>" href="/aplikasi-depot-air/pages/pelanggan/pengingat.php">Pengingat</a>
      <a class="<?= $activeMenu === 'profil' ? 'on' : '' ?>" href="/aplikasi-depot-air/pages/pelanggan/profil.php">Edit Profil</a>
    </nav>
  </aside>
  <main class="main">
    <div class="top">
      <a class="user" href="/aplikasi-depot-air/pages/pelanggan/profil.php"><b>R</b>Raihan Nawawi</a>
    </div>
<?php endif; ?>
