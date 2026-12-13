<?php

$pageTitle = $pageTitle ?? 'Area Depot';
$activeMenu = $activeMenu ?? '';
$footerScripts = $footerScripts ?? ['https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js'];
$closeMain = true;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/depot-layout.css">
  <?php if (!empty($pageCss)): ?>
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/<?= $pageCss ?>">
  <?php endif; ?>
  <?php if ($activeMenu === 'dashboard'): ?>
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/dashboard-depot.css">
  <?php endif; ?>
</head>
<body>
<aside class="sidebar">
  <a class="sidebar-brand" href="/aplikasi-depot-air/pages/depot/dashboard.php">
    <span aria-hidden="true">💧</span>
    <span><span class="brand-title">Hydro Flow</span><span class="brand-sub">Area pemilik depot</span></span>
  </a>
  <nav class="sidebar-nav" aria-label="Navigasi depot">
    <a class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/depot/dashboard.php"><i class="bi bi-grid"></i> Dashboard</a>
    <a class="nav-link <?= $activeMenu === 'pengiriman' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/depot/data-pengiriman.php"><i class="bi bi-truck"></i> Data Pengiriman</a>
    <a class="nav-link <?= $activeMenu === 'riwayat' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/depot/riwayat-pengiriman.php"><i class="bi bi-clock-history"></i> Riwayat</a>
    <a class="nav-link <?= $activeMenu === 'profil' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/depot/profil.php"><i class="bi bi-person-circle"></i> Edit Profil</a>
  </nav>
  <div class="sidebar-bottom">
    <a class="btn btn-outline-secondary btn-logout w-100" href="/aplikasi-depot-air/pages/landing.php">Kembali ke beranda</a>
  </div>
</aside>
<main class="main-content">
  <header class="topbar justify-content-between">
    <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi">
      <i class="bi bi-list"></i>
    </button>
    <a class="topbar-user text-decoration-none" href="/aplikasi-depot-air/pages/depot/profil.php">
      <span class="user-avatar">D</span>
      <span class="user-name">Pemilik Depot</span>
    </a>
  </header>
  <script>
    const sidebarToggleButton = document.getElementById('sidebarToggle');
    const depotSidebar = document.querySelector('.sidebar');

    sidebarToggleButton.addEventListener('click', () => {
      depotSidebar.classList.toggle('show');
    });
  </script>
