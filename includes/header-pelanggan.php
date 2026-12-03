<?php

$pageTitle = $pageTitle ?? 'Hydro Flow';
$activeMenu = $activeMenu ?? '';
$layoutMode = $layoutMode ?? 'app';
$footerScripts = $footerScripts ?? ['/PBL/assets/js/app.js', '/PBL/assets/js/auth.js'];
$closeMain = true;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
  <link rel="stylesheet" href="/PBL/assets/css/style.css">
  <link rel="stylesheet" href="/PBL/assets/css/auth.css">
</head>
<body class="<?= $layoutMode === 'wizard' ? 'wiz' : htmlspecialchars($layoutMode, ENT_QUOTES, 'UTF-8') ?>">
<?php if ($layoutMode === 'wizard'): ?>
  <header class="wiz-top">
    <div>
      <a class="brand" href="/PBL/pages/landing.php"><b>Hydro Flow</b></a>
      <a href="/PBL/pages/pelanggan/pemesanan.php">Kembali ke pemesanan</a>
    </div>
  </header>
  <main class="wiz-main">
<?php else: ?>
  <aside class="side">
    <a class="brand" href="/PBL/pages/landing.php">
      <span aria-hidden="true">💧</span><span><b>Hydro Flow</b><small>Area pelanggan</small></span>
    </a>
    <nav aria-label="Navigasi pelanggan">
      <a class="<?= $activeMenu === 'dashboard' ? 'on' : '' ?>" href="/PBL/pages/pelanggan/pemesanan.php">Dashboard</a>
      <a class="<?= $activeMenu === 'pemesanan' ? 'on' : '' ?>" href="/PBL/pages/pelanggan/pemesanan.php">Pemesanan</a>
      <a class="<?= $activeMenu === 'riwayat' ? 'on' : '' ?>" href="/PBL/pages/pelanggan/riwayat.php">Riwayat</a>
    </nav>
  </aside>
  <main class="main">
    <div class="top">
      <span class="user"><b>R</b> Jokowi</span>
    </div>
<?php endif; ?>
