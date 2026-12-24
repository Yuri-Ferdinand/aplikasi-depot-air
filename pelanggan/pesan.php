<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

$depotParam = (string) ($_GET['depot'] ?? '');
$selectedDepot = null;

if ($depotParam === 'langganan') {
    try {
        $saved = pelanggan_saved_depot($conn, $userId);
        if ($saved !== null) {
            $isReg = $saved['depot_id'] !== null && ($saved['status_verifikasi'] ?? '') === 'disetujui';
            $selectedDepot = [
                'source' => $isReg ? 'database' : 'langganan',
                'depot_id' => $isReg ? (int) $saved['depot_id'] : null,
                'nama' => (string) $saved['nama_depot'],
                'nomor_whatsapp' => (string) $saved['nomor_whatsapp'],
                'terdaftar' => $isReg,
            ];
        }
    } catch (mysqli_sql_exception $e) {
        error_log('[pelanggan/pesan] ' . $e->getMessage());
    }
} elseif ($depotParam === 'selected' && !empty($_SESSION['selected_depot']) && is_array($_SESSION['selected_depot'])) {
    $selectedDepot = $_SESSION['selected_depot'];
} elseif ($depotParam !== '' && ctype_digit($depotParam)) {
    $dId = (int) $depotParam;
    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, nama_depot, no_telepon FROM depots WHERE id = ? AND status_verifikasi = "disetujui" LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $dId);
    mysqli_stmt_execute($stmt);
    $dRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($dRow) {
        $selectedDepot = [
            'source' => 'database',
            'depot_id' => (int) $dRow['id'],
            'nama' => (string) $dRow['nama_depot'],
            'nomor_whatsapp' => normalize_whatsapp((string) $dRow['no_telepon']),
            'terdaftar' => true,
        ];
    }
} elseif (!empty($_SESSION['selected_depot']) && is_array($_SESSION['selected_depot'])) {
    $selectedDepot = $_SESSION['selected_depot'];
}

if ($selectedDepot === null || empty($selectedDepot['nama']) || empty($selectedDepot['nomor_whatsapp'])) {
    header('Location: ' . APP_BASE_URL . '/pelanggan/pemesanan.php');
    exit;
}

$_SESSION['selected_depot'] = $selectedDepot;
$depotId = !empty($selectedDepot['depot_id']) ? (int) $selectedDepot['depot_id'] : null;

$katalog = [
    'Galon Air' => [],
    'Gas LPG' => [],
];
if ($depotId !== null) {
    $pStmt = mysqli_prepare(
        $conn,
        'SELECT id, jenis, nama_produk, harga FROM products WHERE depot_id = ? AND is_available = 1 ORDER BY jenis ASC, nama_produk ASC'
    );
    mysqli_stmt_bind_param($pStmt, 'i', $depotId);
    mysqli_stmt_execute($pStmt);
    $pRes = mysqli_stmt_get_result($pStmt);
    while ($p = mysqli_fetch_assoc($pRes)) {
        $group = $p['jenis'] === 'gas' ? 'Gas LPG' : 'Galon Air';
        $katalog[$group][$p['nama_produk']] = (int) $p['harga'];
    }
    mysqli_stmt_close($pStmt);
}

if ($katalog['Galon Air'] === []) {
    $katalog['Galon Air'] = ['Aqua (19L)' => 18000, 'Le Minerale (19L)' => 18000, 'Isi Ulang Air 19L' => 6000];
}
if ($katalog['Gas LPG'] === []) {
    $katalog['Gas LPG'] = ['Gas Melon 3 kg (Subsidi)' => 22000, 'Bright Gas 12 kg' => 200000];
}

$metode = [
    'COD' => 'Tunai Saat Antar (COD)',
    'Transfer' => 'Transfer Bank',
    'QRIS' => 'QRIS',
];

$layanan = [
    'galon'    => ['bi-droplet-fill', 'Galon Air Mineral',      'Hanya isi ulang galon air'],
    'gas'      => ['bi-fire',         'Gas LPG',                'Hanya isi ulang gas LPG'],
    'keduanya' => ['bi-layers-fill',  'Keduanya (Galon & Gas)', 'Pesan galon air sekaligus gas LPG'],
];

$csrfToken = csrf_token();
$csrfJson = json_encode($csrfToken);
$depotJson = json_encode($selectedDepot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$pageTitle = 'Formulir Pemesanan';
$activeMenu = 'pemesanan';
$layout = 'pelanggan';
$inlineScript = <<<JS
(() => {
  const csrfToken = {$csrfJson};
  const selectedDepot = {$depotJson};
  const catalog = JSON.parse(document.getElementById('katalog').textContent);
  const form = document.getElementById('orderWizard');
  const summaryEl = document.getElementById('ringkasan');
  const feedbackEl = document.getElementById('orderFeedback');
  const waBox = document.getElementById('waReadyBox');
  const waLink = document.getElementById('waOpenLink');
  const waPreview = document.getElementById('waMessagePreview');
  const submitBtn = document.getElementById('submitOrderBtn');

  const val = name => form.elements[name].value;
  const fmtRp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  const hasWater = () => ['galon', 'keduanya'].includes(val('layanan'));
  const hasGas = () => ['gas', 'keduanya'].includes(val('layanan'));
  const getQty = name => Math.min(20, Math.max(1, parseInt(val(name), 10) || 1));

  function setErr(name, msg) {
    const field = form.elements[name];
    field.setAttribute('aria-invalid', msg ? 'true' : 'false');
    field.classList.toggle('is-invalid', Boolean(msg));
    document.getElementById('err-' + name).textContent = msg;
    return Boolean(msg);
  }

  function validateDelivery() {
    const e1 = setErr('nama', val('nama').trim() ? '' : 'Nama penerima wajib diisi.');
    const phone = val('wa').replace(/[\s-]/g, '');
    const e2 = setErr('wa', /^(\+62|62|0)8\d{8,12}$/.test(phone) ? '' : 'Nomor WhatsApp tidak valid. Contoh: 081234567890.');
    const e3 = setErr('alamat', val('alamat').trim() ? '' : 'Alamat lengkap wajib diisi.');
    if (e1 || e2 || e3) {
      form.querySelector('[aria-invalid="true"]')?.focus();
      return false;
    }
    return true;
  }

  function createRow(label, value) {
    const row = document.createElement('div');
    row.className = 'hf-summary-row';
    const left = document.createElement('span');
    left.textContent = label;
    const right = document.createElement('span');
    right.textContent = value;
    row.append(left, right);
    return row;
  }

  function renderLiveSummary() {
    form.querySelector('[data-sec="galon"]').hidden = !hasWater();
    form.querySelector('[data-sec="gas"]').hidden = !hasGas();

    const wPrice = catalog['Galon Air'][val('merk')] ?? 0;
    const gPrice = catalog['Gas LPG'][val('tipe')] ?? 0;
    document.getElementById('pill-galon').textContent = fmtRp(wPrice) + ' / galon';
    document.getElementById('pill-gas').textContent = fmtRp(gPrice) + ' / tabung';

    summaryEl.textContent = '';

    const depotSec = document.createElement('div');
    depotSec.className = 'hf-summary-section';
    depotSec.appendChild(createRow('Depot', selectedDepot.nama || '-'));
    depotSec.appendChild(createRow('Penerima', val('nama').trim() || 'Belum diisi'));
    summaryEl.appendChild(depotSec);

    const itemsSec = document.createElement('div');
    itemsSec.className = 'hf-summary-section';
    let total = 0;

    if (hasWater()) {
      const q = getQty('jml_galon');
      const sub = wPrice * q;
      total += sub;
      itemsSec.appendChild(createRow(q + ' × ' + val('merk'), fmtRp(sub)));
    }
    if (hasGas()) {
      const q = getQty('jml_gas');
      const sub = gPrice * q;
      total += sub;
      itemsSec.appendChild(createRow(q + ' × ' + val('tipe'), fmtRp(sub)));
    }
    itemsSec.appendChild(createRow('Pembayaran', form.elements.bayar.selectedOptions[0]?.textContent || '-'));
    summaryEl.appendChild(itemsSec);

    const totalRow = document.createElement('div');
    totalRow.className = 'hf-summary-total';
    const tl = document.createElement('span');
    tl.textContent = 'Total Harga';
    const tv = document.createElement('strong');
    tv.textContent = fmtRp(total);
    totalRow.append(tl, tv);
    summaryEl.appendChild(totalRow);
  }

  form.querySelectorAll('[data-qty]').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = form.elements[btn.dataset.qty];
      inp.value = Math.min(20, Math.max(1, (parseInt(inp.value, 10) || 1) + Number(btn.dataset.delta)));
      renderLiveSummary();
    });
  });

  form.addEventListener('input', renderLiveSummary);
  form.addEventListener('change', e => {
    if (e.target.id === 'jml_galon' || e.target.id === 'jml_gas') {
      e.target.value = getQty(e.target.id);
    }
    renderLiveSummary();
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    feedbackEl.hidden = true;

    if (!validateDelivery()) {
      feedbackEl.textContent = 'Mohon lengkapi data pengiriman yang masih belum valid.';
      feedbackEl.className = 'hf-alert is-danger mt-3 mb-0';
      feedbackEl.hidden = false;
      return;
    }

    const items = [];
    if (hasWater()) items.push({ produk: val('merk'), jumlah: getQty('jml_galon') });
    if (hasGas()) items.push({ produk: val('tipe'), jumlah: getQty('jml_gas') });

    submitBtn.disabled = true;

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({
          action: 'pesanan_siapkan',
          depot_id: selectedDepot.depot_id,
          nama_depot: selectedDepot.nama,
          nomor_whatsapp_depot: selectedDepot.nomor_whatsapp,
          nama_penerima: val('nama').trim(),
          nomor_whatsapp_pelanggan: val('wa').trim(),
          alamat_pengiriman: val('alamat').trim(),
          catatan: val('catatan').trim(),
          metode_pembayaran: val('bayar'),
          items,
        }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        feedbackEl.textContent = data.message || 'Gagal menyiapkan pesanan.';
        feedbackEl.className = 'hf-alert is-warning mt-3 mb-0';
        feedbackEl.hidden = false;
        submitBtn.disabled = false;
        return;
      }

      waLink.href = data.wa_url;
      waPreview.textContent = data.pesan_whatsapp;
      waBox.hidden = false;
      feedbackEl.textContent = 'Pesanan ' + data.kode_pesanan + ' disiapkan (Total ' + fmtRp(data.total) + '). Menunggu Anda mengirim melalui WhatsApp.';
      feedbackEl.className = 'hf-alert is-success mt-3 mb-0';
      feedbackEl.hidden = false;
      window.open(data.wa_url, '_blank', 'noopener');
    } catch {
      feedbackEl.textContent = 'Terjadi kesalahan koneksi ke server.';
      feedbackEl.className = 'hf-alert is-warning mt-3 mb-0';
      feedbackEl.hidden = false;
      submitBtn.disabled = false;
    }
  });

  renderLiveSummary();
})();
JS;

include __DIR__ . '/../layouts/header.php';
?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Langkah 2 dari 2</span>
    <h1>Formulir Pemesanan</h1>
    <p>Lengkapi detail pengiriman dan produk. Total akhir dihitung ulang secara aman di server.</p>
  </div>
  <a class="hf-btn hf-btn-white" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">
    <i class="bi bi-arrow-left" aria-hidden="true"></i> Ganti Depot
  </a>
</section>

<section id="selectedDepot" class="hf-selected-depot-bar">
  <div>
    <span class="hf-eyebrow">Depot Tujuan</span>
    <b><?= e($selectedDepot['nama']) ?></b>
    <small>
      <?= e($selectedDepot['nomor_whatsapp']) ?>
      <?= !empty($selectedDepot['terdaftar']) ? ' · Terdaftar di Hydro Flow' : ' · Belum terverifikasi / Manual' ?>
    </small>
  </div>
  <a class="hf-btn hf-btn-outline-primary hf-btn-sm" href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Ubah Depot</a>
</section>

<form id="orderWizard" class="hf-order-layout" novalidate>
  <div class="d-grid gap-3">
    <section class="hf-card">
      <div class="hf-card-header">
        <div>
          <span class="hf-eyebrow">Bagian 1</span>
          <h2>Data Alamat Pengiriman</h2>
          <p>Informasi penerima yang digunakan kurir saat mengantar pesanan.</p>
        </div>
      </div>

      <div class="hf-form-grid-2">
        <div class="hf-field">
          <label class="hf-label" for="nama">Nama Penerima <span class="hf-req">*</span></label>
          <input class="hf-input" type="text" id="nama" name="nama" maxlength="60" autocomplete="name" value="<?= e($user['nama']) ?>">
          <span class="hf-field-error" id="err-nama"></span>
        </div>

        <div class="hf-field">
          <label class="hf-label" for="wa">Nomor WhatsApp / HP <span class="hf-req">*</span></label>
          <input class="hf-input" type="tel" id="wa" name="wa" inputmode="tel" autocomplete="tel" placeholder="081234567890" value="<?= e($user['no_hp']) ?>">
          <span class="hf-field-error" id="err-wa"></span>
        </div>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="alamat">Alamat Lengkap <span class="hf-req">*</span></label>
        <textarea class="hf-input" id="alamat" name="alamat" rows="3" maxlength="200"><?= e($user['alamat'] ?? '') ?></textarea>
        <span class="hf-field-error" id="err-alamat"></span>
      </div>

      <div class="hf-field">
        <label class="hf-label" for="catatan">Catatan Patokan Lokasi <span class="text-muted fw-normal">(opsional)</span></label>
        <input class="hf-input" type="text" id="catatan" name="catatan" maxlength="120" placeholder="Contoh: rumah cat biru samping pagar putih">
      </div>
    </section>

    <section class="hf-card">
      <div class="hf-card-header">
        <div>
          <span class="hf-eyebrow">Bagian 2</span>
          <h2>Pilih Layanan &amp; Jumlah</h2>
          <p>Pilih jenis layanan, merk/tipe, dan jumlah unit yang dipesan.</p>
        </div>
      </div>

      <div class="hf-service-grid mb-3" role="radiogroup" aria-label="Jenis layanan">
        <?php foreach ($layanan as $k => [$ikon, $judul, $ket]): ?>
        <label class="hf-service-opt">
          <input type="radio" name="layanan" value="<?= e($k) ?>" <?= $k === 'galon' ? 'checked' : '' ?>>
          <span class="hf-service-card">
            <span class="hf-service-icon" aria-hidden="true"><i class="bi <?= e($ikon) ?>"></i></span>
            <b><?= e($judul) ?></b>
            <small><?= e($ket) ?></small>
          </span>
        </label>
        <?php endforeach; ?>
      </div>

      <div class="hf-item-panel" data-sec="galon">
        <div class="hf-item-panel-head">
          <strong class="text-primary"><i class="bi bi-droplet-fill me-1" aria-hidden="true"></i>Pilihan Galon Air</strong>
          <span class="hf-badge is-primary" id="pill-galon"></span>
        </div>
        <div class="hf-item-panel-row">
          <div class="hf-field mb-0">
            <label class="hf-label" for="merk">Merk Galon</label>
            <select class="form-select" id="merk" name="merk">
              <?php foreach ($katalog['Galon Air'] as $v => $h): ?>
                <option><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="hf-field mb-0">
            <label class="hf-label" for="jml_galon">Jumlah Galon</label>
            <div class="hf-qty">
              <button type="button" data-qty="jml_galon" data-delta="-1" aria-label="Kurangi galon">&minus;</button>
              <input type="number" id="jml_galon" name="jml_galon" min="1" max="20" value="1">
              <button type="button" data-qty="jml_galon" data-delta="1" aria-label="Tambah galon">+</button>
            </div>
          </div>
        </div>
      </div>

      <div class="hf-item-panel" data-sec="gas" hidden>
        <div class="hf-item-panel-head">
          <strong class="text-success"><i class="bi bi-fire me-1" aria-hidden="true"></i>Pilihan Gas LPG</strong>
          <span class="hf-badge is-success" id="pill-gas"></span>
        </div>
        <div class="hf-item-panel-row">
          <div class="hf-field mb-0">
            <label class="hf-label" for="tipe">Tipe Tabung Gas</label>
            <select class="form-select" id="tipe" name="tipe">
              <?php foreach ($katalog['Gas LPG'] as $v => $h): ?>
                <option><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="hf-field mb-0">
            <label class="hf-label" for="jml_gas">Jumlah Tabung</label>
            <div class="hf-qty">
              <button type="button" data-qty="jml_gas" data-delta="-1" aria-label="Kurangi tabung gas">&minus;</button>
              <input type="number" id="jml_gas" name="jml_gas" min="1" max="20" value="1">
              <button type="button" data-qty="jml_gas" data-delta="1" aria-label="Tambah tabung gas">+</button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="hf-card">
      <div class="hf-card-header">
        <div>
          <span class="hf-eyebrow">Bagian 3</span>
          <h2>Metode Pembayaran</h2>
          <p>Pilih metode pembayaran yang paling nyaman untuk Anda.</p>
        </div>
      </div>

      <div class="hf-field mb-0">
        <label class="hf-label" for="bayar">Metode Pembayaran</label>
        <select class="form-select" id="bayar" name="bayar">
          <?php foreach ($metode as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </section>
  </div>

  <aside class="hf-card hf-order-summary-sticky" aria-label="Ringkasan pesanan">
    <div class="hf-card-header">
      <div>
        <span class="hf-eyebrow">Konfirmasi</span>
        <h2>Ringkasan Pesanan</h2>
      </div>
    </div>

    <div id="ringkasan"></div>

    <button type="submit" class="hf-btn hf-btn-primary hf-btn-block mt-3" id="submitOrderBtn">
      <i class="bi bi-whatsapp" aria-hidden="true"></i> Konfirmasi &amp; Siapkan WhatsApp
    </button>
    <p class="hf-field-help text-center mt-2 mb-0">
      Setelah disiapkan, tekan tombol Kirim pada WhatsApp.
    </p>

    <div id="orderFeedback" class="hf-alert is-info mt-3 mb-0" role="status" hidden></div>

    <div id="waReadyBox" class="mt-3 pt-3 border-top" hidden>
      <strong class="d-block small mb-2">Pesan siap dikirim via WhatsApp:</strong>
      <pre id="waMessagePreview" class="p-2 rounded bg-light small text-wrap mb-2"></pre>
      <div class="d-grid gap-2">
        <a id="waOpenLink" class="hf-btn hf-btn-success hf-btn-sm" href="#" target="_blank" rel="noopener">
          <i class="bi bi-whatsapp" aria-hidden="true"></i> Buka WhatsApp &amp; Kirim
        </a>
        <a class="hf-btn hf-btn-outline hf-btn-sm" href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat Riwayat Pesanan</a>
      </div>
    </div>
  </aside>
</form>

<script type="application/json" id="katalog"><?= json_encode($katalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
