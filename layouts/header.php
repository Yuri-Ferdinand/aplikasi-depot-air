<?php
declare(strict_types=1);

$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$allowedLayouts = ['landing', 'auth', 'admin', 'depot', 'pelanggan', 'wizard'];
$layout = in_array($layout ?? 'landing', $allowedLayouts, true) ? (string) ($layout ?? 'landing') : 'landing';
$pageTitle = (string) ($pageTitle ?? 'Hydro Flow');
$activeMenu = (string) ($activeMenu ?? '');
$bodyClass = preg_replace('/[^a-zA-Z0-9 _-]/', '', (string) ($bodyClass ?? '')) ?? '';
$useJakartaFont = (bool) ($useJakartaFont ?? false);

$sanitizeAssetPath = static function (string $path): ?string {
    $trimmed = ltrim(trim($path), '/');
    if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, ':')) {
        return null;
    }
    return $trimmed;
};

$rawStylesheets = is_array($pageStylesheets ?? null) ? $pageStylesheets : ['css/auth.css'];
$pageStylesheets = array_values(array_filter(array_map($sanitizeAssetPath, $rawStylesheets)));
$pageCss = isset($pageCss) && is_string($pageCss) ? $sanitizeAssetPath($pageCss) : null;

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
$footerScripts = is_array($footerScripts ?? null) ? $footerScripts : $defaultScripts;
$closeMain = in_array($layout, ['admin', 'depot', 'pelanggan', 'wizard'], true);

$resolvedBodyClass = match ($layout) {
    'landing' => 'land',
    'admin' => 'admin-page',
    'pelanggan' => 'app',
    'wizard' => 'wiz',
    default => $bodyClass,
};

$sessionUser = function_exists('current_user') ? current_user() : null;
$sessionRole = $sessionUser['role'] ?? null;

$titleSuffix = $layout === 'admin' ? 'HydroFlow' : 'Hydro Flow';
$displayName = trim((string) ($sessionUser['nama'] ?? ''));
if ($displayName === '') {
    $displayName = match ($sessionRole ?? $layout) {
        'admin' => 'Admin HydroFlow',
        'depot' => 'Pemilik Depot',
        default => 'Pelanggan',
    };
}
$avatarInitial = strtoupper(mb_substr($displayName, 0, 1) ?: 'U');
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($titleSuffix, ENT_QUOTES, 'UTF-8') ?></title>
<?php if ($layout === 'auth'): ?>
  <?php if ($useJakartaFont): ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <?php endif; ?>
  <?php foreach ($pageStylesheets as $stylesheet): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/' . $stylesheet, ENT_QUOTES, 'UTF-8') ?>?v=20261217">
  <?php endforeach; ?>
<?php elseif ($layout === 'landing'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/auth.css', ENT_QUOTES, 'UTF-8') ?>">
<?php elseif ($layout === 'admin'): ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/admin.css', ENT_QUOTES, 'UTF-8') ?>">
<?php elseif ($layout === 'depot'): ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/depot-layout.css', ENT_QUOTES, 'UTF-8') ?>">
  <?php if ($pageCss !== null): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/' . $pageCss, ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
  <?php if ($activeMenu === 'dashboard'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/dashboard-depot.css', ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>
<?php elseif ($layout === 'pelanggan' || $layout === 'wizard'): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/style.css', ENT_QUOTES, 'UTF-8') ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/auth.css', ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
</head>
<body<?= $resolvedBodyClass !== '' ? ' class="' . htmlspecialchars($resolvedBodyClass, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
<?php if ($layout === 'landing'): ?>
<header class="nav">
  <div class="wrap">
    <a class="brand" href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">
      <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16 3C11 10 7 14 7 19a9 9 0 0 0 18 0c0-5-4-9-9-16z" fill="#3f8de0"/>
      </svg>
      <b>Hydro Flow</b>
    </a>
    <nav aria-label="Navigasi utama">
      <a href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">Beranda</a>
      <a href="#info">Information</a>
    </nav>
    <a class="btn-pill" href="<?= htmlspecialchars($baseUrl . '/auth/login.php', ENT_QUOTES, 'UTF-8') ?>">Login</a>
  </div>
</header>
<?php elseif ($layout === 'admin' && $sessionRole === 'admin'): ?>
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
<?php elseif ($layout === 'depot' && $sessionRole === 'depot'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<main class="main-content">
  <header class="topbar justify-content-between">
    <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button" aria-label="Buka navigasi">
      <i class="bi bi-list"></i>
    </button>
    <a class="topbar-user text-decoration-none" href="<?= htmlspecialchars($baseUrl . '/depot/profil.php', ENT_QUOTES, 'UTF-8') ?>">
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
<?php elseif ($layout === 'wizard' && $sessionRole === 'pelanggan'): ?>
  <header class="wiz-top">
    <div>
      <a class="brand" href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>"><b>Hydro Flow</b></a>
      <a href="<?= htmlspecialchars($baseUrl . '/pelanggan/pemesanan.php', ENT_QUOTES, 'UTF-8') ?>">Kembali ke pemesanan</a>
    </div>
  </header>
  <main class="wiz-main">
<?php elseif ($layout === 'pelanggan' && $sessionRole === 'pelanggan'): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
  <main class="main">
    <div class="top">
      <a class="user" href="<?= htmlspecialchars($baseUrl . '/pelanggan/profil.php', ENT_QUOTES, 'UTF-8') ?>"><b><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></b><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></a>
    </div>
<?php endif; ?>
