<?php
$pageTitle = $pageTitle ?? 'Admin';
$activeMenu = $activeMenu ?? '';
$footerScripts = $footerScripts ?? [
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    '/aplikasi-depot-air/assets/js/app.js',
];
$closeMain = true;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | HydroFlow</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/admin.css">
</head>
<body class="admin-page">
<?php include __DIR__ . '/sidebar-admin.php'; ?>
<main class="admin-main">
  <header class="admin-topbar">
    <button class="btn btn-outline-secondary d-lg-none" id="adminSidebarToggle" type="button" aria-label="Buka navigasi admin">
      <i class="bi bi-list"></i>
    </button>
    <div class="admin-user">
      <span class="admin-avatar">A</span>
      <span>Admin HydroFlow</span>
    </div>
  </header>
