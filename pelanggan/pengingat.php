<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

// Ambil pengaturan pengingat utama galon & custom milik pelanggan ini
$mainReminder = null;
$customReminders = [];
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

// Hitung jumlah pesanan selesai untuk estimasi otomatis
$doneStmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM pesanan WHERE pelanggan_id = ? AND status = "selesai"');
mysqli_stmt_bind_param($doneStmt, 'i', $userId);
mysqli_stmt_execute($doneStmt);
$doneCount = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($doneStmt))['cnt'] ?? 0);
mysqli_stmt_close($doneStmt);

// Ambil riwayat pengingat pelanggan
$pengingatHistory = [];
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
$footerScripts = [APP_BASE_URL . '/assets/js/auth.js'];

$inlineScript = <<<JS
(() => {
  const csrfToken = {$csrfJson};
  const form = document.getElementById('reminderForm');
  if (!form) return;

  const tabs = [...form.querySelectorAll('[data-tab]')];
  const panels = [...form.querySelectorAll('[data-panel]')];
  const modeInput = document.getElementById('mode');
  const freqButtons = [...form.querySelectorAll('[data-frequency]')];
  const freqInput = document.getElementById('frequency');
  const addBtn = document.getElementById('addReminder');
  const nameInput = document.getElementById('reminderName');
  const litersInput = document.getElementById('reminderLiters');
  const listEl = document.getElementById('reminderList');
  const feedback = document.getElementById('reminderFeedback');

  function showMsg(msg, type = 'success') {
    feedback.textContent = msg;
    feedback.className = 'reminder-feedback ' + type;
    feedback.hidden = false;
  }

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => {
        const on = t === tab;
        t.classList.toggle('on', on);
        t.setAttribute('aria-selected', String(on));
      });
      panels.forEach(p => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
      modeInput.value = tab.dataset.tab;
    });
  });

  freqButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      freqButtons.forEach(b => {
        const sel = b === btn;
        b.classList.toggle('on', sel);
        b.setAttribute('aria-pressed', String(sel));
      });
      freqInput.value = btn.dataset.frequency;
    });
  });

  addBtn.addEventListener('click', async () => {
    const nama_item = nameInput.value.trim();
    const liter = Number(litersInput.value);
    if (!nama_item || !Number.isFinite(liter) || liter < 1) {
      showMsg('Isi nama pengingat dan jumlah liter lebih dari 0.', 'warning');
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
        showMsg(data.message || 'Gagal menambah pengingat.', 'warning');
        return;
      }
      window.location.reload();
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'warning');
    }
  });

  listEl.addEventListener('click', async e => {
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
        showMsg(data.message || 'Gagal menghapus pengingat.', 'warning');
      }
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'warning');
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
        showMsg(data.message || 'Gagal menyimpan pengaturan pengingat.', 'warning');
        return;
      }
      showMsg(data.message || 'Pengaturan pengingat berhasil disimpan.', 'success');
      setTimeout(() => window.location.reload(), 600);
    } catch {
      showMsg('Terjadi kesalahan koneksi ke server.', 'warning');
    }
  });
})();
JS;

include __DIR__ . '/../layouts/header.php';
?>

<section class="banner reminder-banner">
  <h1>Pengingat</h1>
</section>

<section class="reminder-overview" aria-label="Ringkasan stok">
  <article class="stock-card water">
    <div class="stock-card-head">
      <span class="stock-icon" aria-hidden="true">💧</span>
      <div>
        <h2>Air Galon</h2>
        <span class="badge info"><?= $modeVal === 'auto' ? 'Otomatis' : 'Manual' ?></span>
      </div>
      <b><?= $mainReminder !== null ? (int) $mainReminder['jumlah'] . ' gln' : '-' ?></b>
    </div>
    <div class="stock-meta">
      <span>Frekuensi<small><?= $mainReminder !== null ? 'Setiap ' . (int) $mainReminder['frekuensi_hari'] . ' hari' : 'Belum diatur' ?></small></span>
      <span>Waktu pengingat<small><?= e($timeVal) ?> sebelum habis</small></span>
    </div>
  </article>

  <article class="stock-card gas">
    <div class="stock-card-head">
      <span class="stock-icon" aria-hidden="true">♨</span>
      <div>
        <h2>Estimasi Otomatis</h2>
        <span class="badge <?= $doneCount >= 2 ? 'ok' : 'info' ?>"><?= $doneCount >= 2 ? 'Aktif' : 'Menunggu data' ?></span>
      </div>
      <b><?= $doneCount ?>x</b>
    </div>
    <div class="stock-meta">
      <span>Pesanan selesai<small><?= $doneCount >= 2 ? 'Data cukup untuk estimasi otomatis' : 'Min. 2 pesanan selesai' ?></small></span>
      <span>Item tambahan<small><?= count($customReminders) ?> tersimpan</small></span>
    </div>
  </article>
</section>

<section class="reminder-settings">
  <form id="reminderForm" class="card reminder-form">
    <h2>Pengaturan Pengingat</h2>
    <div class="seg" role="tablist" aria-label="Mode pengingat">
      <button type="button" class="<?= $modeVal === 'manual' ? 'on' : '' ?>" data-tab="manual" aria-selected="<?= $modeVal === 'manual' ? 'true' : 'false' ?>" role="tab">Manual</button>
      <button type="button" class="<?= $modeVal === 'auto' ? 'on' : '' ?>" data-tab="auto" aria-selected="<?= $modeVal === 'auto' ? 'true' : 'false' ?>" role="tab">Otomatis</button>
    </div>
    <input type="hidden" name="mode" id="mode" value="<?= e($modeVal) ?>">

    <div data-panel="manual"<?= $modeVal === 'manual' ? '' : ' hidden' ?>>
      <label for="galonCount">Jumlah galon</label>
      <input type="number" id="galonCount" name="galon_count" value="<?= $galonCountVal ?>" min="1" max="20">

      <span class="form-label">Frekuensi pengingat (hari)</span>
      <div class="frequency-list" aria-label="Frekuensi pengingat">
        <?php foreach ([1 => 'Setiap 1 hari', 2 => 'Setiap 2 hari', 3 => 'Setiap 3 hari', 7 => 'Setiap 7 hari'] as $days => $lbl): ?>
        <button type="button" class="<?= $freqVal === $days ? 'on' : '' ?>" data-frequency="<?= $days ?>" aria-pressed="<?= $freqVal === $days ? 'true' : 'false' ?>"><?= e($lbl) ?></button>
        <?php endforeach; ?>
      </div>
      <input type="hidden" id="frequency" name="frequency" value="<?= $freqVal ?>">

      <div class="reminder-add">
        <label for="reminderName">Nama</label>
        <input type="text" id="reminderName" maxlength="100" placeholder="Contoh: Galon dapur">
        <label for="reminderLiters">Liter</label>
        <input type="number" id="reminderLiters" min="1" max="1000" placeholder="19">
        <button type="button" class="btn green" id="addReminder">Tambah</button>
      </div>
      <ul class="reminder-list" id="reminderList" aria-label="Daftar pengingat tambahan">
        <?php foreach ($customReminders as $cr): ?>
        <li>
          <b><?= e($cr['nama_item']) ?></b>
          <span>
            <?= (int) $cr['liter'] ?> liter
            <button type="button" class="btn-sm" data-delete-reminder="<?= (int) $cr['id'] ?>" style="margin-left:0.5rem;">Hapus</button>
          </span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div data-panel="auto"<?= $modeVal === 'auto' ? '' : ' hidden' ?>>
      <label for="dailyUsage">Pemakaian harian (galon/hari)</label>
      <input type="number" id="dailyUsage" name="daily_usage" value="<?= $dailyUsageVal ?>" min="1" max="20">
      <label for="remainingStock">Sisa stok galon</label>
      <input type="number" id="remainingStock" name="remaining_stock" value="<?= $remainingVal ?>" min="0" max="20">
      <p class="note">Pengingat otomatis dibuat berdasarkan pemakaian dan stok yang tersisa.</p>
    </div>

    <p id="reminderFeedback" class="reminder-feedback" role="status" hidden></p>
    <button type="submit" class="btn reminder-save">Simpan Pengingat</button>
  </form>

  <aside class="card reminder-channels">
    <h2>Saluran &amp; Waktu</h2>
    <label class="channel-row" for="whatsappChannel">
      <span><b>WhatsApp</b><small><?= e($user['no_hp'] ?: 'Belum diatur') ?></small></span>
      <input type="checkbox" id="whatsappChannel" <?= $waChecked ? 'checked' : '' ?>>
      <i aria-hidden="true"></i>
    </label>
    <label class="channel-row" for="appChannel">
      <span><b>Notifikasi aplikasi</b><small>Push notification</small></span>
      <input type="checkbox" id="appChannel" <?= $appChecked ? 'checked' : '' ?>>
      <i aria-hidden="true"></i>
    </label>
    <label for="reminderTime">Waktu pengingat</label>
    <select id="reminderTime" name="reminder_time">
      <?php foreach (['1 Hari', '2 Hari', '3 Hari'] as $opt): ?>
      <option value="<?= e($opt) ?>" <?= $timeVal === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
      <?php endforeach; ?>
    </select>
  </aside>
</section>

<section class="card reminder-history">
  <h2>Riwayat Pengingat</h2>
  <div class="table-wrap">
    <table>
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
          <td colspan="4" style="text-align:center;color:#6b7785;padding:1.25rem;">Belum ada riwayat pengingat.</td>
        </tr>
        <?php else: ?>
        <?php foreach ($pengingatHistory as $item): ?>
        <tr>
          <td><?= e($item['tanggal']) ?></td>
          <td><?= e($item['jenis']) ?></td>
          <td><?= e($item['saluran']) ?></td>
          <td><span class="badge <?= $item['status'] === 'Gagal' ? 'bad' : 'ok' ?>"><?= e($item['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="reminder-cta">
  <div>
    <h2>Galon hampir habis?</h2>
    <p>Pesan sebelum stok habis untuk tetap mendapatkan air bersih.</p>
  </div>
  <div>
    <a class="btn-out" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Cari Depot</a>
    <a class="btn" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Pesan Sekarang</a>
  </div>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
