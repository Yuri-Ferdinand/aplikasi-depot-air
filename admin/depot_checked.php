<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = admin_require_page($conn);
$flash = admin_flash_get();

// Filter, pencarian, dan pagination server-side
$search = trim((string) ($_GET['q'] ?? ''));
$allowedFilters = ['semua', 'disetujui', 'menunggu', 'ditolak', 'buka', 'tutup', 'tidak_aktif', 'baru'];
$filter = (string) ($_GET['status'] ?? 'semua');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'semua';
}
$requestedPage = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Ringkasan statistik depot & pesanan hari ini
$depotStatRes = mysqli_query(
    $conn,
    'SELECT
        COUNT(*) AS total_all,
        SUM(CASE WHEN status_verifikasi = "disetujui" THEN 1 ELSE 0 END) AS total_disetujui,
        SUM(CASE WHEN status_verifikasi = "menunggu" THEN 1 ELSE 0 END) AS total_menunggu,
        SUM(CASE WHEN status_verifikasi = "ditolak" THEN 1 ELSE 0 END) AS total_ditolak,
        SUM(CASE WHEN status_verifikasi = "disetujui" AND status_operasional = "buka" THEN 1 ELSE 0 END) AS total_beroperasi,
        SUM(CASE WHEN status_operasional = "buka" THEN 1 ELSE 0 END) AS total_buka,
        SUM(CASE WHEN status_operasional = "tutup" THEN 1 ELSE 0 END) AS total_tutup,
        SUM(CASE WHEN status_operasional = "tidak_aktif" THEN 1 ELSE 0 END) AS total_tidak_aktif,
        SUM(CASE WHEN status_verifikasi = "disetujui"
                  AND YEAR(verified_at) = YEAR(CURDATE())
                  AND MONTH(verified_at) = MONTH(CURDATE()) THEN 1 ELSE 0 END) AS disetujui_bulan_ini
     FROM depots'
);
$depotStats = mysqli_fetch_assoc($depotStatRes) ?: [];
mysqli_free_result($depotStatRes);

$orderTodayRes = mysqli_query(
    $conn,
    'SELECT COUNT(*) AS total FROM pesanan WHERE DATE(created_at) = CURDATE()'
);
$ordersToday = (int) (mysqli_fetch_assoc($orderTodayRes)['total'] ?? 0);
mysqli_free_result($orderTodayRes);

$stats = [
    'total_all' => (int) ($depotStats['total_all'] ?? 0),
    'disetujui' => (int) ($depotStats['total_disetujui'] ?? 0),
    'menunggu' => (int) ($depotStats['total_menunggu'] ?? 0),
    'ditolak' => (int) ($depotStats['total_ditolak'] ?? 0),
    'beroperasi' => (int) ($depotStats['total_beroperasi'] ?? 0),
    'buka' => (int) ($depotStats['total_buka'] ?? 0),
    'tutup' => (int) ($depotStats['total_tutup'] ?? 0),
    'tidak_aktif' => (int) ($depotStats['total_tidak_aktif'] ?? 0),
    'disetujui_bulan_ini' => (int) ($depotStats['disetujui_bulan_ini'] ?? 0),
    'orders_today' => $ordersToday,
];

// Bangun WHERE clause
$where = [];
$params = [];
$types = '';

if (in_array($filter, ['disetujui', 'menunggu', 'ditolak'], true)) {
    $where[] = 'd.status_verifikasi = ?';
    $params[] = $filter;
    $types .= 's';
} elseif (in_array($filter, ['buka', 'tutup', 'tidak_aktif'], true)) {
    $where[] = 'd.status_operasional = ?';
    $params[] = $filter;
    $types .= 's';
} elseif ($filter === 'baru') {
    $where[] = 'd.status_verifikasi = "disetujui" AND YEAR(d.verified_at) = YEAR(CURDATE()) AND MONTH(d.verified_at) = MONTH(CURDATE())';
}

if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(d.nama_depot LIKE ? OR u.nama LIKE ? OR u.email LIKE ? OR d.alamat LIKE ?)';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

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

// Ambil seluruh depot sesuai filter beserta owner, verifikator, koordinat, dan dua status terpisah
$listSql = 'SELECT d.id, d.owner_id, d.nama_depot, d.deskripsi, d.alamat,
                   d.latitude, d.longitude, d.no_telepon, d.jam_operasional, d.foto_usaha,
                   d.status_verifikasi, d.alasan_penolakan, d.verified_at,
                   d.status_operasional, d.created_at,
                   u.nama AS pemilik_nama, u.email AS pemilik_email,
                   v.nama AS verifier_nama
            FROM depots d
            INNER JOIN users u ON u.id = d.owner_id
            LEFT JOIN users v ON v.id = d.verified_by
            ' . $whereSql . '
            ORDER BY d.id DESC
            LIMIT ? OFFSET ?';
$lStmt = mysqli_prepare($conn, $listSql);
$listTypes = $types . 'ii';
$listParams = array_merge($params, [$pagination['per_page'], $pagination['offset']]);
mysqli_stmt_bind_param($lStmt, $listTypes, ...$listParams);
mysqli_stmt_execute($lStmt);
$lRes = mysqli_stmt_get_result($lStmt);

$depots = [];
$depotIds = [];
while ($row = mysqli_fetch_assoc($lRes)) {
    $depots[] = $row;
    $depotIds[] = (int) $row['id'];
}
mysqli_stmt_close($lStmt);

// Ambil produk seluruh depot pada halaman aktif dalam 1 query batch
$productsByDepot = [];
if ($depotIds !== []) {
    $placeholders = implode(',', array_fill(0, count($depotIds), '?'));
    $pSql = 'SELECT depot_id, jenis, nama_produk, harga, is_available
             FROM products
             WHERE depot_id IN (' . $placeholders . ')
             ORDER BY jenis ASC, nama_produk ASC';
    $pStmt = mysqli_prepare($conn, $pSql);
    $pTypes = str_repeat('i', count($depotIds));
    mysqli_stmt_bind_param($pStmt, $pTypes, ...$depotIds);
    mysqli_stmt_execute($pStmt);
    $pRes = mysqli_stmt_get_result($pStmt);
    while ($pRow = mysqli_fetch_assoc($pRes)) {
        $productsByDepot[(int) $pRow['depot_id']][] = [
            'jenis' => (string) $pRow['jenis'],
            'nama_produk' => (string) $pRow['nama_produk'],
            'harga' => (int) $pRow['harga'],
            'is_available' => (int) $pRow['is_available'] === 1,
        ];
    }
    mysqli_stmt_close($pStmt);
}

$verifLabels = admin_depot_verification_labels();
$opLabels = admin_depot_operational_labels();

$buildChipUrl = static function (string $targetFilter) use ($search): string {
    $query = ['status' => $targetFilter];
    if ($search !== '') {
        $query['q'] = $search;
    }
    return '?' . http_build_query($query);
};

$currentReturnUrl = 'depot_checked.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Pemeriksaan Depot';
$layout = 'admin';
$activeMenu = 'depot-terverifikasi';
$inlineScript = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
  const modalEl = document.getElementById('adminDepotDetailModal');
  if (!modalEl || !window.bootstrap) {
    return;
  }
  const detailModal = new bootstrap.Modal(modalEl);

  const setText = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  };

  document.querySelectorAll('[data-admin-depot-detail]').forEach(button => {
    button.addEventListener('click', () => {
      const data = JSON.parse(button.dataset.detail || '{}');
      setText('adminDepotTitle', data.nama || 'Detail Depot');
      setText('adminDepotName', data.nama || '-');
      setText('adminDepotOwner', `${data.pemilik || '-'}${data.pemilik_email ? ` (${data.pemilik_email})` : ''}`);
      setText('adminDepotAddress', data.alamat || '-');
      setText('adminDepotCoords', data.koordinat || 'Belum diatur');
      setText('adminDepotPhone', data.telepon || '-');
      setText('adminDepotHours', data.jam_operasional || '-');
      setText('adminDepotDesc', data.deskripsi || '-');
      setText('adminDepotVerifStatus', data.status_verifikasi_label || '-');
      setText('adminDepotVerifier', data.verifier_info || '-');
      setText('adminDepotNote', data.catatan || '-');
      setText('adminDepotOpStatus', data.status_operasional_label || '-');

      const photoWrap = document.getElementById('adminDepotPhotoWrap');
      photoWrap.textContent = '';
      if (data.foto_url) {
        const img = document.createElement('img');
        img.src = data.foto_url;
        img.alt = `Foto ${data.nama || 'depot'}`;
        img.className = 'img-fluid rounded';
        img.style.maxHeight = '240px';
        img.style.objectFit = 'cover';
        photoWrap.appendChild(img);
      } else {
        const icon = document.createElement('i');
        icon.className = 'bi bi-shop';
        photoWrap.appendChild(icon);
      }

      const productList = document.getElementById('adminDepotProducts');
      productList.textContent = '';
      const products = Array.isArray(data.produk) ? data.produk : [];
      if (products.length === 0) {
        const emptyItem = document.createElement('li');
        emptyItem.className = 'text-muted justify-content-center';
        emptyItem.textContent = 'Belum ada produk terdaftar.';
        productList.appendChild(emptyItem);
      } else {
        products.forEach(product => {
          const item = document.createElement('li');
          const nameWrap = document.createElement('span');
          nameWrap.textContent = product.nama_produk + (product.is_available ? '' : ' (Habis)');
          const price = document.createElement('strong');
          price.textContent = `Rp ${Number(product.harga || 0).toLocaleString('id-ID')}`;
          item.append(nameWrap, price);
          productList.appendChild(item);
        });
      }

      const opIdInput = document.getElementById('adminOpDepotId');
      const opSelect = document.getElementById('adminOpStatusSelect');
      if (opIdInput) opIdInput.value = data.id || '';
      if (opSelect) opSelect.value = data.status_operasional || 'buka';

      detailModal.show();
    });
  });
});
JS;
include __DIR__ . '/../layouts/header.php';
?>

<?= admin_render_flash($flash) ?>

<section class="admin-banner">
  <h1>Pemeriksaan Depot Terdaftar</h1>
  <p>Status verifikasi admin dan status operasional buka/tutup depot dikelola secara terpisah.</p>
</section>

<section class="admin-stat-grid" aria-label="Ringkasan depot">
  <article class="admin-stat">
    <span class="admin-stat-icon"><i class="bi bi-shop"></i></span>
    <div><span class="admin-stat-label">Depot Disetujui</span><strong class="admin-stat-value"><?= $stats['disetujui'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon success"><i class="bi bi-check-circle"></i></span>
    <div><span class="admin-stat-label">Disetujui &amp; Buka</span><strong class="admin-stat-value"><?= $stats['beroperasi'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon warning"><i class="bi bi-calendar-check"></i></span>
    <div><span class="admin-stat-label">Disetujui Bulan Ini</span><strong class="admin-stat-value"><?= $stats['disetujui_bulan_ini'] ?></strong></div>
  </article>
  <article class="admin-stat">
    <span class="admin-stat-icon danger"><i class="bi bi-box-seam"></i></span>
    <div><span class="admin-stat-label">Pesanan Hari Ini</span><strong class="admin-stat-value"><?= $stats['orders_today'] ?></strong></div>
  </article>
</section>

<section class="admin-card">
  <div class="admin-card-header">
    <div>
      <h2>Daftar Seluruh Depot</h2>
      <p>Mengubah status operasional tidak pernah mengubah status verifikasi admin.</p>
    </div>
    <span class="admin-count">
      Menampilkan <?= $pagination['from'] ?>–<?= $pagination['to'] ?> dari <?= $pagination['total'] ?> depot
    </span>
  </div>

  <form class="admin-toolbar" method="get" action="depot_checked.php">
    <input type="hidden" name="status" value="<?= admin_e($filter) ?>">
    <label class="admin-search">
      <span class="visually-hidden">Cari depot</span>
      <input class="form-control" name="q" type="search" value="<?= admin_e($search) ?>" placeholder="Cari nama depot, pemilik, email, atau alamat..." autocomplete="off">
    </label>
    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
    <?php if ($search !== '' || $filter !== 'semua'): ?>
    <a class="btn btn-outline-secondary" href="depot_checked.php">Reset</a>
    <?php endif; ?>
  </form>

  <div class="admin-filter-chips" aria-label="Filter depot">
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'semua' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('semua')) ?>">Semua <span><?= $stats['total_all'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'disetujui' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('disetujui')) ?>">Disetujui <span><?= $stats['disetujui'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'menunggu' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('menunggu')) ?>">Menunggu <span><?= $stats['menunggu'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'ditolak' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('ditolak')) ?>">Ditolak <span><?= $stats['ditolak'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'buka' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('buka')) ?>">Buka <span><?= $stats['buka'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'tutup' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('tutup')) ?>">Tutup <span><?= $stats['tutup'] ?></span></a>
    <a class="admin-filter-chip text-decoration-none <?= $filter === 'tidak_aktif' ? 'active' : '' ?>" href="<?= admin_e($buildChipUrl('tidak_aktif')) ?>">Tidak Aktif <span><?= $stats['tidak_aktif'] ?></span></a>
  </div>

  <div class="table-responsive">
    <table class="table admin-table mb-0">
      <thead>
        <tr>
          <th>Tgl Verifikasi</th>
          <th>Nama Depot</th>
          <th>Pemilik</th>
          <th>Verifikasi Admin</th>
          <th>Status Operasional</th>
          <th>Produk &amp; Koordinat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($depots === []): ?>
        <tr>
          <td colspan="7" class="admin-empty">Tidak ada depot yang cocok.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($depots as $depot): ?>
        <?php
          $depotId = (int) $depot['id'];
          $products = $productsByDepot[$depotId] ?? [];
          $jenisSet = array_unique(array_map(static fn(array $p): string => $p['jenis'], $products));
          sort($jenisSet);
          $layananText = $jenisSet !== []
              ? implode(' & ', array_map(static fn(string $j): string => $j === 'gas' ? 'Gas' : 'Galon', $jenisSet))
              : 'Belum ada produk';

          $lat = $depot['latitude'] !== null ? (float) $depot['latitude'] : null;
          $lng = $depot['longitude'] !== null ? (float) $depot['longitude'] : null;
          $hasCoords = ($lat !== null && $lng !== null && ($lat != 0.0 || $lng != 0.0));
          $coordText = $hasCoords ? sprintf('%.5f, %.5f', $lat, $lng) : 'Koordinat belum diatur';

          $verifStatus = (string) $depot['status_verifikasi'];
          $opStatus = (string) $depot['status_operasional'];
          $verifierInfo = !empty($depot['verifier_nama']) && !empty($depot['verified_at'])
              ? $depot['verifier_nama'] . ' (' . admin_format_date($depot['verified_at'], true) . ')'
              : 'Belum diverifikasi';

          $detailPayload = [
              'id' => $depotId,
              'nama' => (string) $depot['nama_depot'],
              'pemilik' => (string) $depot['pemilik_nama'],
              'pemilik_email' => (string) $depot['pemilik_email'],
              'alamat' => (string) $depot['alamat'],
              'telepon' => (string) $depot['no_telepon'],
              'jam_operasional' => (string) $depot['jam_operasional'],
              'deskripsi' => (string) ($depot['deskripsi'] ?? ''),
              'koordinat' => $coordText,
              'foto_url' => admin_safe_photo_url($depot['foto_usaha']),
              'status_verifikasi' => $verifStatus,
              'status_verifikasi_label' => $verifLabels[$verifStatus] ?? $verifStatus,
              'verifier_info' => $verifierInfo,
              'catatan' => (string) ($depot['alasan_penolakan'] ?? ''),
              'status_operasional' => $opStatus,
              'status_operasional_label' => $opLabels[$opStatus] ?? $opStatus,
              'produk' => $products,
          ];
          $detailJson = json_encode($detailPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ?>
        <tr>
          <td><?= admin_e(!empty($depot['verified_at']) ? admin_format_date($depot['verified_at']) : '-') ?></td>
          <td>
            <strong><?= admin_e($depot['nama_depot']) ?></strong>
            <div class="small text-muted"><?= admin_e($depot['alamat']) ?></div>
          </td>
          <td>
            <?= admin_e($depot['pemilik_nama']) ?>
            <div class="small text-muted"><?= admin_e($depot['pemilik_email']) ?></div>
          </td>
          <td>
            <span class="admin-status <?= admin_e(admin_depot_verification_class($verifStatus)) ?>">
              <?= admin_e($verifLabels[$verifStatus] ?? $verifStatus) ?>
            </span>
          </td>
          <td>
            <span class="admin-status <?= admin_e(admin_depot_operational_class($opStatus)) ?>">
              <?= admin_e($opLabels[$opStatus] ?? $opStatus) ?>
            </span>
          </td>
          <td>
            <div><?= admin_e($layananText) ?> <small class="text-muted">(<?= count($products) ?>)</small></div>
            <small class="<?= $hasCoords ? 'text-muted' : 'text-warning' ?>"><?= admin_e($coordText) ?></small>
          </td>
          <td>
            <button class="btn btn-sm btn-outline-primary admin-action-button" type="button"
                    data-admin-depot-detail data-detail="<?= admin_e($detailJson) ?>">
              Detail
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?= admin_render_pagination($pagination, ['q' => $search, 'status' => $filter]) ?>
</section>

<div class="modal fade" id="adminDepotDetailModal" tabindex="-1" aria-labelledby="adminDepotTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-5" id="adminDepotTitle">Detail Depot</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-4">
          <div class="col-md-4">
            <div class="admin-modal-photo" id="adminDepotPhotoWrap"><i class="bi bi-shop"></i></div>
          </div>
          <div class="col-md-8">
            <dl class="admin-detail-grid">
              <dt>Nama depot</dt><dd id="adminDepotName"></dd>
              <dt>Pemilik</dt><dd id="adminDepotOwner"></dd>
              <dt>Alamat</dt><dd id="adminDepotAddress"></dd>
              <dt>Koordinat</dt><dd id="adminDepotCoords"></dd>
              <dt>Telepon</dt><dd id="adminDepotPhone"></dd>
              <dt>Jam operasional</dt><dd id="adminDepotHours"></dd>
              <dt>Deskripsi</dt><dd id="adminDepotDesc"></dd>
              <dt>Verifikasi</dt><dd id="adminDepotVerifStatus"></dd>
              <dt>Diverifikasi oleh</dt><dd id="adminDepotVerifier"></dd>
              <dt>Catatan admin</dt><dd id="adminDepotNote"></dd>
              <dt>Operasional</dt><dd id="adminDepotOpStatus"></dd>
            </dl>
          </div>
        </div>

        <h3 class="fs-6 mt-4 mb-2">Produk &amp; Harga</h3>
        <ul class="admin-product-list" id="adminDepotProducts"></ul>

        <hr class="my-4">
        <form method="post" action="api.php" class="row g-2 align-items-end">
          <?= admin_csrf_field() ?>
          <input type="hidden" name="action" value="depot_operational_status">
          <input type="hidden" name="depot_id" id="adminOpDepotId" value="">
          <input type="hidden" name="return_to" value="<?= admin_e($currentReturnUrl) ?>">
          <div class="col-sm-8">
            <label class="form-label fw-semibold mb-1" for="adminOpStatusSelect">Ubah Status Operasional (tidak mengubah verifikasi)</label>
            <select class="form-select" id="adminOpStatusSelect" name="status_operasional" required>
              <?php foreach ($opLabels as $val => $label): ?>
              <option value="<?= admin_e($val) ?>"><?= admin_e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-4">
            <button type="submit" class="btn btn-primary w-100">Simpan Operasional</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
