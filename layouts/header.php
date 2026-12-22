<?php
// ================================
// TODO BACKEND — Layout header
// ================================
//
// 1. Ambil nama pengguna dari session atau helper current_user() yang aman.
//
// 2. Pastikan judul, layout, stylesheet, dan role tidak dapat dimanipulasi request.
//
// 3. Gunakan escape output untuk nama, inisial, dan seluruh data session.
//
// 4. Navigasi admin/depot/pelanggan hanya ditampilkan sesuai role.
//
// Pengujian:
//
// 5. Uji session valid, session rusak, role salah, dan karakter HTML pada nama pengguna.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$layout = $layout ?? 'landing';
$pageTitle = $pageTitle ?? 'Hydro Flow';
$activeMenu = $activeMenu ?? '';
$bodyClass = $bodyClass ?? '';
$pageStylesheets = $pageStylesheets ?? ['css/auth.css'];
$useJakartaFont = $useJakartaFont ?? false;
$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';

$defaultScripts = match ($layout) {
    'admin' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
        $baseUrl . '/assets/js/app.js',
    ],
    'depot' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    ],
    'pelanggan', 'wizard' => [
        $baseUrl . '/assets/js/app.js',
        $baseUrl . '/assets/js/auth.js',
    ],
    default => [
        $baseUrl . '/assets/js/auth.js',
    ],
};
$footerScripts = $footerScripts ?? $defaultScripts;
$closeMain = in_array($layout, ['admin', 'depot', 'pelanggan', 'wizard'], true);

$resolvedBodyClass = match ($layout) {
    'landing' => 'land',
    'admin' => 'admin-page',
    'pelanggan' => 'app',
    'wizard' => 'wiz',
    default => $bodyClass,
};

$titleSuffix = $layout === 'admin' ? 'HydroFlow' : 'Hydro Flow';
$sessionUser = function_exists('current_user') ? current_user() : null;
$displayName = $sessionUser['nama'] ?? $_SESSION['name'] ?? match ($layout) {
    'admin' => 'Admin HydroFlow',
    'depot' => 'Pemilik Depot',
    default => 'Pelanggan',
};
$avatarInitial = strtoupper(substr(trim($displayName), 0, 1) ?: 'U');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= $titleSuffix ?></title>
<?php if ($layout === 'auth'): ?>
  <?php if ($useJakartaFont): ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <?php endif; ?>
  <?php foreach ($pageStylesheets as $stylesheet): ?>
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/<?= htmlspecialchars(ltrim($stylesheet, '/'), ENT_QUOTES, 'UTF-8') ?>?v=20261217">
  <?php endforeach; ?>
<?php elseif ($layout === 'landing'): ?>
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
<?php elseif ($layout === 'admin'): ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/admin.css">
<?php elseif ($layout === 'depot'): ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/depot-layout.css">
  <?php if (!empty($pageCss)): ?>
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/<?= htmlspecialchars(ltrim($pageCss, '/'), ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <?php if ($activeMenu === 'dashboard'): ?>
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/dashboard-depot.css">
  <?php endif; ?>
<?php elseif ($layout === 'pelanggan' || $layout === 'wizard'): ?>
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/auth.css">
<?php endif; ?>
</head>
<body<?= $resolvedBodyClass !== '' ? ' class="' . htmlspecialchars($resolvedBodyClass, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
<?php if ($layout === 'landing'): ?>
<header class="nav">
  <div class="wrap">
    <a class="brand" href="<?= $baseUrl ?>/landing.php">
      <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16 3C11 10 7 14 7 19a9 9 0 0 0 18 0c0-5-4-9-9-16z" fill="#3f8de0"/>
      </svg>
      <b>Hydro Flow</b>
    </a>
    <nav aria-label="Navigasi utama">
      <a href="<?= $baseUrl ?>/landing.php">Beranda</a>
      <a href="#info">Information</a>
    </nav>
    <a class="btn-pill" href="<?= $baseUrl ?>/auth/login.php">Login</a>
  </div>
</header>
<?php elseif ($layout === 'admin'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="admin-main">
  <header class="admin-topbar">
    <button class="btn btn-outline-secondary d-lg-none" id="adminSidebarToggle" type="button" aria-label="Buka navigasi admin">
      <i class="bi bi-list"></i>
    </button>
    <div class="admin-user">
      <span class="admin-avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
      <span><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </header>
<?php elseif ($layout === 'depot'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
  <header class="topbar justify-content-between">
    <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi">
      <i class="bi bi-list"></i>
    </button>
    <a class="topbar-user text-decoration-none" href="<?= $baseUrl ?>/depot/profil.php">
      <span class="user-avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
      <span class="user-name"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
    </a>
  </header>
  <script>
    const sidebarToggleButton = document.getElementById('sidebarToggle');
    const depotSidebar = document.querySelector('.sidebar');

    sidebarToggleButton?.addEventListener('click', () => {
      depotSidebar?.classList.toggle('show');
    });
  </script>
<?php elseif ($layout === 'wizard'): ?>
  <header class="wiz-top">
    <div>
      <a class="brand" href="<?= $baseUrl ?>/landing.php"><b>Hydro Flow</b></a>
      <a href="<?= $baseUrl ?>/pelanggan/pemesanan.php">Kembali ke pemesanan</a>
    </div>
  </header>
  <main class="wiz-main">
<?php elseif ($layout === 'pelanggan'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="top">
      <a class="user" href="<?= $baseUrl ?>/pelanggan/profil.php"><b><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></b><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></a>
    </div>
<?php endif; ?>
