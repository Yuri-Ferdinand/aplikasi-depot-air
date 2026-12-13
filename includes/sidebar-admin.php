<aside class="admin-sidebar" id="adminSidebar">
  <a class="admin-brand" href="/aplikasi-depot-air/pages/admin/dashboard.php">
    <span class="admin-brand-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
    <span><b>HydroFlow</b><small>Pengelolaan Depot Air</small></span>
  </a>

  <nav class="admin-nav" aria-label="Navigasi admin">
    <a class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/admin/dashboard.php">
      <i class="bi bi-grid"></i> Persetujuan Depot
    </a>
    <a class="<?= $activeMenu === 'depot-terverifikasi' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/admin/depot_checked.php">
      <i class="bi bi-check2-square"></i> Depot Terverifikasi
    </a>
    <a class="<?= $activeMenu === 'pengguna' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/admin/pengguna.php">
      <i class="bi bi-person-gear"></i> Pengguna
    </a>
    <a class="<?= $activeMenu === 'pesanan' ? 'active' : '' ?>" href="/aplikasi-depot-air/pages/admin/pesanan.php">
      <i class="bi bi-box-seam"></i> Pesanan
    </a>
  </nav>

  <div class="admin-sidebar-bottom">
    <a class="btn btn-outline-danger w-100" href="/aplikasi-depot-air/pages/auth/logout.php">
      <i class="bi bi-box-arrow-right"></i> Keluar
    </a>
  </div>
</aside>