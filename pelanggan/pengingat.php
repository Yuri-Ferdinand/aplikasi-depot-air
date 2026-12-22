<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Pengingat stok
// ================================
//
// 1. Buat tabel pengingat berisi pelanggan, jenis, jumlah, frekuensi, mode, saluran, dan waktu.
//
// 2. GET mengambil pengingat, riwayat, dan ringkasan stok milik pelanggan login.
//
// 3. POST/PUT menyimpan pengaturan manual atau otomatis setelah validasi.
//
// 4. Ganti $pengingatHistory dan seluruh penyimpanan JavaScript dengan API database.
//
// Pengujian:
//
// 5. Uji nilai nol, frekuensi tidak valid, pengingat duplikat, dan data pelanggan berbeda.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Pengingat';
$activeMenu = 'pengingat';
$layout = 'pelanggan';

$pengingatHistory = [
    [
        'tanggal' => '11 Des 2026, 08:00',
        'jenis' => 'Air Galon',
        'saluran' => 'WhatsApp',
        'status' => 'Terkirim',
    ],
    [
        'tanggal' => '09 Des 2026, 08:00',
        'jenis' => 'Gas LPG',
        'saluran' => 'Aplikasi',
        'status' => 'Terkirim',
    ],
    [
        'tanggal' => '28 Nov 2026, 08:00',
        'jenis' => 'Gas LPG',
        'saluran' => 'WhatsApp',
        'status' => 'Gagal',
    ],
];

$inlineScript = <<<'JS'
const reminderForm = document.getElementById('reminderForm');

if (reminderForm) {
  const frequencyButtons = [...reminderForm.querySelectorAll('[data-frequency]')];
  const frequencyInput = document.getElementById('frequency');
  const addReminderButton = document.getElementById('addReminder');
  const reminderName = document.getElementById('reminderName');
  const reminderLiters = document.getElementById('reminderLiters');
  const reminderList = document.getElementById('reminderList');
  const reminderFeedback = document.getElementById('reminderFeedback');

  frequencyButtons.forEach(button => {
    button.addEventListener('click', () => {
      frequencyButtons.forEach(otherButton => {
        const selected = otherButton === button;
        otherButton.classList.toggle('on', selected);
        otherButton.setAttribute('aria-pressed', selected);
      });
      frequencyInput.value = button.dataset.frequency;
    });
  });

  addReminderButton.addEventListener('click', () => {
    const name = reminderName.value.trim();
    const liters = reminderLiters.value.trim();

    if (!name || !liters) {
      reminderFeedback.textContent = 'Isi nama dan liter terlebih dahulu.';
      reminderFeedback.className = 'reminder-feedback warning';
      reminderFeedback.hidden = false;
      return;
    }

    const item = document.createElement('li');
    const itemName = document.createElement('b');
    const itemLiters = document.createElement('span');
    itemName.textContent = name;
    itemLiters.textContent = `${liters} liter`;
    item.append(itemName, itemLiters);
    reminderList.appendChild(item);
    reminderName.value = '';
    reminderLiters.value = '';
    reminderFeedback.textContent = 'Pengingat berhasil ditambahkan.';
    reminderFeedback.className = 'reminder-feedback success';
    reminderFeedback.hidden = false;
  });

  reminderForm.addEventListener('submit', event => {
    event.preventDefault();
    reminderFeedback.textContent = 'Pengaturan pengingat berhasil disimpan.';
    reminderFeedback.className = 'reminder-feedback success';
    reminderFeedback.hidden = false;
  });
}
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
        <span class="badge info">Manual</span>
      </div>
      <b>35%</b>
    </div>
    <div class="stock-track"><i style="width:35%"></i></div>
    <div class="stock-meta">
      <span>Estimasi habis<small>Menunggu konfirmasi</small></span>
      <span>Sabtu, 12 Des 2026<small>1 Hari 6 Jam 20 Menit</small></span>
    </div>
  </article>

  <article class="stock-card gas">
    <div class="stock-card-head">
      <span class="stock-icon" aria-hidden="true">♨</span>
      <div>
        <h2>Gas LPG</h2>
        <span class="badge ok">Otomatis</span>
      </div>
      <b>15%</b>
    </div>
    <div class="stock-track"><i style="width:15%"></i></div>
    <div class="stock-meta">
      <span>Estimasi habis<small>Nyaris</small></span>
      <span>Belum cukup data<small>Min. 2 pesanan selesai</small></span>
    </div>
  </article>
</section>

<section class="reminder-settings">
  <form id="reminderForm" class="card reminder-form">
    <h2>Pengaturan Pengingat</h2>
    <div class="seg" role="tablist" aria-label="Mode pengingat">
      <button type="button" class="on" data-tab="manual" aria-selected="true" role="tab">Manual</button>
      <button type="button" data-tab="auto" aria-selected="false" role="tab">Otomatis</button>
    </div>
    <input type="hidden" name="mode" id="mode" value="manual">

    <div data-panel="manual">
      <label for="galonCount">Jumlah galon</label>
      <input type="number" id="galonCount" name="galon_count" value="2" min="1" max="20">

      <span class="form-label">Perhitungan galon (liter per hari)</span>
      <div class="frequency-list" aria-label="Frekuensi pengingat">
        <button type="button" data-frequency="1" aria-pressed="false">Adi 1 ×</button>
        <button type="button" data-frequency="2" aria-pressed="false">Budi 2 ×</button>
        <button type="button" class="on" data-frequency="3" aria-pressed="true">Paman 1 ×</button>
      </div>
      <input type="hidden" id="frequency" name="frequency" value="3">

      <div class="reminder-add">
        <label for="reminderName">Nama</label>
        <input type="text" id="reminderName" placeholder="Contoh: Galon dapur">
        <label for="reminderLiters">Liter</label>
        <input type="number" id="reminderLiters" min="1" placeholder="19">
        <button type="button" class="btn green" id="addReminder">Tambah</button>
      </div>
      <ul class="reminder-list" id="reminderList" aria-label="Daftar pengingat tambahan"></ul>
    </div>

    <div data-panel="auto" hidden>
      <label for="dailyUsage">Pemakaian harian</label>
      <input type="number" id="dailyUsage" name="daily_usage" value="1" min="1" max="20">
      <label for="remainingStock">Sisa stok galon</label>
      <input type="number" id="remainingStock" name="remaining_stock" value="2" min="0" max="20">
      <p class="note">Pengingat otomatis dibuat berdasarkan pemakaian dan stok yang tersisa.</p>
    </div>

    <p id="reminderFeedback" class="reminder-feedback" role="status" hidden></p>
    <button type="submit" class="btn reminder-save">Simpan Pengingat</button>
  </form>

  <aside class="card reminder-channels">
    <h2>Saluran &amp; Waktu</h2>
    <label class="channel-row" for="whatsappChannel">
      <span><b>WhatsApp</b><small>0812 - 3456 - 7890</small></span>
      <input type="checkbox" id="whatsappChannel" checked>
      <i aria-hidden="true"></i>
    </label>
    <label class="channel-row" for="appChannel">
      <span><b>Notifikasi aplikasi</b><small>Push notification</small></span>
      <input type="checkbox" id="appChannel" checked>
      <i aria-hidden="true"></i>
    </label>
    <label for="reminderTime">Waktu pengingat</label>
    <select id="reminderTime" name="reminder_time">
      <option>1 Hari</option>
      <option>2 Hari</option>
      <option>3 Hari</option>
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
        <?php foreach ($pengingatHistory as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($item['jenis'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($item['saluran'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><span class="badge <?= $item['status'] === 'Gagal' ? 'bad' : 'ok' ?>"><?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
        </tr>
        <?php endforeach; ?>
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
    <a class="btn-out" href="/aplikasi-depot-air/pelanggan/pemesanan.php">Cari Depot</a>
    <a class="btn" href="/aplikasi-depot-air/pelanggan/pemesanan.php">Pesan Sekarang</a>
  </div>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
