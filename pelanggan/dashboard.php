<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

// Default values (used if tables are empty or not yet migrated)
$stats = [
    'selesai' => 0,
    'galon_bulan_ini' => 0,
];
$recentOrders = [];
$savedDepot = null;
$galonReminder = null;
$usingDummyStats = false;

try {
    // 1. Pesanan selesai & total galon bulan ini
    $stmt = mysqli_prepare(
        $conn,
        'SELECT SUM(CASE WHEN status = "selesai" THEN 1 ELSE 0 END) AS selesai
         FROM pesanan
         WHERE pelanggan_id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $sRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);
    $stats['selesai'] = (int) ($sRow['selesai'] ?? 0);

    $gStmt = mysqli_prepare(
        $conn,
        'SELECT COALESCE(SUM(pi.jumlah), 0) AS total_galon
         FROM pesanan_item pi
         INNER JOIN pesanan p ON p.id = pi.pesanan_id
         WHERE p.pelanggan_id = ?
           AND p.status <> "dibatalkan"
           AND pi.jenis_produk = "galon"
           AND YEAR(p.created_at) = YEAR(CURDATE())
           AND MONTH(p.created_at) = MONTH(CURDATE())'
    );
    mysqli_stmt_bind_param($gStmt, 'i', $userId);
    mysqli_stmt_execute($gStmt);
    $gRow = mysqli_fetch_assoc(mysqli_stmt_get_result($gStmt)) ?: [];
    mysqli_stmt_close($gStmt);
    $stats['galon_bulan_ini'] = (int) ($gRow['total_galon'] ?? 0);

    // 2. 5 pesanan terakhir
    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, kode_pesanan, nama_depot, total, status, created_at
         FROM pesanan
         WHERE pelanggan_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 5'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $recentRows = [];
    $recentIds = [];
    while ($r = mysqli_fetch_assoc($res)) {
        $recentRows[] = $r;
        $recentIds[] = (int) $r['id'];
    }
    mysqli_stmt_close($stmt);

    $itemsMap = pelanggan_items_by_order($conn, $recentIds);
    $statusLabels = order_status_labels();
    foreach ($recentRows as $r) {
        $pid = (int) $r['id'];
        $items = $itemsMap[$pid] ?? [];
        $ringkas = implode(' + ', array_map(static fn(array $it): string => $it['jumlah'] . ' ' . $it['varian'], $items));
        $recentOrders[] = [
            'kode' => pelanggan_order_code($r),
            'depot' => (string) $r['nama_depot'],
            'produk' => $ringkas !== '' ? $ringkas : '-',
            'total' => (int) $r['total'],
            'status_key' => (string) $r['status'],
            'status' => $statusLabels[$r['status']] ?? (string) $r['status'],
            'tanggal' => format_date_id($r['created_at']),
        ];
    }

    // 3. Depot langganan / favorit
    $savedDepot = pelanggan_saved_depot($conn, $userId);

    // 4. Pengingat galon utama
    $rStmt = mysqli_prepare(
        $conn,
        'SELECT jenis, nama_item, jumlah, frekuensi_hari, pemakaian_harian, sisa_stok, mode,
        saluran_whatsapp, saluran_aplikasi, waktu_pengingat, updated_at
         FROM pengingat
         WHERE pelanggan_id = ? AND jenis = "galon"
         ORDER BY id ASC
         LIMIT 1'
    );
    mysqli_stmt_bind_param($rStmt, 'i', $userId);
    mysqli_stmt_execute($rStmt);
    $galonReminder = mysqli_fetch_assoc(mysqli_stmt_get_result($rStmt)) ?: null;
    mysqli_stmt_close($rStmt);
} catch (mysqli_sql_exception $e) {
    error_log('[pelanggan/dashboard] ' . $e->getMessage());
    $usingDummyStats = true;
}

// Ringkasan jadwal pengingat berikutnya
if ($galonReminder !== null) {
    $freqDays = max(1, (int) $galonReminder['frekuensi_hari']);
    $baseTs = !empty($galonReminder['updated_at']) ? strtotime((string) $galonReminder['updated_at']) : time();
    $nextTs = $baseTs + ($freqDays * 86400);
    $daysLeft = max(0, (int) ceil(($nextTs - time()) / 86400));
    $channels = [];
    if ((int) ($galonReminder['saluran_whatsapp'] ?? 1) === 1) $channels[] = 'WhatsApp';
    if ((int) ($galonReminder['saluran_aplikasi'] ?? 1) === 1) $channels[] = 'Aplikasi';

    $nextReminder = [
        'jadwal' => format_date_id(date('Y-m-d H:i:s', $nextTs), true),
        'sisa_hari' => $daysLeft === 0 ? 'Hari ini' : $daysLeft . ' Hari',
        'sisa_hari_text' => $daysLeft === 0 ? 'Hari ini' : $daysLeft . ' hari lagi',
        'produk' => 'Air Galon (' . (int) $galonReminder['jumlah'] . ' galon)',
        'saluran' => $channels !== [] ? implode(' & ', $channels) : 'Aplikasi',
    ];
} else {
    $nextReminder = [
        'jadwal' => 'Sabtu, 26 Des 2026 • 08:00 WIB',
        'sisa_hari' => '2 Hari',
        'sisa_hari_text' => '2 hari lagi',
        'produk' => 'Air Galon (19L)',
        'saluran' => 'WhatsApp & Aplikasi',
    ];
}

$badgeMap = [
    'selesai' => 'is-success',
    'dibatalkan' => 'is-danger',
    'diproses' => 'is-warning',
    'dikirim' => 'is-info',
    'dalam_perjalanan' => 'is-info',
];

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$layout = 'pelanggan';
$r = $galonReminder ?? [];
$modeVal = $r['mode'] ?? 'manual';
$freqVal = (int) ($r['frekuensi_hari'] ?? 3);
$timeVal = (string) ($r['waktu_pengingat'] ?? '1 Hari');
$csrfJson = json_encode(csrf_token());

$inlineScript = <<<JS
(() => {
  const dialog = document.getElementById('reminderDialog');
  const form = document.getElementById('dlgForm');
  const msg = document.getElementById('dlgMsg');
  const el = id => document.getElementById(id);
  if (!dialog || !form) return;

  const togglePanel = () => {
    el('dlgManual').hidden = el('dlgMode').value !== 'manual';
    el('dlgAuto').hidden = el('dlgMode').value !== 'auto';
  };
  el('dlgMode').addEventListener('change', togglePanel);

  el('openReminder').addEventListener('click', () => {
    form.reset();
    togglePanel();
    msg.hidden = true;
    dialog.showModal();
  });
  dialog.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => dialog.close()));

  form.addEventListener('submit', async e => {
    e.preventDefault();
    try {
      const res = await fetch('api.php', {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': {$csrfJson},
        },
        body: JSON.stringify({
          action: 'pengingat_simpan',
          mode: el('dlgMode').value,
          galon_count: Number(el('dlgCount').value),
          frequency: Number(el('dlgFreq').value),
          daily_usage: Number(el('dlgUsage').value),
          remaining_stock: Number(el('dlgStock').value),
          saluran_whatsapp: el('dlgWa').checked,
          saluran_aplikasi: el('dlgApp').checked,
          reminder_time: el('dlgTime').value,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.message);
      window.location.reload();
    } catch (err) {
      msg.textContent = err.message || 'Gagal menyimpan pengingat.';
      msg.hidden = false;
    }
  });
})();
JS;
include __DIR__ . '/../layouts/header.php';
?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Selamat datang kembali</span>
    <h1><?= e($user['nama']) ?></h1>
    <p>Pantau kebutuhan galon dan jadwal pengingat Anda dari satu tempat.</p>
  </div>
  <a class="hf-btn hf-btn-white" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">
    <i class="bi bi-bag-plus" aria-hidden="true"></i> Pesan Sekarang
  </a>
</section>

<section class="hf-stat-grid cols-3" aria-label="Ringkasan pelanggan">
  <article class="hf-stat-card">
    <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-check-circle"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Pesanan Selesai</span>
      <strong class="hf-stat-value"><?= $stats['selesai'] ?></strong>
      <span class="hf-stat-sub">Total pesanan berhasil</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon is-warning" aria-hidden="true"><i class="bi bi-bell"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Sisa Waktu Sebelum Notifikasi</span>
      <strong class="hf-stat-value"><?= e($nextReminder['sisa_hari']) ?></strong>
      <span class="hf-stat-sub">Menuju pengingat berikutnya</span>
    </div>
  </article>

  <article class="hf-stat-card">
    <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-droplet"></i></span>
    <div class="hf-stat-meta">
      <span class="hf-stat-label">Total Galon Bulan Ini</span>
      <strong class="hf-stat-value"><?= $stats['galon_bulan_ini'] ?> Galon</strong>
      <span class="hf-stat-sub">Akumulasi bulan berjalan</span>
    </div>
  </article>
</section>

<section class="hf-reminder-hero" aria-label="Pengingat isi ulang">
  <div class="hf-reminder-hero-info">
    <span class="hf-reminder-hero-icon" aria-hidden="true"><i class="bi bi-alarm"></i></span>
    <div>
      <span class="hf-eyebrow">Pengingat Isi Ulang</span>
      <h2>Jadwal Pengingat Berikutnya: <?= e($nextReminder['jadwal']) ?></h2>
      <p>Pengingat untuk <strong><?= e($nextReminder['produk']) ?></strong> melalui <?= e($nextReminder['saluran']) ?>.</p>
      <div class="hf-reminder-meta">
        <span class="hf-badge is-warning"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Sisa waktu: <?= e($nextReminder['sisa_hari_text']) ?></span>
        <span class="hf-badge is-primary"><?= $galonReminder !== null ? 'Aktif' : 'Default' ?></span>
      </div>
    </div>
  </div>
  <div class="hf-reminder-actions">
   <button type="button" class="hf-btn hf-btn-outline" id="openReminder" <?= $usingDummyStats ? 'disabled' : '' ?>>
    <i class="bi bi-gear" aria-hidden="true"></i> Atur Pengingat
    </button>
<dialog class="dialog" id="invokerDialog" aria-labelledby="invokerDialogLabel">
  <div class="dialog-header">
    <h1 class="dialog-title" id="invokerDialogLabel">Invoker Commands</h1>
    <button type="button" class="btn-close" commandfor="invokerDialog" command="close" aria-label="Close"></button>
  </div>
  <div class="dialog-body">
    <p>This dialog opens with <code>command="show-modal"</code> and closes with <code>command="close"</code>. No Bootstrap JavaScript is involved.</p>
  </div>
  <div class="dialog-footer">
    <button type="button" class="btn-solid theme-secondary" commandfor="invokerDialog" command="close">Close</button>
  </div>
</dialog>
    <a class="hf-btn hf-btn-primary" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">
      <i class="bi bi-bag-plus" aria-hidden="true"></i> Pesan Sekarang
    </a>
  </div>
</section>

<section class="hf-dash-grid">
  <article class="hf-card">
    <div class="hf-card-header">
      <div>
        <span class="hf-eyebrow">Aktivitas terbaru</span>
        <h2>Pesanan Terakhir</h2>
      </div>
      <a class="hf-btn hf-btn-outline hf-btn-sm" href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat Riwayat</a>
    </div>

    <div class="table-responsive">
      <table class="hf-table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Depot</th>
            <th>Produk</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recentOrders === []): ?>
          <tr>
            <td colspan="5" class="hf-empty">Belum ada riwayat pesanan.</td>
          </tr>
          <?php else: ?>
          <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td>
              <strong><?= e($order['kode']) ?></strong>
              <span class="hf-cell-sub"><?= e($order['tanggal']) ?></span>
            </td>
            <td><?= e($order['depot']) ?></td>
            <td><?= e($order['produk']) ?></td>
            <td class="text-nowrap"><?= e(format_rupiah($order['total'])) ?></td>
            <td><span class="hf-badge <?= e($badgeMap[$order['status_key']] ?? 'is-primary') ?>"><?= e($order['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </article>

  <article class="hf-card hf-fav-depot">
    <div class="hf-card-header">
      <div>
        <span class="hf-eyebrow">Depot langganan</span>
        <h2>Depot Favorit</h2>
      </div>
    </div>

    <?php if ($savedDepot === null): ?>
    <div class="hf-fav-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></div>
    <h3>Belum Ada Depot Langganan</h3>
    <p>Simpan depot langganan Anda agar pemesanan berikutnya lebih cepat.</p>
    <a class="hf-btn hf-btn-primary hf-btn-block" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">
      Atur Depot Langganan
    </a>
    <?php else: ?>
    <?php $isRegistered = $savedDepot['depot_id'] !== null && ($savedDepot['status_verifikasi'] ?? '') === 'disetujui'; ?>
    <div class="hf-fav-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></div>
    <h3><?= e($savedDepot['nama_depot']) ?></h3>
    <p><?= e($savedDepot['depot_alamat'] ?: $savedDepot['nomor_whatsapp']) ?></p>
    <span class="hf-badge <?= $isRegistered ? 'is-success' : 'is-info' ?> mb-3">
      <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
      <?= $isRegistered ? 'Terdaftar di Hydro Flow' : 'Depot Langganan Manual' ?>
    </span>
    <a class="hf-btn hf-btn-primary hf-btn-block" href="<?= e(APP_BASE_URL . '/pelanggan/pesan.php?depot=langganan') ?>">
      Pesan dari Depot Ini
    </a>
    <?php endif; ?>
  </article>
</section>
<dialog id="reminderDialog" class="hf-card border-0 shadow m-auto" style="width:min(480px, 92vw)" aria-labelledby="dlgTitle">
  <form id="dlgForm">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h5 mb-0" id="dlgTitle">Atur Pengingat</h2>
      <button type="button" class="btn-close" data-close aria-label="Tutup"></button>
    </div>

    <label class="hf-label" for="dlgMode">Mode</label>
    <select class="form-select mb-3" id="dlgMode">
      <option value="manual" <?= $modeVal === 'manual' ? 'selected' : '' ?>>Manual</option>
      <option value="auto" <?= $modeVal === 'auto' ? 'selected' : '' ?>>Otomatis</option>
    </select>

    <div id="dlgManual">
      <label class="hf-label" for="dlgCount">Jumlah galon</label>
      <input class="hf-input mb-3" type="number" id="dlgCount" min="1" max="20" value="<?= (int) ($r['jumlah'] ?? 2) ?>">
      <label class="hf-label" for="dlgFreq">Frekuensi</label>
      <select class="form-select mb-3" id="dlgFreq">
        <?php foreach (array_unique([1, 2, 3, 7, $freqVal]) as $d): ?>
        <option value="<?= (int) $d ?>" <?= $freqVal === $d ? 'selected' : '' ?>>Setiap <?= (int) $d ?> hari</option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="dlgAuto">
      <label class="hf-label" for="dlgUsage">Pemakaian harian (galon)</label>
      <input class="hf-input mb-3" type="number" id="dlgUsage" min="1" max="20" value="<?= (int) ($r['pemakaian_harian'] ?? 1) ?>">
      <label class="hf-label" for="dlgStock">Sisa stok galon</label>
      <input class="hf-input mb-3" type="number" id="dlgStock" min="0" max="20" value="<?= (int) ($r['sisa_stok'] ?? 2) ?>">
    </div>

    <label class="hf-label" for="dlgTime">Waktu pengingat (sebelum habis)</label>
    <select class="form-select mb-3" id="dlgTime">
      <?php foreach (['1 Hari', '2 Hari', '3 Hari'] as $opt): ?>
      <option <?= $timeVal === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
      <?php endforeach; ?>
    </select>

    <div class="form-check form-switch">
      <input class="form-check-input" type="checkbox" id="dlgWa" <?= (int) ($r['saluran_whatsapp'] ?? 1) === 1 ? 'checked' : '' ?>>
      <label class="form-check-label" for="dlgWa">WhatsApp</label>
    </div>
    <div class="form-check form-switch mb-3">
      <input class="form-check-input" type="checkbox" id="dlgApp" <?= (int) ($r['saluran_aplikasi'] ?? 1) === 1 ? 'checked' : '' ?>>
      <label class="form-check-label" for="dlgApp">Notifikasi aplikasi</label>
    </div>

    <div id="dlgMsg" class="hf-alert is-warning mb-3" role="alert" hidden></div>
    <div class="d-flex justify-content-end gap-2">
      <button type="button" class="hf-btn hf-btn-outline" data-close>Batal</button>
      <button type="submit" class="hf-btn hf-btn-primary">Simpan</button>
    </div>
  </form>
</dialog>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
