<?php

$pageTitle = $pageTitle ?? 'Beranda';
$footerScripts = $footerScripts ?? ['/aplikasi-depot-air/assets/js/auth.js'];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
  <link rel="stylesheet" href="/aplikasi-depot-air/assets/css/auth.css">
</head>
<body class="land">
<header class="nav">
  <div class="wrap">
    <a class="brand" href="/aplikasi-depot-air/pages/landing.php">
      <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
        <path d="M16 3C11 10 7 14 7 19a9 9 0 0 0 18 0c0-5-4-9-9-16z" fill="#3f8de0"/>
      </svg>
      <b>Hydro Flow</b>
    </a>
    <nav aria-label="Navigasi utama">
      <a href="/aplikasi-depot-air/pages/landing.php">Beranda</a>
      <a href="#info">Information</a>
    </nav>
    <a class="btn-pill" href="/aplikasi-depot-air/pages/auth/login.php">Login</a>
  </div>
</header>
