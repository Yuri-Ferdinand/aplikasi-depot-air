<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = admin_require_page($conn);
$flash = admin_flash_get();

// Filter, pencarian, dan pagination server-side
$search = trim((string) ($_GET['q'] ?? ''));
$allowedStatuses = ['semua', 'menunggu', 'disetujui', 'ditolak'];
$statusFilter = (string) ($_GET['status'] ?? 'semua');
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'semua';
}
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Ringkasan statistik pengguna & pengajuan depot
$statRes = mysqli_query(
    $conn,
    'SELECT
        COUNT(*) AS total_users,
        SUM(CASE WHEN role = "depot" THEN 1 ELSE 0 END) AS total_depot_owners,
        SUM(CASE WHEN role = "pelanggan" THEN 1 ELSE 0 END) AS total_pelanggan
     FROM users
     WHERE role IN ("pelanggan", "depot")'
);
$userStats = mysqli_fetch_assoc($statRes) ?: [];
mysqli_free_result($statRes);

$depotStatRes = mysqli_query(
    $conn,
    'SELECT
        COUNT(*) AS total_all,
        SUM(CASE WHEN status_verifikasi = "menunggu" THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status_verifikasi = "disetujui" THEN 1 ELSE 0 END) AS total_disetujui,
        SUM(CASE WHEN status_verifikasi = "ditolak" THEN 1 ELSE 0 END) AS total_ditolak
     FROM depots'
);
$depotStats = mysqli_fetch_assoc($depotStatRes) ?: [];
mysqli_free_result($depotStatRes);

$stats = [
    'total_users' => (int) ($userStats['total_users'] ?? 0),
    'total_depot_owners' => (int) ($userStats['total_depot_owners'] ?? 0),
    'total_pelanggan' => (int) ($userStats['total_pelanggan'] ?? 0),
    'total_all' => (int) ($depotStats['total_all'] ?? 0),
    'menunggu' => (int) ($depotStats['total_menunggu'] ?? 0),
    'disetujui' => (int) ($depotStats['total_disetujui'] ?? 0),
    'ditolak' => (int) ($depotStats['total_ditolak'] ?? 0),
];

// Bangun WHERE clause secara dinamis dengan prepared statement
$where = [];
$params = [];
$types = '';

if ($statusFilter !== 'semua') {
    $where[] = 'd.status_verifikasi = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(d.nama_depot LIKE ? OR u.email LIKE ? OR u.nama LIKE ? OR CAST(d.owner_id AS CHAR) LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// Hitung total baris sesuai filter
$countSql = 'SELECT COUNT(*) AS total
             FROM depots d
             INNER JOIN users u ON u.id = d.owner_id
             ' . $whereSql;
$cStmt = mysqli_prepare($conn, $countSql);
if ($types !== '') {
    mysqli_stmt_bind_param($cStmt, $types, ...$params);
}
mysqli_stmt_execute($cStmt);
$totalFiltered = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['total'] ?? 0);
mysqli_stmt_close($cStmt);

$pagination = admin_pagination($totalFiltered, $requestedPage, $perPage);

// Ambil daftar pengajuan depot beserta owner dan admin verifikator
$listSql = 'SELECT d.id, d.owner_id, d.nama_depot, d.foto_usaha,
                   d.status_verifikasi, d.alasan_penolakan, d.verified_at, d.created_at,
                   u.email AS owner_email, u.nama AS owner_nama,
                   v.nama AS verifier_nama
            FROM depots d
            INNER JOIN users u ON u.id = d.owner_id
            LEFT JOIN users v ON v.id = d.verified_by
            ' . $whereSql . '
            ORDER BY FIELD(d.status_verifikasi, "menunggu", "disetujui", "ditolak"),
                     d.created_at DESC, d.id DESC
            LIMIT ? OFFSET ?';
$lStmt = mysqli_prepare($conn, $listSql);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($lStmt);
$listRes = mysqli_stmt_get_result($lStmt);
$pendingDepots = [];
while ($row = mysqli_fetch_assoc($listRes)) {
    $pendingDepots[] = $row;
}
mysqli_stmt_close($lStmt);

$verifLabels = admin_depot_verification_labels();
$buildChipUrl = static function (string $targetStatus) use ($search): string {
    $query = ['status' => $targetStatus];
    if ($search !== '') {
        $query['q'] = $search;
    }
    return '?' . http_build_query($query);
};

$currentReturnUrl = 'dashboard.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Persetujuan Depot';
$layout = 'admin';
$activeMenu = 'dashboard';
$inlineScript = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('adminVerifyModal');
  if (modalEl && window.bootstrap) {
    const verifyModal = new bootstrap.Modal(modalEl);
    const titleEl = document.getElementById('adminVerifyTitle');
    const textEl = document.getElementById('adminVerifyText');
    const reasonWrap = document.getElementById('adminVerifyReasonWrap');
    const reasonInput = document.getElementById('adminVerifyReason');
    const depotIdInput = document.getElementById('adminVerifyDepotId');
    const decisionInput = document.getElementById('adminVerifyDecision');
    const confirmBtn = document.getElementById('adminVerifyConfirm');
    const formEl = document.getElementById('adminVerifyForm');

    document.querySelectorAll('[data-verify-trigger]').forEach(button => {
      button.addEventListener('click', () => {
        const isApproval = button.dataset.verifyDecision === 'disetujui';
        const depotName = button.dataset.depotName || 'depot ini';

        depotIdInput.value = button.dataset.depotId || '';
        decisionInput.value = button.dataset.verifyDecision || '';
        titleEl.textContent = isApproval ? 'Setujui Pengajuan Depot' : 'Tolak Pengajuan Depot';
        textEl.textContent = isApproval
          ? `Setujui pengajuan "${depotName}"? Perubahan ini akan dicatat beserta waktu dan nama admin.`
          : `Tolak pengajuan "${depotName}"? Anda dapat menambahkan alasan penolakan (opsional).`;
        reasonWrap.hidden = isApproval;
        reasonInput.value = '';
        confirmBtn.textContent = isApproval ? 'Setujui' : 'Tolak';
        confirmBtn.className = isApproval ? 'btn btn-success' : 'btn btn-danger';
        confirmBtn.disabled = false;
        verifyModal.show();
      });
    });

    formEl?.addEventListener('submit', () => {
      confirmBtn.disabled = true;
    });
  }

  const photoModalEl = document.getElementById('adminPhotoModal');
  if (photoModalEl && window.bootstrap) {
    const photoModal = new bootstrap.Modal(photoModalEl);
    const photoNameEl = document.getElementById('adminPhotoModalName');
    const photoBodyEl = document.getElementById('adminPhotoModalBody');

    document.querySelectorAll('[data-admin-photo]').forEach(button => {
      button.addEventListener('click', () => {
        const url = button.dataset.photoUrl || '';
        const name = button.dataset.photoName || 'Foto Usaha';
        photoNameEl.textContent = name;
        photoBodyEl.textContent = '';

        if (url) {
          const img = document.createElement('img');
          img.src = url;
          img.alt = `Foto usaha ${name}`;
          img.className = 'img-fluid rounded';
          img.style.maxHeight = '320px';
          img.style.objectFit = 'cover';
          photoBodyEl.appendChild(img);
        } else {
          const icon = document.createElement('i');
          icon.className = 'bi bi-shop';
          photoBodyEl.appendChild(icon);
        }
        photoModal.show();
      });
    });
  }
});
JS;
include __DIR__ . '/../layouts/header.php';
?>

<?= admin_render_flash($flash) ?>

<section class="admin-banner">
  <h1>Approval Status</h1>
  <p>Kelola pengajuan akun depot sebelum dapat digunakan pelanggan.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan pengguna">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-people"></i></span>
    <div><span class="admin-stat-label">Total Pengguna</span><strong class="admin-stat-value"><?= $stats['total_users'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-shop"></i></span>
    <div><span class="admin-stat-label">Total Pemilik Depot</span><strong class="admin-stat-value"><?= $stats['total_depot_owners'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-person"></i></span>
    <div><span class="admin-stat-label">Pelanggan</span><strong class="admin-stat-value"><?= $stats['total_pelanggan'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-hourglass-split"></i></span>
    <div><span class="admin-stat-label">Menunggu Verifikasi</span><strong class="admin-stat-value"><?= $stats['menunggu'] ?></strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Pendaftaran Depot</h2>
      <p>Pengajuan menunggu ditampilkan paling atas. Seluruh persetujuan dicatat dalam log audit.</p>
    </div>
    <span class="admin-count">
      Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> pengajuan
    </span>
  </div>

  <form class="admin-toolbar" method="get" action="dashboard.php">
    <input type="hidden" name="status" value="<?= admin_e($statusFilter) ?>">
    <label class="admin-search">
      <span class="visually-hidden">Cari pengajuan depot</span>
      <input class="form-control" name="q" type="search" value="<?= admin_e($search) ?>" placeholder="Cari nama depot, pemilik, email, atau ID..." autocomplete="off">
    </label>
    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
    <?php if ($search !== '' || $statusFilter !== 'semua'): ?>
    <a class="btn btn-outline-secondary" href="dashboard.php">Reset</a>
    <?php endif; ?>
  </form>

  <div class="admin-filter-chips" aria-label="Filter status verifikasi">
    <a class="admin-filter-chip text-decoration-none <?= $statusFilter === 'semua' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('semua')) ?>">Semua <span><?= $stats['total_all'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $statusFilter === 'menunggu' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('menunggu')) ?>">Menunggu <span><?= $stats['menunggu'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $statusFilter === 'disetujui' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('disetujui')) ?>">Disetujui <span><?= $stats['disetujui'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $statusFilter === 'ditolak' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('ditolak')) ?>">Ditolak <span><?= $stats['ditolak'] ?></span></a>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
      <thead>
        <tr>
          <th>ID Pengguna</th>
          <th>Email</th>
          <th>Nama Depot</th>
          <th>Status</th>
          <th>Foto Usaha</th>
          <th>Verifikasi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($pendingDepots === []): ?>
        <tr>
          <td colspan="6" class="admin-empty">Tidak ada pengajuan yang cocok.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($pendingDepots as $depot): ?>
        <?php
          $status = (string) $depot['status_verifikasi'];
          $ownerCode = 'USR-' . str_pad((string) $depot['owner_id'], 3, '0', STR_PAD_LEFT);
          $photoUrl = admin_safe_photo_url($depot['foto_usaha']);
          $statusClass = admin_depot_verification_class($status);
          $statusLabel = $verifLabels[$status] ?? $status;
        ?>
        <tr>
          <td>
            <strong><?= admin_e($ownerCode) ?></strong>
            <div class="small text-muted"><?= admin_e($depot['owner_nama']) ?></div>
          </td>
          <td><?= admin_e($depot['owner_email']) ?></td>
          <td>
            <strong><?= admin_e($depot['nama_depot']) ?></strong>
            <?php if (!empty($depot['verifier_nama']) && !empty($depot['verified_at'])): ?>
            <div class="small text-muted">
              Oleh <?= admin_e($depot['verifier_nama']) ?> &middot; <?= admin_e(admin_format_date($depot['verified_at'], true)) ?>
            </div>
            <?php endif; ?>
            <?php if ($status === 'ditolak' && !empty($depot['alasan_penolakan'])): ?>
            <div class="small text-danger">Alasan: <?= admin_e($depot['alasan_penolakan']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <span class="admin-status <?= admin_e($statusClass) ?>"><?= admin_e($statusLabel) ?></span>
          </td>
          <td>
            <button class="depot-photo-button" type="button" data-admin-photo
                    data-photo-name="<?= admin_e($depot['nama_depot']) ?>"
                    data-photo-url="<?= admin_e($photoUrl ?? '') ?>"
                    aria-label="Lihat foto usaha <?= admin_e($depot['nama_depot']) ?>">
              <i class="bi bi-shop"></i>
            </button>
          </td>
          <td>
            <div class="verify-actions">
              <button class="verify-button approve <?= $status === 'disetujui' ? 'selected' : '' ?>"
                      type="button"
                      data-verify-trigger
                      data-depot-id="<?= (int) $depot['id'] ?>"
                      data-depot-name="<?= admin_e($depot['nama_depot']) ?>"
                      data-verify-decision="disetujui"
                      aria-label="Setujui <?= admin_e($depot['nama_depot']) ?>"
                      <?= $status === 'disetujui' ? 'disabled' : '' ?>>✓</button>
              <button class="verify-button reject <?= $status === 'ditolak' ? 'selected' : '' ?>"
                      type="button"
                      data-verify-trigger
                      data-depot-id="<?= (int) $depot['id'] ?>"
                      data-depot-name="<?= admin_e($depot['nama_depot']) ?>"
                      data-verify-decision="ditolak"
                      aria-label="Tolak <?= admin_e($depot['nama_depot']) ?>"
                      <?= $status === 'ditolak' ? 'disabled' : '' ?>>✗</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= admin_render_pagination($pagination, ['q' => $search, 'status' => $statusFilter]) ?>
</section>

<div class="modal fade" id="adminVerifyModal" tabindex="-1" aria-labelledby="adminVerifyTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="adminVerifyForm" method="post" action="api.php">
      <?= admin_csrf_field() ?>
      <input type="hidden" name="action" value="verify_depot">
      <input type="hidden" name="depot_id" id="adminVerifyDepotId" value="">
      <input type="hidden" name="decision" id="adminVerifyDecision" value="">
      <input type="hidden" name="return_to" value="<?= admin_e($currentReturnUrl) ?>">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="adminVerifyTitle">Konfirmasi Verifikasi</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p id="adminVerifyText"></p>
        <div id="adminVerifyReasonWrap" hidden>
          <label class="form-label" for="adminVerifyReason">Alasan penolakan <span class="text-muted">(opsional)</span></label>
          <textarea class="form-control" id="adminVerifyReason" name="alasan_penolakan" rows="3" maxlength="255" placeholder="Jelaskan alasan penolakan jika ada..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="adminVerifyConfirm">Konfirmasi</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="adminPhotoModal" tabindex="-1" aria-labelledby="adminPhotoModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="adminPhotoModalTitle">Foto Usaha</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="admin-modal-photo" id="adminPhotoModalBody"><i class="bi bi-shop"></i></div>
        <p class="mt-3 mb-0 text-center" id="adminPhotoModalName"></p>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
