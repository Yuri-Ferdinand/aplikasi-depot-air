<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('depot');
// ================================
// TODO BACKEND — Riwayat pengiriman depot
// ================================
//
// 1. Ambil pesanan selesai atau dibatalkan milik depot pemilik login.
//
// 2. Tambahkan filter status, tanggal, pencarian, pagination, dan total pendapatan.
//
// 3. Buat endpoint detail pesanan dan ekspor CSV hanya untuk pesanan milik depot tersebut.
//
// 4. Ganti $riwayat dan seluruh angka statis dengan data database.
//
// Pengujian:
//
// 5. Uji periode kosong, filter tanggal, ekspor, detail pesanan sendiri, dan data depot lain ditolak.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
// Data statis untuk tampilan demo.
$riwayat = [
    [
        'id'        => 'PNR-1038',
        'pelanggan' => 'Bu Rino',
        'alamat'    => 'Perum Taman Kopo Blok C5',
        'item'      => '8 galon',
        'total'     => 80000,
        'kurir'     => 'Budi',
        'tanggal'   => '14 Okt 2026, 09:30',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1036',
        'pelanggan' => 'Tekko Sinar Jaya',
        'alamat'    => 'Jl. Jenderal Sudirman No. 4',
        'item'      => '10 galon',
        'total'     => 208000,
        'kurir'     => 'Budi',
        'tanggal'   => '14 Okt 2026, 09:00',
        'status'    => 'Dibatalkan',
        'slug'      => 'dibatalkan',
    ],
    [
        'id'        => 'PNR-1031',
        'pelanggan' => 'Rumah Pak Hendra',
        'alamat'    => 'Perum Legenda Malang',
        'item'      => '3 galon',
        'total'     => 45000,
        'kurir'     => 'Budi',
        'tanggal'   => '13 Okt 2026, 08:15',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1030',
        'pelanggan' => 'Kos Anggraini',
        'alamat'    => 'Jl. Jati Kulon, Kel. 2',
        'item'      => '4 galon',
        'total'     => 100000,
        'kurir'     => 'Andi',
        'tanggal'   => '13 Okt 2026, 17:00',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1035',
        'pelanggan' => 'Pak Budi',
        'alamat'    => 'Komp. Taman Hoya Blok A4',
        'item'      => '2 galon',
        'total'     => 45000,
        'kurir'     => 'Budi',
        'tanggal'   => '12 Okt 2026, 14:20',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1034',
        'pelanggan' => 'Warung Pak Dedi',
        'alamat'    => 'Jl. Malibu No. 71',
        'item'      => '4 galon',
        'total'     => 90000,
        'kurir'     => 'Budi',
        'tanggal'   => '12 Okt 2026, 10:50',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1033',
        'pelanggan' => 'Bu Lina',
        'alamat'    => 'Perum Elisa Asri Blok C5',
        'item'      => '3 galon',
        'total'     => 45000,
        'kurir'     => 'Budi',
        'tanggal'   => '11 Okt 2026, 14:30',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
    [
        'id'        => 'PNR-1032',
        'pelanggan' => 'Badai Bakso BB',
        'alamat'    => 'Jl. Dapta Post No. 7',
        'item'      => '5 galon',
        'total'     => 100000,
        'kurir'     => 'Budi',
        'tanggal'   => '10 Okt 2026, 11:00',
        'status'    => 'Selesai',
        'slug'      => 'selesai',
    ],
];

$pageTitle  = 'Riwayat Pengiriman';
$layout     = 'depot';
$activeMenu = 'riwayat';
$pageCss    = 'riwayat-pengiriman.css';
include __DIR__ . '/../layouts/header.php';
?>

  <!-- Banner -->
  <section class="banner-riwayat mb-4">
    <h1>Riwayat Pengiriman</h1>
  </section>

  <!-- Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon total"><i class="bi bi-box-seam"></i></div>
            <span class="stat-label">Total Pengiriman</span>
          </div>
          <h2 class="stat-value">8</h2>
          <span class="stat-sub">Data contoh</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon selesai"><i class="bi bi-check-circle"></i></div>
            <span class="stat-label">Selesai</span>
          </div>
          <h2 class="stat-value">7</h2>
          <span class="stat-sub">telah berhasil</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon dibatalkan"><i class="bi bi-x-circle"></i></div>
            <span class="stat-label">Dibatalkan</span>
          </div>
          <h2 class="stat-value">1</h2>
          <span class="stat-sub">dari total</span>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card stat-card border-0 h-100">
        <div class="card-body">
          <div class="d-flex align-items-center gap-2 mb-2">
            <div class="stat-icon pendapatan"><i class="bi bi-wallet2"></i></div>
            <span class="stat-label">Total Pendapatan</span>
          </div>
          <h2 class="stat-value smaller">Rp 515.000</h2>
          <span class="stat-sub">dari pesanan selesai</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Arsip Pengiriman Card -->
  <div class="card border-0 shadow-sm">
    <div class="card-body">
      <h5 class="fw-bold mb-3">Arsip Pengiriman</h5>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="filter-tabs">
          <button class="filter-tab active" data-filter="semua">
            Semua <span class="badge-count">8</span>
          </button>
          <button class="filter-tab" data-filter="selesai">
            <i class="bi bi-circle-fill text-success" style="font-size:.45rem"></i> Selesai
            <span class="badge-count">7</span>
          </button>
          <button class="filter-tab" data-filter="dibatalkan">
            <i class="bi bi-circle-fill text-danger" style="font-size:.45rem"></i> Dibatalkan
            <span class="badge-count">1</span>
          </button>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" placeholder="Cari pesanan / pelanggan" id="searchInput">
          </div>
          <div class="date-filter d-flex align-items-center gap-2">
            <input type="date" class="form-control" id="dateFilter" value="2026-10-14">
            <button class="btn-ekspor" id="btnEkspor" type="button">
              <i class="bi bi-download"></i> Ekspor
            </button>
          </div>
        </div>
      </div>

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
              <th>Tanggal / Waktu</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="tableBody">
            <?php foreach ($riwayat as $r): ?>
            <tr data-status="<?= htmlspecialchars($r['slug'], ENT_QUOTES, 'UTF-8') ?>">
              <td><span class="text-primary fw-semibold"><?= htmlspecialchars($r['id'], ENT_QUOTES, 'UTF-8') ?></span></td>
              <td class="fw-medium"><?= htmlspecialchars($r['pelanggan'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-muted" style="max-width:200px"><?= htmlspecialchars($r['alamat'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($r['item'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="fw-medium">Rp <?= number_format($r['total'], 0, ',', '.') ?></td>
              <td><?= htmlspecialchars($r['kurir'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="text-muted small"><?= htmlspecialchars($r['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
              <td>
                <span class="status-badge status-<?= htmlspecialchars($r['slug'], ENT_QUOTES, 'UTF-8') ?>">
                  <span class="dot"></span>
                  <?= htmlspecialchars($r['status'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </td>
              <td>
                <a href="#" class="btn-detail" onclick="showDetail(this, event)" title="Lihat detail">Detail</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
        <span class="pagination-info">
          Menampilkan 8 dari 8 riwayat
        </span>
        <nav aria-label="Halaman riwayat pengiriman">
          <ul class="pagination pagination-sm mb-0">
            <li class="page-item disabled"><a class="page-link" href="#">&laquo; Sebelumnya</a></li>
            <li class="page-item active"><a class="page-link" href="#">1</a></li>
            <li class="page-item"><a class="page-link" href="#">2</a></li>
            <li class="page-item"><a class="page-link" href="#">3</a></li>
            <li class="page-item"><a class="page-link" href="#">Berikutnya &raquo;</a></li>
          </ul>
        </nav>
      </div>
    </div>
  </div>

<!-- Detail Modal -->
<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:14px; border:none;">
      <div class="modal-header border-0 pb-0">
        <h6 class="modal-title fw-bold" id="detailModalLabel">Detail Pengiriman</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body" id="detailBody"></div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<?php
$inlineScript = <<<'JS'
const historyFilterTabs = document.querySelectorAll('.filter-tab');
const deliveryHistoryRows = document.querySelectorAll('#tableBody tr');
const historySearchInput = document.getElementById('searchInput');

historyFilterTabs.forEach(tab => {
  tab.addEventListener('click', () => {
    historyFilterTabs.forEach(otherTab => otherTab.classList.remove('active'));
    tab.classList.add('active');

    const selectedFilter = tab.dataset.filter;
    deliveryHistoryRows.forEach(row => {
      const shouldShowRow =
        selectedFilter === 'semua' || row.dataset.status === selectedFilter;
      row.style.display = shouldShowRow ? '' : 'none';
    });

    updateVisibleHistoryCount();
  });
});

historySearchInput?.addEventListener('input', () => {
  const searchTerm = historySearchInput.value.toLowerCase();

  deliveryHistoryRows.forEach(row => {
    const matchesSearch = row.textContent.toLowerCase().includes(searchTerm);
    row.style.display = matchesSearch ? '' : 'none';
  });

  updateVisibleHistoryCount();
});

function showDetail(detailLink, event) {
  event.preventDefault();
  const row = detailLink.closest('tr');
  const cells = row.querySelectorAll('td');
  const detailMarkup = `
    <table class="table table-borderless table-sm mb-0">
      <tr><td class="text-muted" style="width:40%">ID Pesanan</td><td class="fw-semibold">${cells[0].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Pelanggan</td><td>${cells[1].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Alamat</td><td>${cells[2].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Item</td><td>${cells[3].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Total</td><td class="fw-semibold">${cells[4].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Kurir</td><td>${cells[5].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Tanggal</td><td>${cells[6].textContent.trim()}</td></tr>
      <tr><td class="text-muted">Status</td><td>${cells[7].innerHTML}</td></tr>
    </table>`;
  document.getElementById('detailBody').innerHTML = detailMarkup;
  new bootstrap.Modal(document.getElementById('detailModal')).show();
}

function updateVisibleHistoryCount() {
  const visibleCount = document.querySelectorAll(
    '#tableBody tr:not([style*="display: none"])'
  ).length;
  const totalCount = deliveryHistoryRows.length;

  document.querySelector('.pagination-info').textContent =
    'Menampilkan ' + visibleCount + ' dari ' + totalCount + ' riwayat';
}

document.getElementById('btnEkspor')?.addEventListener('click', () => {
  alert('Fitur ekspor akan segera tersedia.');
});
JS;
include __DIR__ . '/../layouts/footer.php';
?>
