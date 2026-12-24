<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn);
$userId = (int) $user['id'];
$savedDepot = null;
try {
    $savedDepot = pelanggan_saved_depot($conn, $userId);
} catch (mysqli_sql_exception $e) {
    error_log('[pelanggan/pemesanan] ' . $e->getMessage());
}
$csrfToken = csrf_token();

$pageTitle = 'Pemesanan';
$activeMenu = 'pemesanan';
$layout = 'pelanggan';

$csrfJson = json_encode($csrfToken);
$savedJson = json_encode($savedDepot ? [
    'depot_id' => $savedDepot['depot_id'] !== null ? (int) $savedDepot['depot_id'] : null,
    'nama' => (string) $savedDepot['nama_depot'],
    'nomor_whatsapp' => (string) $savedDepot['nomor_whatsapp'],
    'alamat' => (string) ($savedDepot['depot_alamat'] ?? ''),
    'terdaftar' => $savedDepot['depot_id'] !== null && ($savedDepot['status_verifikasi'] ?? '') === 'disetujui',
] : null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$inlineScript = <<<JS
(() => {
  const csrfToken = {$csrfJson};
  let savedDepot = {$savedJson};
  let nearbyResults = [];
  let selectedRadius = 3;

  const choiceButtons = [...document.querySelectorAll('[data-depot-choice]')];
  const choicePanels = [...document.querySelectorAll('[data-depot-panel]')];
  const langgananForm = document.getElementById('langgananForm');
  const langgananFeedback = document.getElementById('langgananFeedback');
  const savedDepotCard = document.getElementById('savedDepot');
  const savedDepotName = document.getElementById('savedDepotName');
  const savedDepotPhone = document.getElementById('savedDepotPhone');
  const useSavedDepotBtn = document.getElementById('useSavedDepot');
  const locationBtn = document.getElementById('lokasi');
  const locationInfo = document.getElementById('lokasiInfo');
  const locationResults = document.getElementById('locationResults');
  const depotList = document.getElementById('daftarDepot');
  const depotSearch = document.getElementById('cariDepot');
  const depotEmpty = document.getElementById('depotKosong');
  const radiusButtons = [...document.querySelectorAll('[data-radius]')];
  const selectedInfo = document.getElementById('pilihInfo');
  const orderLink = document.getElementById('linkPesan');

  function showChoice(choice) {
    choiceButtons.forEach(btn => {
      const selected = btn.dataset.depotChoice === choice;
      btn.classList.toggle('active', selected);
      btn.setAttribute('aria-selected', String(selected));
    });
    choicePanels.forEach(panel => {
      panel.hidden = panel.dataset.depotPanel !== choice;
    });
  }

  function showFeedback(el, message, type = 'is-success') {
    el.textContent = message;
    el.className = 'hf-alert ' + type + ' mt-3 mb-0';
    el.hidden = false;
  }

  function renderSavedDepot() {
    if (!savedDepot) {
      savedDepotCard.hidden = true;
      return;
    }
    savedDepotName.textContent = savedDepot.nama;
    savedDepotPhone.textContent = savedDepot.nomor_whatsapp + (savedDepot.terdaftar ? ' · Terdaftar di Hydro Flow' : ' · Depot manual');
    savedDepotCard.hidden = false;
  }

  function setConfirmedDepot(name, address, href) {
    selectedInfo.textContent = address ? name + ' — ' + address : name;
    orderLink.href = href;
    orderLink.hidden = false;
  }

  async function confirmDepot(payload) {
    const res = await fetch('api.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'fetch',
        'X-CSRF-Token': csrfToken,
      },
      body: JSON.stringify({ action: 'depot_konfirmasi', ...payload }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) {
      throw new Error(data.message || 'Gagal mengonfirmasi depot.');
    }
    return data;
  }

  function renderNearbyList() {
    const term = (depotSearch.value || '').trim().toLowerCase();
    depotList.textContent = '';
    let visible = 0;

    nearbyResults.forEach(depot => {
      const hay = (depot.nama + ' ' + (depot.alamat || '')).toLowerCase();
      if (depot.jarak_km > selectedRadius) return;
      if (term && !hay.includes(term)) return;
      visible += 1;

      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'hf-depot-item depot-result';
      btn.setAttribute('aria-pressed', 'false');

      const main = document.createElement('span');
      main.className = 'hf-depot-item-main';
      const title = document.createElement('b');
      title.textContent = depot.nama;
      const addr = document.createElement('small');
      addr.textContent = depot.alamat || 'Alamat belum tersedia';
      const src = document.createElement('span');
      src.className = 'hf-depot-source';
      src.textContent = depot.source === 'database'
        ? 'Terdaftar di Hydro Flow'
        : (depot.source === 'database + openstreetmap'
          ? 'Terdaftar + OpenStreetMap'
          : 'Ditemukan dari OpenStreetMap (belum terverifikasi)');
      main.append(title, addr, src);

      const meta = document.createElement('span');
      meta.className = 'hf-depot-item-meta';
      const dist = document.createElement('b');
      dist.textContent = Number(depot.jarak_km).toFixed(1).replace('.', ',') + ' km';
      const badge = document.createElement('span');
      badge.className = depot.status_operasional === 'buka' ? 'hf-badge is-success' : 'hf-badge is-info';
      badge.textContent = depot.status_operasional === 'buka'
        ? 'Buka'
        : (depot.status_operasional === 'tutup' ? 'Tutup' : 'Tidak diketahui');
      meta.append(dist, badge);

      btn.append(main, meta);
      btn.addEventListener('click', async () => {
        depotList.querySelectorAll('.depot-result').forEach(b => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');

        let waNumber = depot.nomor_whatsapp || '';
        if (!depot.terdaftar) {
          const promptMsg = waNumber
            ? 'Konfirmasi nomor WhatsApp untuk depot OpenStreetMap "' + depot.nama + '":'
            : 'Nomor WhatsApp depot belum tersedia. Masukkan nomor WhatsApp depot untuk melanjutkan:';
          const input = window.prompt(promptMsg, waNumber);
          if (input === null || !input.trim()) {
            showFeedback(locationInfo, 'Nomor WhatsApp depot wajib dikonfirmasi sebelum melanjutkan.', 'is-warning');
            return;
          }
          waNumber = input.trim();
        }

        try {
          const confirmed = await confirmDepot({
            source: depot.source,
            depot_id: depot.depot_id,
            osm_id: depot.osm_id,
            nama: depot.nama,
            alamat: depot.alamat || '',
            nomor_whatsapp: waNumber,
          });
          setConfirmedDepot(confirmed.depot.nama, confirmed.depot.alamat, confirmed.redirect);
          showFeedback(locationInfo, 'Depot berhasil dikonfirmasi. Klik "Lanjut ke Formulir Pemesanan".', 'is-success');
        } catch (err) {
          showFeedback(locationInfo, err.message, 'is-warning');
        }
      });

      li.appendChild(btn);
      depotList.appendChild(li);
    });

    depotEmpty.hidden = visible > 0;
  }

  choiceButtons.forEach(btn => {
    btn.addEventListener('click', () => showChoice(btn.dataset.depotChoice));
  });

  langgananForm.addEventListener('submit', async event => {
    event.preventDefault();
    const nama = langgananForm.elements.nama_depot.value.trim();
    const wa = langgananForm.elements.whatsapp_depot.value.trim();

    try {
      const res = await fetch('api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'fetch',
          'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({ action: 'depot_langganan', nama_depot: nama, nomor_whatsapp: wa }),
      });
      const data = await res.json();
      if (!res.ok || !data.success) {
        showFeedback(langgananFeedback, data.message || 'Gagal menyimpan depot langganan.', 'is-warning');
        return;
      }
      savedDepot = data.depot;
      renderSavedDepot();
      const target = data.depot.depot_id ? 'pesan.php?depot=' + data.depot.depot_id : 'pesan.php?depot=langganan';
      setConfirmedDepot(data.depot.nama, data.depot.alamat, target);
      showFeedback(langgananFeedback, 'Depot langganan berhasil disimpan. Silakan lanjut ke formulir pemesanan.', 'is-success');
    } catch {
      showFeedback(langgananFeedback, 'Terjadi kesalahan koneksi ke server.', 'is-warning');
    }
  });

  useSavedDepotBtn.addEventListener('click', async () => {
    if (!savedDepot) return;
    try {
      const confirmed = await confirmDepot({
        source: savedDepot.terdaftar ? 'database' : 'langganan',
        depot_id: savedDepot.depot_id,
        nama: savedDepot.nama,
        alamat: savedDepot.alamat || '',
        nomor_whatsapp: savedDepot.nomor_whatsapp,
      });
      setConfirmedDepot(confirmed.depot.nama, confirmed.depot.alamat, confirmed.redirect);
      showFeedback(langgananFeedback, 'Depot langganan siap digunakan.', 'is-success');
    } catch (err) {
      showFeedback(langgananFeedback, err.message, 'is-warning');
    }
  });

  radiusButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      selectedRadius = Math.min(3, Number(btn.dataset.radius) || 3);
      radiusButtons.forEach(o => o.classList.toggle('active', o === btn));
      renderNearbyList();
    });
  });

  depotSearch.addEventListener('input', renderNearbyList);

  locationBtn.addEventListener('click', () => {
    if (!navigator.geolocation) {
      showFeedback(locationInfo, 'Browser ini tidak mendukung akses lokasi.', 'is-warning');
      return;
    }
    showFeedback(locationInfo, 'Mencari lokasi dan depot terdekat (maks 3 km)...', 'is-info');

    navigator.geolocation.getCurrentPosition(
      async pos => {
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
              action: 'depot_terdekat',
              latitude: pos.coords.latitude,
              longitude: pos.coords.longitude,
              radius_km: selectedRadius,
            }),
          });
          const data = await res.json();
          if (!res.ok || !data.success) {
            showFeedback(locationInfo, data.message || 'Gagal mencari depot terdekat.', 'is-warning');
            return;
          }
          nearbyResults = Array.isArray(data.results) ? data.results : [];
          locationResults.hidden = false;
          renderNearbyList();
          showFeedback(
            locationInfo,
            nearbyResults.length > 0
              ? 'Ditemukan ' + nearbyResults.length + ' depot dalam radius maksimal 3 km.'
              : 'Tidak ada depot ditemukan dalam radius 3 km. Gunakan depot langganan.',
            nearbyResults.length > 0 ? 'is-success' : 'is-warning'
          );
        } catch {
          showFeedback(locationInfo, 'Gagal menghubungi server pencarian depot.', 'is-warning');
        }
      },
      err => {
        const denied = err.code === err.PERMISSION_DENIED;
        showFeedback(
          locationInfo,
          denied
            ? 'Izin lokasi ditolak. Gunakan depot langganan atau izinkan lokasi lalu coba lagi.'
            : 'Lokasi tidak dapat dibaca. Coba lagi atau gunakan depot langganan.',
          'is-warning'
        );
      },
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 }
    );
  });

  renderSavedDepot();
  showChoice('langganan');
})();
JS;

include __DIR__ . '/../layouts/header.php';
?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Langkah 1 dari 2</span>
    <h1>Mulai Pemesanan</h1>
    <p>Pilih depot langganan Anda atau cari depot terdekat dalam radius maksimal 3 km.</p>
  </div>
</section>

<section class="hf-choice-grid" aria-label="Cara menentukan depot">
  <button type="button" class="hf-choice-card active" data-depot-choice="langganan" aria-selected="true" role="tab">
    <span class="hf-choice-icon" aria-hidden="true"><i class="bi bi-star-fill"></i></span>
    <div>
      <b>Gunakan depot langganan</b>
      <small>Masukkan nama dan nomor WhatsApp depot yang biasa Anda gunakan.</small>
    </div>
  </button>
  <button type="button" class="hf-choice-card" data-depot-choice="lokasi" aria-selected="false" role="tab">
    <span class="hf-choice-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
    <div>
      <b>Cari depot terdekat</b>
      <small>Izinkan akses lokasi untuk menemukan depot dalam radius 1–3 km.</small>
    </div>
  </button>
</section>

<section class="hf-card mb-4" data-depot-panel="langganan">
  <div class="hf-card-header">
    <div>
      <h2>Depot Langganan</h2>
      <p>Pastikan nomor yang dimasukkan adalah nomor WhatsApp depot tujuan.</p>
    </div>
  </div>

  <div id="savedDepot" class="hf-saved-depot" hidden>
    <div>
      <span class="hf-badge is-success">Depot tersimpan</span>
      <b id="savedDepotName"></b>
      <small id="savedDepotPhone"></small>
    </div>
    <button type="button" class="hf-btn hf-btn-primary hf-btn-sm" id="useSavedDepot">Gunakan Depot Ini</button>
  </div>

  <form id="langgananForm" class="hf-langganan-grid" novalidate>
    <div class="hf-field mb-0">
      <label class="hf-label" for="namaDepotLangganan">Nama depot <span class="hf-req">*</span></label>
      <input class="hf-input" type="text" id="namaDepotLangganan" name="nama_depot" maxlength="100" placeholder="Contoh: Depot Air Segar" required>
    </div>
    <div class="hf-field mb-0">
      <label class="hf-label" for="whatsappDepotLangganan">Nomor WhatsApp depot <span class="hf-req">*</span></label>
      <input class="hf-input" type="tel" id="whatsappDepotLangganan" name="whatsapp_depot" inputmode="tel" placeholder="081234567890" required>
      <span class="hf-field-help">Nomor otomatis dikonversi ke format 62 untuk WhatsApp.</span>
    </div>
    <div class="hf-langganan-submit">
      <button type="submit" class="hf-btn hf-btn-primary">Simpan &amp; Pilih</button>
    </div>
  </form>

  <div id="langgananFeedback" class="hf-alert is-info mt-3 mb-0" role="status" hidden></div>
</section>

<section class="hf-card mb-4" data-depot-panel="lokasi" hidden>
  <div class="hf-card-header">
    <div>
      <h2>Cari Depot Terdekat</h2>
      <p>Lokasi digunakan hanya untuk mencari depot dalam radius maksimal 3 km dan tidak disimpan permanen.</p>
    </div>
  </div>

  <button type="button" class="hf-btn hf-btn-primary" id="lokasi">
    <i class="bi bi-crosshair" aria-hidden="true"></i> Izinkan Lokasi &amp; Cari Depot
  </button>
  <div id="lokasiInfo" class="hf-alert is-info mt-3 mb-0" role="status" hidden></div>

  <div id="locationResults" class="mt-4" hidden>
    <div class="hf-toolbar">
      <div class="hf-search-wrap">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input class="hf-input" type="search" id="cariDepot" placeholder="Cari nama atau alamat depot..." autocomplete="off" aria-label="Cari nama atau alamat depot">
      </div>
      <div id="radiusFilter" class="hf-filter-chips mb-0" aria-label="Filter radius">
        <button type="button" class="hf-chip active" data-radius="3">Semua 3 km</button>
        <button type="button" class="hf-chip" data-radius="1">1 km</button>
        <button type="button" class="hf-chip" data-radius="2">2 km</button>
      </div>
    </div>

    <ul id="daftarDepot" class="hf-depot-list" aria-label="Hasil pencarian depot"></ul>
    <div id="depotKosong" class="hf-alert is-warning mt-3 mb-0" hidden>Tidak ada depot yang cocok dengan pencarian ini.</div>
  </div>
</section>

<section class="hf-card hf-confirm-bar">
  <div>
    <span class="hf-badge is-primary mb-2">Depot Tujuan</span>
    <h2 id="pilihInfo" class="h5 fw-bold mb-1">Belum ada depot yang dipilih.</h2>
    <p class="text-muted small mb-0">Pilih depot di atas untuk melanjutkan ke formulir detail pesanan.</p>
  </div>
  <a id="linkPesan" class="hf-btn hf-btn-primary" href="#" hidden>
    Lanjut ke Formulir Pemesanan <i class="bi bi-arrow-right" aria-hidden="true"></i>
  </a>
</section>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
