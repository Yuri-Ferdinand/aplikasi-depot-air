<?php
declare(strict_types=1);

$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$activeMenu = (string) ($activeMenu ?? '');
$sessionUser = function_exists('current_user') ? current_user() : null;
$sessionRole = $sessionUser['role'] ?? '';

$sidebarMenus = [
    'admin' => [
        ['key' => 'dashboard', 'label' => 'Persetujuan Depot', 'href' => $baseUrl . '/admin/dashboard.php', 'icon' => 'bi-grid'],
        ['key' => 'depot-terverifikasi', 'label' => 'Depot Terverifikasi', 'href' => $baseUrl . '/admin/depot_checked.php', 'icon' => 'bi-check2-square'],
        ['key' => 'pengguna', 'label' => 'Pengguna', 'href' => $baseUrl . '/admin/pengguna.php', 'icon' => 'bi-person-gear'],
        ['key' => 'pesanan', 'label' => 'Pesanan', 'href' => $baseUrl . '/admin/pesanan.php', 'icon' => 'bi-box-seam'],
    ],
    'depot' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $baseUrl . '/depot/dashboard.php', 'icon' => 'bi-grid'],
        ['key' => 'pengiriman', 'label' => 'Data Pengiriman', 'href' => $baseUrl . '/depot/data-pengiriman.php', 'icon' => 'bi-truck'],
        ['key' => 'riwayat', 'label' => 'Riwayat', 'href' => $baseUrl . '/depot/riwayat-pengiriman.php', 'icon' => 'bi-clock-history'],
        ['key' => 'profil', 'label' => 'Edit Profil', 'href' => $baseUrl . '/depot/profil.php', 'icon' => 'bi-person-circle'],
    ],
    'pelanggan' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $baseUrl . '/pelanggan/dashboard.php'],
        ['key' => 'pemesanan', 'label' => 'Pemesanan', 'href' => $baseUrl . '/pelanggan/pemesanan.php'],
        ['key' => 'riwayat', 'label' => 'Riwayat', 'href' => $baseUrl . '/pelanggan/riwayat.php'],
        ['key' => 'pengingat', 'label' => 'Pengingat', 'href' => $baseUrl . '/pelanggan/pengingat.php'],
        ['key' => 'profil', 'label' => 'Edit Profil', 'href' => $baseUrl . '/pelanggan/profil.php'],
    ],
];

// Menu sidebar strictly follows the authenticated session role.
$items = $sidebarMenus[$sessionRole] ?? [];
?>
<?php if ($sessionRole === 'admin'): ?>
<aside class="admin-sidebar" id="adminSidebar">
  <a class="admin-brand" href="<?= htmlspecialchars($baseUrl . '/admin/dashboard.php', ENT_QUOTES, 'UTF-8') ?>">
    <span class="admin-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
    <span><b>HydroFlow</b><small>Pengelolaan Depot Air</small></span>
  </a>

  <nav class="admin-nav" aria-label="Navigasi admin">
    <?php foreach ($items as $item): ?>
    <a class="<?= $activeMenu === $item['key'] ? 'active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>">
      <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="admin-sidebar-bottom">
    <a class="btn btn-outline-danger w-100" href="<?= htmlspecialchars($baseUrl . '/auth/logout.php', ENT_QUOTES, 'UTF-8') ?>">
      <i class="bi bi-box-arrow-right"></i> Keluar
    </a>
  </div>
</aside>
<?php elseif ($sessionRole === 'depot'): ?>
<aside class="sidebar">
  <a class="sidebar-brand" href="<?= htmlspecialchars($baseUrl . '/depot/dashboard.php', ENT_QUOTES, 'UTF-8') ?>">
    <span aria-hidden="true">💧</span>
    <span><span class="brand-title">Hydro Flow</span><span class="brand-sub">Area pemilik depot</span></span>
  </a>

  <nav class="sidebar-nav" aria-label="Navigasi depot">
    <?php foreach ($items as $item): ?>
    <a class="nav-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>">
      <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-bottom">
    <a class="btn btn-outline-secondary btn-logout w-100" href="<?= htmlspecialchars($baseUrl . '/auth/logout.php', ENT_QUOTES, 'UTF-8') ?>">Keluar</a>
  </div>
</aside>
<?php elseif ($sessionRole === 'pelanggan'): ?>
<aside class="side">
  <a class="brand" href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">
    <span aria-hidden="true">💧</span><span><b>Hydro Flow</b><small>Area pelanggan</small></span>
  </a>

  <nav aria-label="Navigasi pelanggan">
    <?php foreach ($items as $item): ?>
    <a class="<?= $activeMenu === $item['key'] ? 'on' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>

  <div style="margin-top:auto;padding-top:1rem;">
    <a class="btn-out" style="display:block;text-align:center;" href="<?= htmlspecialchars($baseUrl . '/auth/logout.php', ENT_QUOTES, 'UTF-8') ?>">Keluar</a>
  </div>
</aside>
<?php endif; ?>
