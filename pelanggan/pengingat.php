<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

$mainReminder = null;
$customReminders = [];
$doneCount = 0;
$pengingatHistory = [];

try {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, jenis, nama_item, jumlah, liter, frekuensi_hari, pemakaian_harian,
                sisa_stok, mode, saluran_whatsapp, saluran_aplikasi, waktu_pengingat, updated_at
         FROM pengingat
         WHERE pelanggan_id = ?
         ORDER BY id ASC'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        if ($r['jenis'] === 'galon' && $mainReminder === null) {
            $mainReminder = $r;
        } elseif ($r['jenis'] === 'custom') {
            $customReminders[] = $r;
        }
    }
    mysqli_stmt_close($stmt);

    $doneStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM pesanan WHERE pelanggan_id = ? AND status = "selesai"');
    mysqli_stmt_bind_param($doneStmt, 'i', $userId);
    mysqli_stmt_execute($doneStmt);
    $doneCount = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($doneStmt))['cnt'] ?? 0);
    mysqli_stmt_close($doneStmt);

    $hStmt = mysqli_prepare(
        $conn,
        'SELECT jenis, saluran, status, created_at
         FROM pengingat_riwayat
         WHERE pelanggan_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 15'
    );
    mysqli_stmt_bind_param($hStmt, 'i', $userId);
    mysqli_stmt_execute($hStmt);
    $hRes = mysqli_stmt_get_result($hStmt);
    while ($hr = mysqli_fetch_assoc($hRes)) {
        $pengingatHistory[] = [
            'tanggal' => format_date_id($hr['created_at'], true),
            'jenis' => (string) $hr['jenis'],
            'saluran' => (string) $hr['saluran'],
            'status' => (string) $hr['status'],
        ];
    }
    mysqli_stmt_close($hStmt);
} catch (mysqli_sql_exception $e) {
    error_log('[pelanggan/pengingat] ' . $e->getMessage());
}

$modeVal = $mainReminder['mode'] ?? 'manual';
$galonCountVal = (int) ($mainReminder['jumlah'] ?? 2);
$freqVal = (int) ($mainReminder['frekuensi_hari'] ?? 3);
$dailyUsageVal = (int) ($mainReminder['pemakaian_harian'] ?? 1);
$remainingVal = (int) ($mainReminder['sisa_stok'] ?? 2);
$waChecked = ($mainReminder === null) || ((int) $mainReminder['saluran_whatsapp'] === 1);
$appChecked = ($mainReminder === null) || ((int) $mainReminder['saluran_aplikasi'] === 1);
$timeVal = (string) ($mainReminder['waktu_pengingat'] ?? '1 Hari');

$csrfToken = csrf_token();
$csrfJson = json_encode($csrfToken);

$pageTitle = 'Pengingat';
$activeMenu = 'pengingat';
$layout = 'pelanggan';

$inlineScript = <<<JS
(() => {
  const csrfToken = {$csrfJson};
  const form = document.getElementById('reminderForm');
  if (!form) return;

  const modeInput = document.getElementById('mode');
  const freqButtons = [...form.querySelectorAll('[data-frequency]')];
  const freqInput = document.getElementById('frequency');
  const addBtn = document.getElementById('addReminder');
  const nameInput = document.getElementById('reminderName');
  const litersInput = document.getElementById('reminderLiters');
  const listEl = document.getElementById('reminderList');
  const feedback = document.getElementById('reminderFeedback');

  function showMsg(msg, type = 'is-success') {
    feedback.textContent = msg;
    feedback.className = 'hf-alert ' + type + ' mt-3 mb-0';
    feedback.hidden = false;
  }

  freqButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      freqButtons.forEach(b => {
        const sel = b === btn;
        b.classList.toggle('active', sel);
        b.setAttribute('aria-pressed', String(sel));
      });
      freqInput.value = btn.dataset.frequency;
    });
  });

  addBtn?.addEventListener('click', async () => {
    const nama_item = nameInput.value.trim();
    const liter = Number(litersInput.value);
    if (!nama_item || !Number.isFinite(liter) || liter < 1) {
      showMsg('Isi nama pengingat dan jumlah liter lebih dari 0.', 'is-warning');
      return;
    }

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ action: 'pengingat_tambah', nama_item, liter }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        showMsg(data.message || 'Gagal menambah pengingat.', 'is-warning');
        return;
      }
      window.location.reload();
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'is-warning');
    }
  });

  listEl?.addEventListener('click', async e => {
    const delBtn = e.target.closest('[data-delete-reminder]');
    if (!delBtn) return;
    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ action: 'pengingat_hapus', id: Number(delBtn.dataset.deleteReminder) }),
      });
      const data = await res.json();
      if (res.ok && data.success) {
        window.location.reload();
      } else {
        showMsg(data.message || 'Gagal menghapus pengingat.', 'is-warning');
      }
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'is-warning');
    }
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    try {
      const res = await fetch('api.php', {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({
          action: 'pengingat_simpan',
          mode: modeInput.value,
          galon_count: Number(document.getElementById('galonCount').value),
          frequency: Number(freqInput.value),
          daily_usage: Number(document.getElementById('dailyUsage').value),
          remaining_stock: Number(document.getElementById('remainingStock').value),
          saluran_whatsapp: document.getElementById('whatsappChannel').checked,
          saluran_aplikasi: document.getElementById('appChannel').checked,
          reminder_time: document.getElementById('reminderTime').value,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        showMsg(data.message || 'Gagal menyimpan pengaturan pengingat.', 'is-warning');
        return;
      }
      showMsg(data.message || 'Pengaturan pengingat berhasil disimpan.', 'is-success');
      setTimeout(() => window.location.reload(), 600);
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'is-warning');
    }
  });
})();
JS;

include __DIR__ . '/../layouts/header.php';
?>

<section class="hf-banner">
  <div>
    <h1>Pengaturan Pengingat</h1>
    <p>Atur jadwal pengingat otomatis maupun manual agar stok galon dan gas tidak terlambat diisi ulang.</p>
  </div>
  <a class="hf-btn hf-btn-white" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">
    <i class="bi bi-bag-plus" aria-hidden="true"></i> Pesan Sekarang
  </a>
</section>

<section class="row g-3 mb-4" aria-label="Ringkasan stok">
  <div class="col-md-6">
    <article class="hf-card h-100">
      <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="hf-stat-icon" aria-hidden="true"><i class="bi bi-droplet-fill"></i></span>
          <div>
            <h2 class="h6 fw-bold mb-1">Air Galon</h2>
            <span class="hf-badge is-primary"><?= $modeVal === 'auto' ? 'Otomatis' : 'Manual' ?></span>
          </div>
        </div>
        <strong class="fs-4 text-primary"><?= $mainReminder !== null ? (int) $mainReminder['jumlah'] . ' gln' : '-' ?></strong>
      </div>
      <div class="d-flex justify-content-between small text-muted">
        <span>Frekuensi<strong class="d-block text-dark"><?= $mainReminder !== null ? 'Setiap ' . (int) $mainReminder['frekuensi_hari'] . ' hari' : 'Belum diatur' ?></strong></span>
        <span class="text-end">Waktu pengingat<strong class="d-block text-dark"><?= e($timeVal) ?> sebelum habis</strong></span>
      </div>
    </article>
  </div>

  <div class="col-md-6">
    <article class="hf-card h-100">
      <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="hf-stat-icon is-success" aria-hidden="true"><i class="bi bi-stars"></i></span>
          <div>
            <h2 class="h6 fw-bold mb-1">Estimasi Otomatis</h2>
            <span class="hf-badge <?= $doneCount >= 2 ? 'is-success' : 'is-info' ?>"><?= $doneCount >= 2 ? 'Aktif' : 'Menunggu data' ?></span>
          </div>
        </div>
        <strong class="fs-4 text-success"><?= $doneCount ?>x</strong>
      </div>
      <div class="d-flex justify-content-between small text-muted">
        <span>Pesanan selesai<strong class="d-block text-dark"><?= $doneCount >= 2 ? 'Data cukup untuk estimasi' : 'Min. 2 pesanan selesai' ?></strong></span>
        <span class="text-end">Item tambahan<strong class="d-block text-dark"><?= count($customReminders) ?> tersimpan</strong></span>
      </div>
    </article>
  </div>
</section>

<section class="hf-dash-grid mb-4">
  <form id="reminderForm" class="hf-card">
    <div class="hf-card-header">
      <div>
        <h2>Pengaturan Pengingat</h2>
        <p>Pilih mode manual atau otomatis berdasarkan pola konsumsi Anda.</p>
      </div>
    </div>

    <div class="hf-seg" role="tablist" aria-label="Mode pengingat">
      <button type="button" class="<?= $modeVal === 'manual' ? 'on' : '' ?>" data-tab="manual" aria-selected="<?= $modeVal === 'manual' ? 'true' : 'false' ?>" role="tab">Manual</button>
      <button type="button" class="<?= $modeVal === 'auto' ? 'on' : '' ?>" data-tab="auto" aria-selected="<?= $modeVal === 'auto' ? 'true' : 'false' ?>" role="tab">Otomatis</button>
    </div>
    <input type="hidden" name="mode" id="mode" value="<?= e($modeVal) ?>">

    <div data-panel="manual"<?= $modeVal === 'manual' ? '' : ' hidden' ?>>
      <div class="hf-field">
        <label class="hf-label" for="galonCount">Jumlah galon</label>
        <input class="hf-input" type="number" id="galonCount" name="galon_count" value="<?= $galonCountVal ?>" min="1" max="20">
      </div>

      <div class="hf-field">
        <span class="hf-label">Frekuensi pengingat (hari)</span>
        <div class="hf-filter-chips mb-0" aria-label="Frekuensi pengingat">
          <?php foreach ([1 => 'Setiap 1 hari', 2 => 'Setiap 2 hari', 3 => 'Setiap 3 hari', 7 => 'Setiap 7 hari'] as $days => $lbl): ?>
          <button type="button" class="hf-chip <?= $freqVal === $days ? 'active' : '' ?>" data-frequency="<?= $days ?>" aria-pressed="<?= $freqVal === $days ? 'true' : 'false' ?>"><?= e($lbl) ?></button>
          <?php endforeach; ?>
        </div>
        <input type="hidden" id="frequency" name="frequency" value="<?= $freqVal ?>">
      </div>

      <div class="hf-reminder-add">
        <div class="hf-field mb-0">
          <label class="hf-label" for="reminderName">Nama</label>
          <input class="hf-input" type="text" id="reminderName" maxlength="100" placeholder="Contoh: Galon dapur">
        </div>
        <div class="hf-field mb-0">
          <label class="hf-label" for="reminderLiters">Liter</label>
          <input class="hf-input" type="number" id="reminderLiters" min="1" max="1000" placeholder="19">
        </div>
        <button type="button" class="hf-btn hf-btn-success" id="addReminder">Tambah</button>
      </div>
      <ul class="hf-product-list mt-3" id="reminderList" aria-label="Daftar pengingat tambahan">
        <?php foreach ($customReminders as $cr): ?>
        <li>
          <span><?= e($cr['nama_item']) ?></span>
          <span class="d-flex align-items-center gap-2">
            <strong><?= (int) $cr['liter'] ?> liter</strong>
            <button type="button" class="btn btn-sm btn-outline-danger" data-delete-reminder="<?= (int) $cr['id'] ?>">Hapus</button>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div data-panel="auto"<?= $modeVal === 'auto' ? '' : ' hidden' ?>>
      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="dailyUsage">Pemakaian harian (galon/hari)</label>
          <input class="hf-input" type="number" id="dailyUsage" name="daily_usage" value="<?= $dailyUsageVal ?>" min="1" max="20">
        </div>
        <div class="hf-field">
          <label class="hf-label" for="remainingStock">Sisa stok galon</label>
          <input class="hf-input" type="number" id="remainingStock" name="remaining_stock" value="<?= $remainingVal ?>" min="0" max="20">
        </div>
      </div>
      <p class="hf-field-help">Pengingat otomatis dibuat berdasarkan pemakaian dan stok yang tersisa.</p>
    </div>

    <div id="reminderFeedback" class="hf-alert is-success mt-3 mb-0" role="status" hidden></div>
    <button type="submit" class="hf-btn hf-btn-primary mt-3">Simpan Pengingat</button>
  </form>

  <aside class="hf-card">
    <div class="hf-card-header">
      <div>
        <h2>Saluran &amp; Waktu</h2>
        <p>Pilih media penerimaan notifikasi.</p>
      </div>
    </div>

    <div class="hf-channel-row">
      <div>
        <strong class="d-block small">WhatsApp</strong>
        <small class="text-muted"><?= e($user['no_hp'] ?: 'Belum diatur') ?></small>
      </div>
      <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="whatsappChannel" <?= $waChecked ? 'checked' : '' ?> aria-label="Aktifkan notifikasi WhatsApp">
      </div>
    </div>

    <div class="hf-channel-row">
      <div>
        <strong class="d-block small">Notifikasi aplikasi</strong>
        <small class="text-muted">Push notification</small>
      </div>
      <div class="form-check form-switch mb-0">
        <input class="form-check-input" type="checkbox" role="switch" id="appChannel" <?= $appChecked ? 'checked' : '' ?> aria-label="Aktifkan notifikasi aplikasi">
      </div>
    </div>

    <div class="hf-field mt-3 mb-0">
      <label class="hf-label" for="reminderTime">Waktu pengingat</label>
      <select class="form-select" id="reminderTime" name="reminder_time">
        <?php foreach (['1 Hari', '2 Hari', '3 Hari'] as $opt): ?>
        <option value="<?= e($opt) ?>" <?= $timeVal === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </aside>
</section>

<section class="hf-card">
  <div class="hf-card-header">
    <div>
      <h2>Riwayat Pengingat</h2>
    </div>
  </div>
  <div class="table-responsive">
    <table class="hf-table">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Jenis</th>
          <th>Saluran</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($pengingatHistory === []): ?>
        <tr>
          <td colspan="4" class="hf-empty">Belum ada riwayat pengingat.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($pengingatHistory as $item): ?>
        <tr>
          <td><?= e($item['tanggal']) ?></td>
          <td><?= e($item['jenis']) ?></td>
          <td><?= e($item['saluran']) ?></td>
          <td><span class="hf-badge <?= $item['status'] === 'Gagal' ? 'is-danger' : 'is-success' ?>"><?= e($item['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
