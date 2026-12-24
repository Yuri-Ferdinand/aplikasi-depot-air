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
        ['key' => 'pengguna', 'label' => 'Pengguna', 'href' => $baseUrl . '/admin/pengguna.php', 'icon' => 'bi-people'],
    ],
    'depot' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $baseUrl . '/depot/dashboard.php', 'icon' => 'bi-grid'],
        ['key' => 'pengiriman', 'label' => 'Data Pengiriman', 'href' => $baseUrl . '/depot/data-pengiriman.php', 'icon' => 'bi-truck'],
        ['key' => 'riwayat', 'label' => 'Riwayat', 'href' => $baseUrl . '/depot/riwayat-pengiriman.php', 'icon' => 'bi-clock-history'],
        ['key' => 'profil', 'label' => 'Edit Profil', 'href' => $baseUrl . '/depot/profil.php', 'icon' => 'bi-person-circle'],
    ],
    'pelanggan' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => $baseUrl . '/pelanggan/dashboard.php', 'icon' => 'bi-grid'],
        ['key' => 'pemesanan', 'label' => 'Pemesanan', 'href' => $baseUrl . '/pelanggan/pemesanan.php', 'icon' => 'bi-bag-plus'],
        ['key' => 'riwayat', 'label' => 'Riwayat', 'href' => $baseUrl . '/pelanggan/riwayat.php', 'icon' => 'bi-clock-history'],
        ['key' => 'pengingat', 'label' => 'Pengingat', 'href' => $baseUrl . '/pelanggan/pengingat.php', 'icon' => 'bi-bell'],
        ['key' => 'profil', 'label' => 'Edit Profil', 'href' => $baseUrl . '/pelanggan/profil.php', 'icon' => 'bi-person-circle'],
    ],
];

$roleMeta = [
    'admin' => ['sub' => 'Panel Admin', 'home' => $baseUrl . '/admin/dashboard.php', 'aria' => 'Navigasi admin'],
    'depot' => ['sub' => 'Area Pemilik Depot', 'home' => $baseUrl . '/depot/dashboard.php', 'aria' => 'Navigasi depot'],
    'pelanggan' => ['sub' => 'Area Pelanggan', 'home' => $baseUrl . '/pelanggan/dashboard.php', 'aria' => 'Navigasi pelanggan'],
];

// Menu sidebar strictly follows the authenticated session role.
$items = $sidebarMenus[$sessionRole] ?? [];
$meta = $roleMeta[$sessionRole] ?? null;
?>
<?php if ($meta !== null): ?>
<aside class="hf-sidebar" id="hfSidebar">
  <a class="hf-brand" href="<?= htmlspecialchars($meta['home'], ENT_QUOTES, 'UTF-8') ?>">
    <span class="hf-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
    <span class="hf-brand-text">
      <b>Hydro Flow</b>
      <small><?= htmlspecialchars($meta['sub'], ENT_QUOTES, 'UTF-8') ?></small>
    </span>
  </a>

  <nav class="hf-nav" aria-label="<?= htmlspecialchars($meta['aria'], ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($items as $item): ?>
    <a class="hf-nav-link <?= $activeMenu === $item['key'] ? 'active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>">
      <i class="bi <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
      <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="hf-sidebar-footer">
    <a class="hf-logout-btn" href="<?= htmlspecialchars($baseUrl . '/auth/logout.php', ENT_QUOTES, 'UTF-8') ?>">
      <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
      <span>Keluar</span>
    </a>
  </div>
</aside>
<?php endif; ?>
