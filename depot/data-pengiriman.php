<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('depot');
// ================================
// TODO BACKEND — Data pengiriman depot
// ================================
//
// 1. Ambil pesanan milik depot pemilik login dari pesanan dan pesanan_item.
//
// 2. Tambahkan pencarian, filter status, dan pagination.
//
// 3. Buat endpoint PATCH /api/pesanan/{id}/status untuk mengubah status pesanan.
//
// 4. Validasi pemilik depot, status berikutnya, dan riwayat perubahan status.
//
// 5. Status yang disarankan: diterima, diproses, dikirim, selesai, dibatalkan.
//
// Pengujian:
//
// 6. Uji ubah status milik sendiri, status orang lain ditolak, status urutan tidak valid, dan pencarian.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$status_list = [
    ['label' => 'Baru', 'slug' => 'baru', 'color' => '#2563eb'],
    ['label' => 'Diproses', 'slug' => 'diproses', 'color' => '#d97706'],
    ['label' => 'Dalam Pengiriman', 'slug' => 'dalam-pengiriman', 'color' => '#db2777'],
    ['label' => 'Selesai', 'slug' => 'selesai', 'color' => '#059669'],
    ['label' => 'Dibatalkan', 'slug' => 'dibatalkan', 'color' => '#dc2626'],
];

// Data statis untuk tampilan demo.
$pengiriman = [
    [
        'id'        => 'PNR-1042',
        'pelanggan' => 'Warung Bu Tini',
        'alamat'    => 'Jl. Pelita Batam Centre Blok A2',
        'item'      => '5 galon',
        'total'     => 100000,
        'kurir'     => 'Budi',
        'status'    => 'Dalam Pengiriman',
        'slug'      => 'dalam-pengiriman',
    ],
    [
        'id'        => 'PNR-1041',
        'pelanggan' => 'Pak Joko',
        'alamat'    => 'Perum Bukit Indah Blk. 14',
        'item'      => '2 galon',
        'total'     => 42000,
        'kurir'     => 'Budi',
        'status'    => 'Diproses',
        'slug'      => 'diproses',
    ],
    [
        'id'        => 'PNR-1040',
        'pelanggan' => 'Kos Putri Anggraini',
        'alamat'    => 'Jl. Jati Kulon, Kel. Anggrek',
        'item'      => '9 galon',
        'total'     => 190000,
        'kurir'     => '-',
        'status'    => 'Baru',
        'slug'      => 'baru',
    ],
    [
        'id'        => 'PNR-1039',
        'pelanggan' => 'Ibu Vina',
        'alamat'    => 'Perum Taman Arya Blok CE',
        'item'      => '3 galon',
        'total'     => 69000,
        'kurir'     => 'Andi',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1038',
        'pelanggan' => 'Tekko Sinar Jaya',
        'alamat'    => 'Jl. Jenderal Sudirman No. 51',
        'item'      => '11 galon',
        'total'     => 308000,
        'kurir'     => '-',
        'status'    => 'Dibatalkan',
        'slug'      => 'dibatalkan',
    ],
    [
        'id'        => 'PNR-1037',
        'pelanggan' => 'Rumah Pak Hendra',
        'alamat'    => 'Perum Legenda Malang',
        'item'      => '2 galon',
        'total'     => 45000,
        'kurir'     => '-',
        'status'    => 'Baru',
        'slug'      => 'baru',
    ],
];

$status_counts = ['Baru' => 2, 'Diproses' => 1, 'Dalam Pengiriman' => 1, 'Selesai' => 1, 'Dibatalkan' => 1];
$total_pengiriman = 6;

$pageTitle  = 'Data Pengiriman';
$layout     = 'depot';
$activeMenu = 'pengiriman';
$pageCss    = 'data-pengiriman.css';
include __DIR__ . '/../layouts/header.php';
?>

  <!-- Banner -->
  <section class="banner-pengiriman mb-4">
    <h1>Data Pengiriman</h1>
  </section>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <?php foreach ([
      ['Baru',             'Pesanan Baru',     'baru',       'bi-inbox',        'perlu diterima'],
      ['Diproses',         'Diproses',         'diproses',   'bi-gear',         'sedang dikerjakan'],
      ['Dalam Pengiriman', 'Dalam Pengiriman', 'pengiriman', 'bi-truck',        'sedang dikirim'],
      ['Selesai',          'Selesai',          'selesai',    'bi-check-circle', 'bulan ini'],
      ['Dibatalkan',       'Dibatalkan',       'dibatalkan', 'bi-x-circle',     'bulan ini'],
    ] as [$key, $label, $cls, $icon, $sub]): ?>
    <div class="col-xl col-md-4 col-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon <?= $cls ?>">
              <i class="bi <?= $icon ?>"></i>
            </div>
            <span class="stat-label"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <h2 class="stat-value"><?= $status_counts[$key] ?></h2>
          <span class="stat-sub"><?= htmlspecialchars($sub, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Data Pengiriman Table Card -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">

      <!-- Title & Search Row -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Data Pengiriman</h5>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" placeholder="Cari pesanan / nama pelanggan" id="searchInput">
          </div>
          <button class="btn btn-sm btn-outline-secondary" title="Muat ulang" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise"></i>
          </button>
        </div>
      </div>

      <!-- Filter Tabs -->
      <div class="filter-tabs mb-3">
        <button class="filter-tab active" data-filter="semua">
          Semua <span class="badge-count"><?= $total_pengiriman ?></span>
        </button>
        <?php foreach ($status_list as $status): ?>
        <button class="filter-tab" data-filter="<?= htmlspecialchars($status['slug'], ENT_QUOTES, 'UTF-8') ?>">
          <i class="bi bi-circle-fill" style="font-size:.45rem;color:<?= htmlspecialchars($status['color'], ENT_QUOTES, 'UTF-8') ?>"></i> <?= htmlspecialchars($status['label'], ENT_QUOTES, 'UTF-8') ?>
          <span class="badge-count"><?= $status_counts[$status['label']] ?></span>
        </button>
        <?php endforeach; ?>
      </div>

      <!-- Table -->
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-2">
          <thead>
            <tr>
              <th>ID Pesanan</th>
              <th>Pelanggan</th>
              <th>Alamat</th>
              <th>Item</th>
              <th>Total</th>
              <th>Kurir</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php foreach ($pengiriman as $idx => $p): ?>
            <tr data-status="<?= htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8') ?>">
              <td><span class="text-primary fw-semibold"><?= htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8') ?></span></td>
              <td class="fw-medium"><?= htmlspecialchars($p['pelanggan'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-muted" style="max-width:200px"><?= htmlspecialchars($p['alamat'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($p['item'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="fw-medium">Rp <?= number_format($p['total'], 0, ',', '.') ?></td>
              <td><?= htmlspecialchars($p['kurir'], ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <span class="status-badge status-<?= htmlspecialchars($p['slug'], ENT_QUOTES, 'UTF-8') ?>">
                  <span class="dot"></span>
                  <?= htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </td>
              <td>
                <div class="dropdown">
                  <button class="btn-ubah-status dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    Ubah status <i class="bi bi-chevron-down" style="font-size:.65rem"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header text-muted small">Ubah status menjadi:</li>
                    <?php foreach ($status_list as $status): ?>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2 <?= $p['status'] === $status['label'] ? 'active' : '' ?>"
                         href="#"
                         data-row="<?= $idx ?>"
                         data-new-status="<?= htmlspecialchars($status['slug'], ENT_QUOTES, 'UTF-8') ?>"
                         data-new-label="<?= htmlspecialchars($status['label'], ENT_QUOTES, 'UTF-8') ?>"
                         onclick="updateStatus(this, event)">
                        <span class="dot-sm" style="background:<?= htmlspecialchars($status['color'], ENT_QUOTES, 'UTF-8') ?>"></span>
                        <?= htmlspecialchars($status['label'], ENT_QUOTES, 'UTF-8') ?>
                        <?php if ($p['status'] === $status['label']): ?>
                          <i class="bi bi-check2 ms-auto"></i>
                        <?php endif; ?>
                      </a>
                    </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
        <span class="pagination-info">
          Menampilkan <?= $total_pengiriman ?> dari <?= $total_pengiriman ?> pengiriman
        </span>
        <nav aria-label="Halaman data pengiriman">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item disabled"><a class="page-link" href="#">&laquo;</a></li>
            <li class="page-item active"><a class="page-link" href="#">1</a></li>
            <li class="page-item"><a class="page-link" href="#">2</a></li>
            <li class="page-item"><a class="page-link" href="#">3</a></li>
            <li class="page-item"><a class="page-link" href="#">&raquo;</a></li>
          </ul>
        </nav>
      </div>

    </div>
  </div>

<?php
$inlineScript = <<<'JS'
const filterTabs = document.querySelectorAll('.filter-tab');
const deliveryRows = document.querySelectorAll('#tableBody tr');
const searchInput = document.getElementById('searchInput');

filterTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    filterTabs.forEach(otherTab => otherTab.classList.remove('active'));
    tab.classList.add('active');

    const selectedFilter = tab.dataset.filter;
    document.querySelectorAll('#tableBody tr').forEach(row => {
      const shouldShowRow =
        selectedFilter === 'semua' || row.dataset.status === selectedFilter;
      row.style.display = shouldShowRow ? '' : 'none';
    });

    updateVisibleDeliveryCount();
  });
});

searchInput?.addEventListener('input', () => {
  const searchTerm = searchInput.value.toLowerCase();

  deliveryRows.forEach(row => {
    const matchesSearch = row.textContent.toLowerCase().includes(searchTerm);
    row.style.display = matchesSearch ? '' : 'none';
  });

  updateVisibleDeliveryCount();
});

function updateStatus(statusLink, event) {
  event.preventDefault();
  const row = statusLink.closest('tr');
  const newStatus = statusLink.dataset.newStatus;
  const newLabel = statusLink.dataset.newLabel;

  row.dataset.status = newStatus;

  const statusBadge = row.querySelector('.status-badge');
  statusBadge.className = 'status-badge status-' + newStatus;
  statusBadge.innerHTML = '<span class="dot"></span> ' + newLabel;

  const dropdownItems = statusLink.closest('.dropdown-menu').querySelectorAll('.dropdown-item');
  dropdownItems.forEach(item => {
    item.classList.remove('active');
    const checkIcon = item.querySelector('.bi-check2');
    if (checkIcon) {
      checkIcon.remove();
    }
  });
  statusLink.classList.add('active');
  statusLink.insertAdjacentHTML('beforeend', ' <i class="bi bi-check2 ms-auto"></i>');

  const dropdownToggle = statusLink.closest('.dropdown').querySelector('.dropdown-toggle');
  const dropdown = bootstrap.Dropdown.getInstance(dropdownToggle);
  if (dropdown) {
    dropdown.hide();
  }

  updateDeliveryFilterCounts();
}

function updateVisibleDeliveryCount() {
  const visibleCount = document.querySelectorAll(
    '#tableBody tr:not([style*="display: none"])'
  ).length;
  const totalCount = deliveryRows.length;

  document.querySelector('.pagination-info').textContent =
    'Menampilkan ' + visibleCount + ' dari ' + totalCount + ' pengiriman';
}

function updateDeliveryFilterCounts() {
  const countsByStatus = { semua: deliveryRows.length };

  deliveryRows.forEach(row => {
    const status = row.dataset.status;
    countsByStatus[status] = (countsByStatus[status] || 0) + 1;
  });

  filterTabs.forEach(tab => {
    const badge = tab.querySelector('.badge-count');

    if (badge) {
      badge.textContent = countsByStatus[tab.dataset.filter] ?? 0;
    }
  });
}
JS;
include __DIR__ . '/../layouts/footer.php';
?>
