<?php
declare(strict_types=1);

$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$allowedLayouts = ['landing', 'auth', 'admin', 'depot', 'pelanggan', 'wizard'];
$layout = in_array($layout ?? 'landing', $allowedLayouts, true) ? (string) ($layout ?? 'landing') : 'landing';
$pageTitle = (string) ($pageTitle ?? 'Hydro Flow');
$activeMenu = (string) ($activeMenu ?? '');
$bodyClass = preg_replace('/[^a-zA-Z0-9 _-]/', '', (string) ($bodyClass ?? '')) ?? '';

$sessionUser = function_exists('current_user') ? current_user() : null;
$sessionRole = $sessionUser['role'] ?? null;

$isAppLayout = in_array($layout, ['admin', 'depot', 'pelanggan'], true) && $sessionRole === $layout;

$defaultScripts = match ($layout) {
    'admin', 'depot', 'pelanggan' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
        $baseUrl . '/assets/js/app.js',
    ],
    'auth' => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
        $baseUrl . '/assets/js/auth.js',
    ],
    default => [
        'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    ],
};
$footerScripts = is_array($footerScripts ?? null) ? $footerScripts : $defaultScripts;
$closeMain = $isAppLayout;

$resolvedBodyClass = trim(match ($layout) {
    'auth' => 'hf-auth-body ' . $bodyClass,
    'landing' => 'hf-landing-body ' . $bodyClass,
    default => 'hf-app-body ' . $bodyClass,
});

$displayName = trim((string) ($sessionUser['nama'] ?? ''));
if ($displayName === '') {
    $displayName = match ($sessionRole ?? $layout) {
        'admin' => 'Admin Hydro Flow',
        'depot' => 'Pemilik Depot',
        default => 'Pelanggan',
    };
}
$avatarInitial = strtoupper(mb_substr($displayName, 0, 1) ?: 'U');

$profileHref = match ($sessionRole ?? $layout) {
    'depot' => $baseUrl . '/depot/profil.php',
    'pelanggan' => $baseUrl . '/pelanggan/profil.php',
    default => '',
};
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . '/assets/css/main.css', ENT_QUOTES, 'UTF-8') ?>?v=20261224">
<?php
$rawExtraStyles = is_array($extraStyles ?? null) ? $extraStyles : [];
foreach ($rawExtraStyles as $styleHref) {
    if (!is_string($styleHref)) {
        continue;
    }
    $trimmedStyle = trim($styleHref);
    if ($trimmedStyle === '') {
        continue;
    }
    if ((str_starts_with($trimmedStyle, '/') && !str_starts_with($trimmedStyle, '//') && !str_contains($trimmedStyle, '..'))
        || preg_match('#^https://cdn\.jsdelivr\.net/#i', $trimmedStyle)) {
        echo '  <link rel="stylesheet" href="' . htmlspecialchars($trimmedStyle, ENT_QUOTES, 'UTF-8') . '">' . "\n";
    }
}
?>
</head>
<body<?= $resolvedBodyClass !== '' ? ' class="' . htmlspecialchars($resolvedBodyClass, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
<?php if ($layout === 'landing'): ?>
<header class="hf-landing-nav">
  <div class="hf-landing-wrap hf-landing-nav-inner">
    <a class="hf-landing-brand" href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">
      <span class="hf-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
      <span>Hydro Flow</span>
    </a>
    <nav class="hf-landing-links" aria-label="Navigasi utama">
      <a href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">Beranda</a>
      <a href="#info">Informasi</a>
      <a href="#fitur">Fitur</a>
    </nav>
    <a class="hf-btn hf-btn-primary hf-btn-sm" href="<?= htmlspecialchars($baseUrl . '/auth/login.php', ENT_QUOTES, 'UTF-8') ?>">Login</a>
  </div>
</header>
<?php elseif ($isAppLayout): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="hf-sidebar-backdrop" id="hfSidebarBackdrop" aria-hidden="true"></div>
<div class="hf-main">
  <header class="hf-topbar">
    <div class="hf-topbar-left">
      <button class="hf-menu-toggle" id="hfSidebarToggle" type="button" aria-label="Buka navigasi" aria-controls="hfSidebar" aria-expanded="false">
        <i class="bi bi-list"></i>
      </button>
      <span class="hf-topbar-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <?php if ($profileHref !== ''): ?>
    <a class="hf-user-pill" href="<?= htmlspecialchars($profileHref, ENT_QUOTES, 'UTF-8') ?>">
      <span class="hf-avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
      <span><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
    </a>
    <?php else: ?>
    <div class="hf-user-pill">
      <span class="hf-avatar"><?= htmlspecialchars($avatarInitial, ENT_QUOTES, 'UTF-8') ?></span>
      <span><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <?php endif; ?>
  </header>
  <main class="hf-content">
<?php endif; ?>
