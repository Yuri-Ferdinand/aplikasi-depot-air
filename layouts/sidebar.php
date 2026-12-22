<?php
// ================================
// TODO BACKEND — Navigasi berdasarkan role
// ================================
//
// 1. Pastikan layout admin, depot, dan pelanggan hanya berasal dari session yang sudah divalidasi.
//
// 2. Buat $sidebarMenus dari role pengguna, bukan nilai yang dikirim melalui request.
//
// 3. Sorot $activeMenu sesuai halaman yang memang sedang dibuka.
//
// 4. Lindungi semua tautan dengan require_login() pada halaman tujuan.
//
// Pengujian:
//
// 5. Uji pelanggan tidak melihat menu admin/depot.
//
// 6. Uji depot tidak melihat menu pelanggan/admin.
//
// 7. Uji halaman tanpa login.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$layout = $layout ?? '';
$activeMenu = $activeMenu ?? '';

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

$items = $sidebarMenus[$layout] ?? [];
?>
<?php if ($layout === 'admin'): ?>
<aside class="admin-sidebar" id="adminSidebar">
  <a class="admin-brand" href="<?= $baseUrl ?>/admin/dashboard.php">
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
    <a class="btn btn-outline-danger w-100" href="<?= $baseUrl ?>/auth/logout.php">
      <i class="bi bi-box-arrow-right"></i> Keluar
    </a>
  </div>
</aside>
<?php elseif ($layout === 'depot'): ?>
<aside class="sidebar">
  <a class="sidebar-brand" href="<?= $baseUrl ?>/depot/dashboard.php">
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
    <a class="btn btn-outline-secondary btn-logout w-100" href="<?= $baseUrl ?>/auth/logout.php">Keluar</a>
  </div>
</aside>
<?php elseif ($layout === 'pelanggan'): ?>
<aside class="side">
  <a class="brand" href="<?= $baseUrl ?>/landing.php">
    <span aria-hidden="true">💧</span><span><b>Hydro Flow</b><small>Area pelanggan</small></span>
  </a>

  <nav aria-label="Navigasi pelanggan">
    <?php foreach ($items as $item): ?>
    <a class="<?= $activeMenu === $item['key'] ? 'on' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></a>
    <?php endforeach; ?>
  </nav>
</aside>
<?php endif; ?>
