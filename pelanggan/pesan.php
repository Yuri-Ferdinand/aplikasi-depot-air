<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];

$depotParam = (string) ($_GET['depot'] ?? '');
$selectedDepot = null;

if ($depotParam === 'langganan') {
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

// Ambil katalog produk dari database HANYA jika depot terdaftar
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

// Fallback katalog manual jika depot belum terdaftar atau belum mengisi produk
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
    'galon' => ['💧', 'Galon Air Mineral', 'Hanya isi ulang galon air'],
    'gas' => ['🔥', 'Gas LPG', 'Hanya isi ulang gas LPG'],
    'keduanya' => ['💧🔥', 'Keduanya (Galon & Gas)', 'Pesan galon air sekaligus gas LPG dalam satu pesanan'],
];

$csrfToken = csrf_token();
$csrfJson = json_encode($csrfToken);
$depotJson = json_encode($selectedDepot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$pageTitle = 'Buat Pesanan Isi Ulang';
$layout = 'wizard';
$footerScripts = [];
$inlineScript = <<<JS
(() => {
  const csrfToken = {$csrfJson};
  const selectedDepot = {$depotJson};
  const catalog = JSON.parse(document.getElementById('katalog').textContent);
  const wizard = document.getElementById('orderWizard');
  const steps = [...wizard.querySelectorAll('[data-step]')];
  const indicators = [...document.querySelectorAll('#stepper li:not(.line)')];
  const lines = [...document.querySelectorAll('#stepper .line')];
  const nextBtn = document.getElementById('next');
  const prevBtn = document.getElementById('prev');
  const feedbackEl = document.getElementById('orderFeedback');
  const waBox = document.getElementById('waReadyBox');
  const waLink = document.getElementById('waOpenLink');
  const waPreview = document.getElementById('waMessagePreview');
  const stepLabels = ['Lanjut ke Pilih Layanan', 'Lanjut ke Detail Pesanan', 'Lanjut ke Konfirmasi', 'Siapkan Pesanan WhatsApp'];
  let currentStep = 1;

  const val = name => wizard.elements[name].value;
  const fmtRp = n => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  const hasWater = () => ['galon', 'keduanya'].includes(val('layanan'));
  const hasGas = () => ['gas', 'keduanya'].includes(val('layanan'));
  const getQty = name => Math.min(20, Math.max(1, parseInt(val(name), 10) || 1));

  function setErr(name, msg) {
    wizard.elements[name].setAttribute('aria-invalid', msg ? 'true' : 'false');
    document.getElementById('err-' + name).textContent = msg;
    return Boolean(msg);
  }

  function validateStep1() {
    const e1 = setErr('nama', val('nama').trim() ? '' : 'Nama penerima wajib diisi.');
    const phone = val('wa').replace(/[\s-]/g, '');
    const e2 = setErr('wa', /^(\+62|62|0)8\d{8,12}$/.test(phone) ? '' : 'Nomor WhatsApp tidak valid. Contoh: 081234567890.');
    const e3 = setErr('alamat', val('alamat').trim() ? '' : 'Alamat lengkap wajib diisi.');
    return !(e1 || e2 || e3);
  }

  function updatePills() {
    const wPrice = catalog['Galon Air'][val('merk')] ?? 0;
    const gPrice = catalog['Gas LPG'][val('tipe')] ?? 0;
    document.getElementById('pill-galon').textContent = fmtRp(wPrice) + ' / galon';
    document.getElementById('pill-gas').textContent = fmtRp(gPrice) + ' / tabung';
  }

  function renderSummary() {
    const box = document.getElementById('ringkasan');
    box.textContent = '';
    const addBlock = (title, rows) => {
      const sec = document.createElement('section');
      sec.className = 'sum-blok';
      const head = document.createElement('div');
      head.className = 'sum-head';
      const b = document.createElement('b');
      b.textContent = title;
      head.appendChild(b);
      sec.appendChild(head);
      rows.forEach(([k, v]) => {
        const r = document.createElement('div');
        r.className = 'sum-row';
        const s1 = document.createElement('span');
        s1.textContent = k;
        const s2 = document.createElement('span');
        s2.textContent = v;
        r.append(s1, s2);
        sec.appendChild(r);
      });
      box.appendChild(sec);
    };

    addBlock('Data Pengiriman', [
      ['Nama Penerima', val('nama').trim()],
      ['No. WhatsApp', val('wa').trim()],
      ['Alamat', val('alamat').trim()],
      ['Catatan', val('catatan').trim() || '-'],
    ]);

    const itemRows = [];
    let total = 0;
    if (hasWater()) {
      const p = catalog['Galon Air'][val('merk')] ?? 0;
      const q = getQty('jml_galon');
      total += p * q;
      itemRows.push([val('merk') + ' (' + q + 'x)', fmtRp(p * q)]);
    }
    if (hasGas()) {
      const p = catalog['Gas LPG'][val('tipe')] ?? 0;
      const q = getQty('jml_gas');
      total += p * q;
      itemRows.push([val('tipe') + ' (' + q + 'x)', fmtRp(p * q)]);
    }
    itemRows.push(['Estimasi Total', fmtRp(total)]);
    itemRows.push(['Pembayaran', wizard.elements.bayar.selectedOptions[0].textContent]);
    addBlock('Detail Pesanan', itemRows);
  }

  function showStep(n) {
    currentStep = n;
    steps.forEach(s => { s.hidden = Number(s.dataset.step) !== n; });
    indicators.forEach((ind, i) => ind.classList.toggle('on', i + 1 <= n));
    lines.forEach((ln, i) => ln.classList.toggle('on', n > i + 1));
    prevBtn.style.visibility = n === 1 ? 'hidden' : 'visible';
    nextBtn.textContent = stepLabels[n - 1];
    nextBtn.type = n === 4 ? 'submit' : 'button';
    nextBtn.classList.toggle('green', n === 4);
    if (n === 3) {
      wizard.querySelector('[data-sec="galon"]').hidden = !hasWater();
      wizard.querySelector('[data-sec="gas"]').hidden = !hasGas();
      updatePills();
    }
    if (n === 4) {
      renderSummary();
    }
  }

  nextBtn.addEventListener('click', e => {
    if (currentStep < 4) {
      e.preventDefault();
      if (currentStep === 1 && !validateStep1()) return;
      showStep(currentStep + 1);
    }
  });
  prevBtn.addEventListener('click', () => showStep(Math.max(1, currentStep - 1)));

  wizard.querySelectorAll('[data-qty]').forEach(btn => {
    btn.addEventListener('click', () => {
      const inp = wizard.elements[btn.dataset.qty];
      inp.value = Math.min(20, Math.max(1, (parseInt(inp.value, 10) || 1) + Number(btn.dataset.delta)));
    });
  });
  ['merk', 'tipe'].forEach(f => wizard.elements[f].addEventListener('change', updatePills));

  wizard.addEventListener('submit', async e => {
    e.preventDefault();
    if (currentStep < 4) {
      if (currentStep === 1 && !validateStep1()) return;
      showStep(currentStep + 1);
      return;
    }

    const items = [];
    if (hasWater()) items.push({ produk: val('merk'), jumlah: getQty('jml_galon') });
    if (hasGas()) items.push({ produk: val('tipe'), jumlah: getQty('jml_gas') });

    nextBtn.disabled = true;
    feedbackEl.hidden = true;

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
        feedbackEl.className = 'depot-feedback warning';
        feedbackEl.hidden = false;
        nextBtn.disabled = false;
        return;
      }

      waLink.href = data.wa_url;
      waPreview.textContent = data.pesan_whatsapp;
      waBox.hidden = false;
      feedbackEl.textContent = 'Pesanan ' + data.kode_pesanan + ' disiapkan (Total ' + fmtRp(data.total) + '). Menunggu pelanggan mengirim melalui WhatsApp.';
      feedbackEl.className = 'depot-feedback success';
      feedbackEl.hidden = false;
      window.open(data.wa_url, '_blank', 'noopener');
    } catch {
      feedbackEl.textContent = 'Terjadi kesalahan koneksi ke server.';
      feedbackEl.className = 'depot-feedback warning';
      feedbackEl.hidden = false;
      nextBtn.disabled = false;
    }
  });

  showStep(1);
})();
JS;

include __DIR__ . '/../layouts/header.php';
?>

<div class="wiz-card">
  <h1>Buat Pesanan Isi Ulang</h1>
  <section id="selectedDepot" class="selected-depot">
    <div>
      <span>Depot tujuan</span>
      <b><?= e($selectedDepot['nama']) ?></b>
      <small>
        <?= e($selectedDepot['nomor_whatsapp']) ?>
        <?= !empty($selectedDepot['terdaftar']) ? ' · Terdaftar di Hydro Flow' : ' · Belum terverifikasi / Manual' ?>
      </small>
    </div>
    <a href="<?= e(APP_BASE_URL . '/pelanggan/pemesanan.php') ?>">Ganti Depot</a>
  </section>

  <ol class="stepper" id="stepper" aria-label="Langkah pemesanan">
    <li>1<span>Data Pengiriman</span></li><li class="line" aria-hidden="true"></li>
    <li>2<span>Pilih Layanan</span></li><li class="line" aria-hidden="true"></li>
    <li>3<span>Detail Pesanan</span></li><li class="line" aria-hidden="true"></li>
    <li>4<span>Konfirmasi</span></li>
  </ol>

  <form id="orderWizard" novalidate>
    <section data-step="1">
      <h2 tabindex="-1">Data Alamat Pengiriman</h2>
      <p class="sub">Informasi ini digunakan untuk mengarahkan kurir ke lokasi Anda.</p>
      <div class="fld">
        <label for="nama">Nama Penerima <span class="req">*</span></label>
        <input type="text" id="nama" name="nama" maxlength="60" autocomplete="name" value="<?= e($user['nama']) ?>">
        <span class="err" id="err-nama"></span>

        <label for="wa">Nomor WhatsApp / HP <span class="req">*</span></label>
        <input type="tel" id="wa" name="wa" inputmode="tel" autocomplete="tel" placeholder="081234567890" value="<?= e($user['no_hp']) ?>">
        <span class="err" id="err-wa"></span>

        <label for="alamat">Alamat Lengkap <span class="req">*</span></label>
        <textarea id="alamat" name="alamat" rows="3" maxlength="200"><?= e($user['alamat'] ?? '') ?></textarea>
        <span class="err" id="err-alamat"></span>

        <label for="catatan">Catatan Patokan Lokasi</label>
        <input type="text" id="catatan" name="catatan" maxlength="120" placeholder="Contoh: rumah cat biru samping pagar putih">
      </div>
    </section>

    <section data-step="2" hidden>
      <h2 tabindex="-1">Pilih Jenis Layanan</h2>
      <p class="sub">Silakan pilih item yang ingin Anda pesan untuk diantar hari ini.</p>
      <div class="opts" role="radiogroup" aria-label="Jenis layanan">
        <?php foreach ($layanan as $k => [$ikon, $judul, $ket]): ?>
        <label class="opt">
          <input type="radio" name="layanan" value="<?= e($k) ?>" <?= $k === 'galon' ? 'checked' : '' ?>>
          <span class="opt-in">
            <span class="opt-ic" aria-hidden="true"><?= $ikon ?></span>
            <b><?= e($judul) ?></b>
            <small><?= e($ket) ?></small>
          </span>
        </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section data-step="3" hidden>
      <h2 tabindex="-1">Jumlah dan Spesifikasi Pesanan</h2>
      <p class="sub">Total akhir akan dihitung ulang secara aman di server.</p>

      <div class="panel" data-sec="galon">
        <div class="panel-head"><b>Pilihan Galon Air</b><span class="pill" id="pill-galon"></span></div>
        <div class="panel-row">
          <div>
            <label for="merk">Merk Galon</label>
            <select id="merk" name="merk">
              <?php foreach ($katalog['Galon Air'] as $v => $h): ?>
                <option><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="jml_galon">Jumlah Galon</label>
            <div class="qty">
              <button type="button" data-qty="jml_galon" data-delta="-1" aria-label="Kurangi">−</button>
              <input type="number" id="jml_galon" name="jml_galon" min="1" max="20" value="1">
              <button type="button" data-qty="jml_galon" data-delta="1" aria-label="Tambah">+</button>
            </div>
          </div>
        </div>
      </div>

      <div class="panel gas" data-sec="gas">
        <div class="panel-head"><b>Pilihan Gas LPG</b><span class="pill" id="pill-gas"></span></div>
        <div class="panel-row">
          <div>
            <label for="tipe">Tipe Tabung Gas</label>
            <select id="tipe" name="tipe">
              <?php foreach ($katalog['Gas LPG'] as $v => $h): ?>
                <option><?= e($v) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="jml_gas">Jumlah Tabung</label>
            <div class="qty">
              <button type="button" data-qty="jml_gas" data-delta="-1" aria-label="Kurangi">−</button>
              <input type="number" id="jml_gas" name="jml_gas" min="1" max="20" value="1">
              <button type="button" data-qty="jml_gas" data-delta="1" aria-label="Tambah">+</button>
            </div>
          </div>
        </div>
      </div>

      <div class="fld">
        <label for="bayar">Metode Pembayaran</label>
        <select id="bayar" name="bayar">
          <?php foreach ($metode as $k => $lbl): ?>
            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </section>

    <section data-step="4" hidden>
      <h2 tabindex="-1">Konfirmasi Pesanan</h2>
      <p class="sub">Setelah disiapkan, Anda tetap perlu menekan tombol <b>Kirim</b> di WhatsApp.</p>
      <div class="sum" id="ringkasan"></div>
      <p id="orderFeedback" class="depot-feedback" role="status" hidden></p>
      <div id="waReadyBox" class="card" style="margin-top:1rem;padding:1rem;" hidden>
        <b>Pesanan disiapkan — Menunggu Anda mengirim melalui WhatsApp</b>
        <pre id="waMessagePreview" style="white-space:pre-wrap;font-size:0.85rem;margin:0.75rem 0;background:#f7f9fc;padding:0.75rem;border-radius:8px;"></pre>
        <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
          <a id="waOpenLink" class="btn green" href="#" target="_blank" rel="noopener">Buka WhatsApp &amp; Kirim</a>
          <a class="btn-out" href="<?= e(APP_BASE_URL . '/pelanggan/riwayat.php') ?>">Lihat Riwayat Pesanan</a>
        </div>
      </div>
    </section>

    <div class="wiz-nav">
      <button type="button" class="btn-out" id="prev">Kembali</button>
      <button type="button" class="btn" id="next">Lanjut ke Pilih Layanan</button>
    </div>
  </form>
</div>

<script type="application/json" id="katalog"><?= json_encode($katalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
