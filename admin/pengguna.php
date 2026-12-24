<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = admin_require_page($conn);
$flash = admin_flash_get();

$search = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (string) ($_GET['role'] ?? 'semua');
if (!in_array($roleFilter, ['semua', 'pelanggan', 'depot'], true)) {
    $roleFilter = 'semua';
}
$statusFilter = (string) ($_GET['status'] ?? 'semua');
if (!in_array($statusFilter, ['semua', 'aktif', 'dinonaktifkan'], true)) {
    $statusFilter = 'semua';
}
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$statRes = mysqli_query(
    $conn,
    'SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN aktif = 1 THEN 1 ELSE 0 END) AS total_aktif,
        SUM(CASE WHEN role = "depot" THEN 1 ELSE 0 END) AS total_depot,
        SUM(CASE WHEN aktif = 0 THEN 1 ELSE 0 END) AS total_nonaktif
     FROM users
     WHERE role IN ("pelanggan", "depot")'
);
$userStats = mysqli_fetch_assoc($statRes) ?: [];
mysqli_free_result($statRes);

$stats = [
    'total' => (int) ($userStats['total_users'] ?? 0),
    'aktif' => (int) ($userStats['total_aktif'] ?? 0),
    'depot' => (int) ($userStats['total_depot'] ?? 0),
    'nonaktif' => (int) ($userStats['total_nonaktif'] ?? 0),
];

$where = ['role IN ("pelanggan", "depot")'];
$params = [];
$types = '';

if ($roleFilter !== 'semua') {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
    $types .= 's';
}

if ($statusFilter === 'aktif') {
    $where[] = 'aktif = 1';
} elseif ($statusFilter === 'dinonaktifkan') {
    $where[] = 'aktif = 0';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(nama LIKE ? OR email LIKE ? OR no_hp LIKE ? OR CAST(id AS CHAR) LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$countSql = 'SELECT COUNT(*) AS total FROM users ' . $whereSql;
$cStmt = mysqli_prepare($conn, $countSql);
if ($types !== '') {
    mysqli_stmt_bind_param($cStmt, $types, ...$params);
}
mysqli_stmt_execute($cStmt);
$totalFiltered = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['total'] ?? 0);
mysqli_stmt_close($cStmt);

$pagination = admin_pagination($totalFiltered, $requestedPage, $perPage);

$listSql = 'SELECT id, nama, email, no_hp, role, aktif, created_at
            FROM users
            ' . $whereSql . '
            ORDER BY id DESC
            LIMIT ? OFFSET ?';
$lStmt = mysqli_prepare($conn, $listSql);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($lStmt);
$lRes = mysqli_stmt_get_result($lStmt);
$users = [];
while ($row = mysqli_fetch_assoc($lRes)) {
    $users[] = $row;
}
mysqli_stmt_close($lStmt);

$currentReturnUrl = 'pengguna.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Pengguna';
$layout = 'admin';
$activeMenu = 'pengguna';
$inlineScript = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
  const detailModalEl = document.getElementById('adminUserDetailModal');
  if (detailModalEl && window.bootstrap) {
    const detailModal = new bootstrap.Modal(detailModalEl);
    const setText = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = value;
    };

    document.querySelectorAll('[data-admin-user-detail]').forEach(button => {
      button.addEventListener('click', async () => {
        const userId = button.dataset.userId;
        setText('adminUserDetailTitle', 'Memuat...');
        setText('adminUserDetailCode', '-');
        setText('adminUserDetailName', '-');
        setText('adminUserDetailEmail', '-');
        setText('adminUserDetailPhone', '-');
        setText('adminUserDetailRole', '-');
        setText('adminUserDetailStatus', '-');
        setText('adminUserDetailAddress', '-');
        setText('adminUserDetailStats', '-');
        setText('adminUserDetailCreated', '-');
        const logsEl = document.getElementById('adminUserDetailLogs');
        logsEl.textContent = '';
        detailModal.show();

        try {
          const res = await fetch(`api.php?action=user_detail&id=${encodeURIComponent(userId)}`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' }
          });
          const json = await res.json();
          if (!res.ok || !json.success) {
            setText('adminUserDetailTitle', 'Gagal memuat detail');
            const li = document.createElement('li');
            li.className = 'text-danger';
            li.textContent = json.message || 'Terjadi kesalahan saat mengambil data pengguna.';
            logsEl.appendChild(li);
            return;
          }

          const u = json.user;
          setText('adminUserDetailTitle', u.nama);
          setText('adminUserDetailCode', u.kode);
          setText('adminUserDetailName', u.nama);
          setText('adminUserDetailEmail', u.email);
          setText('adminUserDetailPhone', u.no_hp || '-');
          setText('adminUserDetailRole', u.role_label);
          setText('adminUserDetailStatus', u.status_label);
          setText('adminUserDetailAddress', u.alamat || '-');
          setText('adminUserDetailStats', `${u.total_depot} depot · ${u.total_pesanan} pesanan`);
          setText('adminUserDetailCreated', u.created_at);

          if (!Array.isArray(u.logs) || u.logs.length === 0) {
            const li = document.createElement('li');
            li.className = 'text-muted';
            li.textContent = 'Belum ada log administrasi untuk akun ini.';
            logsEl.appendChild(li);
          } else {
            u.logs.forEach(log => {
              const li = document.createElement('li');
              li.className = 'flex-column align-items-start';
              const top = document.createElement('strong');
              top.textContent = `${log.aksi} — ${log.created_at}`;
              const desc = document.createElement('small');
              desc.className = 'text-muted';
              desc.textContent = `${log.admin_nama}: ${log.detail || '-'}`;
              li.append(top, desc);
              logsEl.appendChild(li);
            });
          }
        } catch {
          setText('adminUserDetailTitle', 'Kesalahan koneksi');
        }
      });
    });
  }

  const toggleModalEl = document.getElementById('adminUserActionModal');
  if (toggleModalEl && window.bootstrap) {
    const actionModal = new bootstrap.Modal(toggleModalEl);
    const titleEl = document.getElementById('adminUserActionTitle');
    const textEl = document.getElementById('adminUserActionText');
    const actionInput = document.getElementById('adminUserActionType');
    const userIdInput = document.getElementById('adminUserActionId');
    const aktifInput = document.getElementById('adminUserActionAktif');
    const confirmBtn = document.getElementById('adminUserActionConfirm');

    document.querySelectorAll('[data-admin-user-toggle]').forEach(button => {
      button.addEventListener('click', () => {
        const isDeactivating = button.dataset.targetAktif === '0';
        const name = button.dataset.userName || 'pengguna ini';
        actionInput.value = 'toggle_user_status';
        userIdInput.value = button.dataset.userId || '';
        aktifInput.value = button.dataset.targetAktif || '0';
        titleEl.textContent = isDeactivating ? 'Nonaktifkan Akun' : 'Aktifkan Akun';
        textEl.textContent = isDeactivating
          ? `Nonaktifkan akun "${name}"? Pengguna tidak akan bisa login hingga diaktifkan kembali.`
          : `Aktifkan kembali akun "${name}"?`;
        confirmBtn.textContent = isDeactivating ? 'Nonaktifkan' : 'Aktifkan';
        confirmBtn.className = isDeactivating ? 'btn btn-danger btn-sm' : 'btn btn-success btn-sm';
        actionModal.show();
      });
    });

    document.querySelectorAll('[data-admin-user-reset]').forEach(button => {
      button.addEventListener('click', () => {
        const name = button.dataset.userName || 'pengguna ini';
        actionInput.value = 'reset_user_password';
        userIdInput.value = button.dataset.userId || '';
        aktifInput.value = '';
        titleEl.textContent = 'Reset Password Pengguna';
        textEl.textContent = `Buat password sementara baru untuk "${name}"? Password lama tidak akan berlaku lagi dan password baru hanya ditampilkan satu kali.`;
        confirmBtn.textContent = 'Reset Password';
        confirmBtn.className = 'btn btn-warning btn-sm';
        actionModal.show();
      });
    });
  }
});
JS;
include __DIR__ . '/../layouts/header.php';
?>

<?= admin_render_flash($flash) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Panel Administrasi</span>
    <h1>Pengguna</h1>
    <p>Kelola status akun pelanggan dan pemilik depot. Akun admin dilindungi dari perubahan lintas admin.</p>
  </div>
</section>

<section class="hf-stat-grid cols-4" aria-label="Ringkasan pengguna">
  <article class="hf-stat-card">
    <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Total Pengguna</span><strong class="hf-stat-value"><?= $stats['total'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-person-check"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Akun Aktif</span><strong class="hf-stat-value"><?= $stats['aktif'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-warning" aria-hidden="true"><i class="bi bi-shop"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Pemilik Depot</span><strong class="hf-stat-value"><?= $stats['depot'] ?></strong></div>
  </article>
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-danger" aria-hidden="true"><i class="bi bi-person-x"></i></span>
    <div class="hf-stat-meta"><span class="hf-stat-label">Dinonaktifkan</span><strong class="hf-stat-value"><?= $stats['nonaktif'] ?></strong></div>
  </article>
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Daftar Pengguna</h2>
      <p>Seluruh perubahan status aktif/nonaktif dan reset password dicatat dalam log administrasi.</p>
    </div>
    <span class="text-muted small fw-semibold">
      Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pengguna
    </span>
  </div>

  <form class="row g-2 mb-3 align-items-center" method="get" action="pengguna.php">
    <div class="col-lg-5">
      <div class="hf-search-wrap mw-100">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input class="hf-input" name="q" type="search" value="<?= admin_e($search) ?>" placeholder="Cari nama, email, nomor HP, atau ID..." autocomplete="off" aria-label="Cari pengguna">
      </div>
    </div>
    <div class="col-sm-4 col-lg-2">
      <select class="form-select" name="role" aria-label="Filter peran">
        <option value="semua" <?= $roleFilter === 'semua' ? 'selected' : '' ?>>Semua Peran</option>
        <option value="pelanggan" <?= $roleFilter === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
        <option value="depot" <?= $roleFilter === 'depot' ? 'selected' : '' ?>>Pemilik Depot</option>
      </select>
    </div>
    <div class="col-sm-4 col-lg-2">
      <select class="form-select" name="status" aria-label="Filter status">
        <option value="semua" <?= $statusFilter === 'semua' ? 'selected' : '' ?>>Semua Status</option>
        <option value="aktif" <?= $statusFilter === 'aktif' ? 'selected' : '' ?>>Aktif</option>
        <option value="dinonaktifkan" <?= $statusFilter === 'dinonaktifkan' ? 'selected' : '' ?>>Dinonaktifkan</option>
      </select>
    </div>
    <div class="col-sm-4 col-lg-3 d-flex gap-2">
      <button class="hf-btn hf-btn-primary hf-btn-sm" type="submit"><i class="bi bi-search" aria-hidden="true"></i> Filter</button>
      <?php if ($search !== '' || $roleFilter !== 'semua' || $statusFilter !== 'semua'): ?>
      <a class="hf-btn hf-btn-outline hf-btn-sm" href="pengguna.php">Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive">
    <table class="hf-table">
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
      <tbody>
        <?php if ($users === []): ?>
        <tr>
          <td colspan="8" class="hf-empty">Tidak ada pengguna yang cocok.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($users as $user): ?>
        <?php
          $userId = (int) $user['id'];
          $userCode = 'USR-' . str_pad((string) $userId, 3, '0', STR_PAD_LEFT);
          $isActive = (int) $user['aktif'] === 1;
          $isSelfOrAdmin = ($userId === (int) $admin['id']) || ($user['role'] === 'admin');
        ?>
        <tr>
          <td><strong><?= admin_e($userCode) ?></strong></td>
          <td class="fw-semibold"><?= admin_e($user['nama']) ?></td>
          <td><?= admin_e($user['email']) ?></td>
          <td><?= admin_e($user['no_hp'] !== '' ? $user['no_hp'] : '-') ?></td>
          <td><?= $user['role'] === 'depot' ? 'Pemilik Depot' : 'Pelanggan' ?></td>
          <td><?= admin_e(admin_format_date($user['created_at'])) ?></td>
          <td>
            <span class="hf-badge <?= $isActive ? 'is-success' : 'is-danger' ?>">
              <?= $isActive ? 'Aktif' : 'Dinonaktifkan' ?>
            </span>
          </td>
          <td>
            <div class="d-flex gap-1 flex-nowrap">
              <button class="hf-btn hf-btn-outline-primary hf-btn-sm"
                      type="button"
                      data-admin-user-detail
                      data-user-id="<?= $userId ?>">
                Detail
              </button>
              <button class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?> text-nowrap"
                      type="button"
                      data-admin-user-toggle
                      data-user-id="<?= $userId ?>"
                      data-user-name="<?= admin_e($user['nama']) ?>"
                      data-target-aktif="<?= $isActive ? '0' : '1' ?>"
                      <?= $isSelfOrAdmin ? 'disabled' : '' ?>>
                <?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
              </button>
              <button class="btn btn-sm btn-outline-warning text-nowrap"
                      type="button"
                      data-admin-user-reset
                      data-user-id="<?= $userId ?>"
                      data-user-name="<?= admin_e($user['nama']) ?>"
                      <?= $isSelfOrAdmin ? 'disabled' : '' ?>>
                Reset PW
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    <?= admin_render_pagination($pagination, ['q' => $search, 'role' => $roleFilter, 'status' => $statusFilter]) ?>
  </div>
</section>

<div class="modal fade" id="adminUserDetailModal" tabindex="-1" aria-labelledby="adminUserDetailTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="adminUserDetailTitle">Detail Pengguna</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <dl class="hf-detail-grid">
          <dt>ID</dt><dd id="adminUserDetailCode"></dd>
          <dt>Nama</dt><dd id="adminUserDetailName"></dd>
          <dt>Email</dt><dd id="adminUserDetailEmail"></dd>
          <dt>No. HP</dt><dd id="adminUserDetailPhone"></dd>
          <dt>Peran</dt><dd id="adminUserDetailRole"></dd>
          <dt>Status</dt><dd id="adminUserDetailStatus"></dd>
          <dt>Alamat</dt><dd id="adminUserDetailAddress"></dd>
          <dt>Aktivitas</dt><dd id="adminUserDetailStats"></dd>
          <dt>Terdaftar</dt><dd id="adminUserDetailCreated"></dd>
        </dl>
        <h3 class="fs-6 fw-bold mt-4 mb-2">Log Administrasi Terakhir</h3>
        <ul class="hf-product-list" id="adminUserDetailLogs"></ul>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="adminUserActionModal" tabindex="-1" aria-labelledby="adminUserActionTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" method="post" action="api.php">
      <?= admin_csrf_field() ?>
      <input type="hidden" name="action" id="adminUserActionType" value="">
      <input type="hidden" name="user_id" id="adminUserActionId" value="">
      <input type="hidden" name="aktif" id="adminUserActionAktif" value="">
      <input type="hidden" name="return_to" value="<?= admin_e($currentReturnUrl) ?>">
      <div class="modal-header">
        <h2 class="modal-title fs-5 fw-bold" id="adminUserActionTitle">Konfirmasi</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0" id="adminUserActionText"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="hf-btn hf-btn-outline hf-btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary btn-sm" id="adminUserActionConfirm">Konfirmasi</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
