<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('admin');
// ================================
// TODO BACKEND — Manajemen pengguna
// ================================
//
// 1. Ambil users berdasarkan role pelanggan dan depot dengan pencarian serta filter.
//
// 2. Tambahkan detail, aktif/nonaktif, reset password, dan pagination.
//
// 3. Ganti data pengguna demo dengan prepared statement.
//
// 4. Larang admin mengubah akun admin lain tanpa otorisasi khusus.
//
// 5. Catat perubahan aktif/nonaktif sebagai log administrasi.
//
// Pengujian:
//
// 6. Uji non-admin ditolak, akun aktif/nonaktif, pencarian kosong, dan aksi pada akun sendiri.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$users = [
    ['id' => 'USR-101', 'nama' => 'Budi Santoso', 'email' => 'budi@example.com', 'hp' => '6281234567890', 'role' => 'pelanggan', 'tanggal' => '10 Mei 2026', 'status' => 'aktif'],
    ['id' => 'USR-102', 'nama' => 'Siti Khoiriya', 'email' => 'siti@example.com', 'hp' => '6281287654321', 'role' => 'pelanggan', 'tanggal' => '09 Mei 2026', 'status' => 'aktif'],
    ['id' => 'USR-103', 'nama' => 'Ibu Dewi Lestari', 'email' => 'dewi@example.com', 'hp' => '6281299988877', 'role' => 'depot', 'tanggal' => '08 Mei 2026', 'status' => 'aktif'],
    ['id' => 'USR-104', 'nama' => 'Rahmat Hidayat', 'email' => 'rahmat@example.com', 'hp' => '6281211112233', 'role' => 'depot', 'tanggal' => '07 Mei 2026', 'status' => 'dinonaktifkan'],
];

$pageTitle = 'Pengguna';
$layout = 'admin';
$activeMenu = 'pengguna';
include __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
  <h1>Pengguna</h1>
  <p>Kelola status akun pelanggan dan pemilik depot.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan pengguna">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-people"></i></span>
    <div><span class="admin-stat-label">Total Pengguna</span><strong class="admin-stat-value">117</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-person-check"></i></span>
    <div><span class="admin-stat-label">Akun Aktif</span><strong class="admin-stat-value">108</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-shop"></i></span>
    <div><span class="admin-stat-label">Pemilik Depot</span><strong class="admin-stat-value">86</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-person-x"></i></span>
    <div><span class="admin-stat-label">Dinonaktifkan</span><strong class="admin-stat-value">9</strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Pengguna</h2>
      <p>Admin tidak dapat menonaktifkan akun sendiri.</p>
    </div>
    <span class="admin-count" id="adminCountText">Menampilkan 4 dari 4 pengguna</span>
  </div>

  <div class="admin-toolbar">
    <label class="admin-search">
      <span class="visually-hidden">Cari pengguna</span>
      <input class="form-control" id="adminSearch" type="search" placeholder="Cari nama, email, atau nomor HP..." autocomplete="off">
    </label>
    <select class="form-select" id="adminFilter" data-filter-field="role" aria-label="Filter peran">
      <option value="semua">Semua Peran</option>
      <option value="pelanggan">Pelanggan</option>
      <option value="depot">Pemilik Depot</option>
    </select>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama</th>
          <th>Email</th>
          <th>No. HP</th>
          <th>Peran</th>
          <th>Tanggal Daftar</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody id="adminRows">
        <?php foreach ($users as $user): ?>
        <?php $search_text = mb_strtolower($user['id'] . ' ' . $user['nama'] . ' ' . $user['email'] . ' ' . $user['hp']); ?>
        <tr data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8') ?>"
            data-role="<?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?>"
            data-status="<?= htmlspecialchars($user['status'], ENT_QUOTES, 'UTF-8') ?>">
          <td><strong><?= htmlspecialchars($user['id'], ENT_QUOTES, 'UTF-8') ?></strong></td>
          <td><?= htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($user['hp'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= $user['role'] === 'depot' ? 'Pemilik Depot' : 'Pelanggan' ?></td>
          <td><?= htmlspecialchars($user['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><span class="admin-status <?= $user['status'] === 'aktif' ? 'active' : 'disabled' ?>"><?= $user['status'] === 'aktif' ? 'Aktif' : 'Dinonaktifkan' ?></span></td>
          <td>
            <button class="btn btn-sm <?= $user['status'] === 'aktif' ? 'btn-outline-danger' : 'btn-outline-success' ?> admin-action-button"
                    type="button" data-user-toggle>
              <?= $user['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p class="admin-empty" id="adminEmpty" hidden>Tidak ada pengguna yang cocok.</p>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
