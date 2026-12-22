<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('admin');
// ================================
// TODO BACKEND — Approval depot
// ================================
//
// 1. Ambil pengajuan depots dan owner users yang status_verifikasinya menunggu/disetujui/ditolak.
//
// 2. Ganti data $pending_depots dengan query database.
//
// 3. Buat POST/PUT untuk setujui atau tolak dengan alasan penolakan opsional.
//
// 4. Gunakan transaksi dan catat admin yang melakukan persetujuan serta waktu perubahan.
//
// 5. Hanya role admin yang boleh mengubah status_verifikasi.
//
// Pengujian:
//
// 6. Uji setujui pengajuan, tolak pengajuan, token CSRF salah, non-admin ditolak, dan aksi ganda.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pending_depots = [
    [
        'id' => 'USR-001',
        'email' => 'pemilik.tirta@example.com',
        'nama' => 'Depot Tirta Sejuk',
        'status' => 'menunggu',
    ],
    [
        'id' => 'USR-002',
        'email' => 'pemilik.banyu@example.com',
        'nama' => 'Depot Banyu Lestari',
        'status' => 'menunggu',
    ],
    [
        'id' => 'USR-003',
        'email' => 'pemilik.citra@example.com',
        'nama' => 'Depot Citra Air',
        'status' => 'disetujui',
    ],
    [
        'id' => 'USR-004',
        'email' => 'pemilik.sumber@example.com',
        'nama' => 'Depot Sumber Jaya',
        'status' => 'ditolak',
    ],
];

$pageTitle = 'Persetujuan Depot';
$layout = 'admin';
$activeMenu = 'dashboard';
include __DIR__ . '/../layouts/header.php';
?>

<section class="admin-banner">
  <h1>Approval Status</h1>
  <p>Kelola pengajuan akun depot sebelum dapat digunakan pelanggan.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan pengguna">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-people"></i></span>
    <div><span class="admin-stat-label">Total Pengguna</span><strong class="admin-stat-value">117</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-shop"></i></span>
    <div><span class="admin-stat-label">Total Pemilik Depot</span><strong class="admin-stat-value">86</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-person"></i></span>
    <div><span class="admin-stat-label">Pelanggan</span><strong class="admin-stat-value">31</strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-hourglass-split"></i></span>
    <div><span class="admin-stat-label">Menunggu Verifikasi</span><strong class="admin-stat-value">2</strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Pendaftaran Depot</h2>
      <p>Pengajuan menunggu ditampilkan paling atas.</p>
    </div>
    <span class="admin-count" id="adminCountText">Menampilkan 4 dari 4 pengajuan</span>
  </div>

  <div class="admin-toolbar">
    <label class="admin-search">
      <span class="visually-hidden">Cari pengajuan depot</span>
      <input class="form-control" id="adminSearch" type="search" placeholder="Cari nama depot atau email..." autocomplete="off">
    </label>
  </div>

  <div class="admin-filter-chips" aria-label="Filter status verifikasi">
    <button class="admin-filter-chip active" type="button" data-admin-filter="semua">Semua <span>4</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="menunggu">Menunggu <span>2</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="disetujui">Disetujui <span>1</span></button>
    <button class="admin-filter-chip" type="button" data-admin-filter="ditolak">Ditolak <span>1</span></button>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
      <thead>
        <tr>
          <th>ID Pengguna</th>
          <th>Email</th>
          <th>Nama Depot</th>
          <th>Foto Usaha</th>
          <th>Verifikasi</th>
        </tr>
      </thead>
      <tbody id="adminRows">
        <?php foreach ($pending_depots as $depot): ?>
        <?php
          $status = $depot['status'];
          $search_text = mb_strtolower($depot['id'] . ' ' . $depot['email'] . ' ' . $depot['nama']);
        ?>
        <tr data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
            data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8') ?>"
            data-row-id="<?= htmlspecialchars($depot['id'], ENT_QUOTES, 'UTF-8') ?>">
          <td><strong><?= htmlspecialchars($depot['id'], ENT_QUOTES, 'UTF-8') ?></strong></td>
          <td><?= htmlspecialchars($depot['email'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <button class="depot-photo-button" type="button" data-photo
                    data-photo-name="<?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Lihat foto usaha <?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?>">
              <i class="bi bi-shop"></i>
            </button>
          </td>
          <td>
            <div class="verify-actions">
              <button class="verify-button approve <?= $status === 'disetujui' ? 'selected' : '' ?>"
                      type="button" data-action="approve"
                      data-row-id="<?= htmlspecialchars($depot['id'], ENT_QUOTES, 'UTF-8') ?>"
                      aria-label="Setujui <?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?>"
                      <?= $status === 'disetujui' ? 'disabled' : '' ?>>✓</button>
              <button class="verify-button reject <?= $status === 'ditolak' ? 'selected' : '' ?>"
                      type="button" data-action="reject"
                      data-row-id="<?= htmlspecialchars($depot['id'], ENT_QUOTES, 'UTF-8') ?>"
                      aria-label="Tolak <?= htmlspecialchars($depot['nama'], ENT_QUOTES, 'UTF-8') ?>"
                      <?= $status === 'ditolak' ? 'disabled' : '' ?>>✗</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <p class="admin-empty" id="adminEmpty" hidden>Tidak ada pengajuan yang cocok.</p>
</section>

<div class="modal fade" id="verificationModal" tabindex="-1" aria-labelledby="verificationModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="verificationModalTitle">Konfirmasi Verifikasi</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p id="verificationModalText"></p>
        <div id="verificationReasonWrap" hidden>
          <label class="form-label" for="verificationReason">Alasan penolakan <span class="text-muted">(opsional)</span></label>
          <textarea class="form-control" id="verificationReason" rows="3" maxlength="255"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="verificationConfirm">Konfirmasi</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="photoModal" tabindex="-1" aria-labelledby="photoModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="photoModalTitle">Foto Usaha</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="admin-modal-photo"><i class="bi bi-shop"></i></div>
        <p class="mt-3 mb-0 text-center" id="photoModalName"></p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
