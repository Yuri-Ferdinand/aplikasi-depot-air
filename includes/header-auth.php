<?php
$pageTitle = $pageTitle ?? 'Akun';
$bodyClass = $bodyClass ?? '';
$pageStylesheets = $pageStylesheets ?? ['css/auth.css'];
$useJakartaFont = $useJakartaFont ?? false;
$footerScripts = $footerScripts ?? ['/aplikasi-depot-air/assets/js/auth.js'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | Hydro Flow</title>
    <?php if ($useJakartaFont): ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <?php foreach ($pageStylesheets as $stylesheet): ?>
    <link rel="stylesheet" href="/aplikasi-depot-air/assets/<?= htmlspecialchars(ltrim($stylesheet, '/'), ENT_QUOTES, 'UTF-8') ?>?v=20261217">
    <?php endforeach; ?>
</head>
<body class="<?= htmlspecialchars($bodyClass, ENT_QUOTES, 'UTF-8') ?>">