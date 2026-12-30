<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn);
$user = $ctx['user'];
$depot = $ctx['depot'];

$error = '';
$success = '';

// Ambil harga yang tersimpan sekarang
$produk = ['galon' => null, 'gas' => null];
if ($depot !== null) {
    $depotId = (int) $depot['id'];
    $stmt = mysqli_prepare($conn, 'SELECT id, jenis, harga FROM products WHERE depot_id = ? ORDER BY id');
    mysqli_stmt_bind_param($stmt, 'i', $depotId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        if (array_key_exists($row['jenis'], $produk) && $produk[$row['jenis']] === null) {
            $produk[$row['jenis']] = ['id' => (int) $row['id'], 'harga' => (int) $row['harga']];
        }
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $depot !== null) {
    $csrf = extract_csrf_token($_POST);
    $namaDepot = trim((string) ($_POST['nama_depot'] ?? ''));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $noTelepon = normalize_whatsapp((string) ($_POST['no_telepon'] ?? ''));
    $jamBuka = trim((string) ($_POST['jam_buka'] ?? '07:00'));
    $jamTutup = trim((string) ($_POST['jam_tutup'] ?? '17:00'));
    $latRaw = trim((string) ($_POST['latitude'] ?? ''));
    $lngRaw = trim((string) ($_POST['longitude'] ?? ''));
    $hasCoordInput = $latRaw !== '' || $lngRaw !== '';
    $newLatitude = $depot['latitude'] !== null ? (float) $depot['latitude'] : null;
    $newLongitude = $depot['longitude'] !== null ? (float) $depot['longitude'] : null;
    $coordsValid = true;
    if ($hasCoordInput) {
        if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
            $coordsValid = false;
        } else {
            $latFloat = (float) $latRaw;
            $lngFloat = (float) $lngRaw;
            if ($latFloat < -90.0 || $latFloat > 90.0 || $lngFloat < -180.0 || $lngFloat > 180.0 || ($latFloat === 0.0 && $lngFloat === 0.0)) {
                $coordsValid = false;
            } else {
                $newLatitude = $latFloat;
                $newLongitude = $lngFloat;
            }
        }
    }
    $tutupSementara = isset($_POST['tutup_sementara']);
    $hargaBaru = [
        'galon' => trim((string) ($_POST['harga_galon'] ?? '')),
        'gas' => trim((string) ($_POST['harga_gas'] ?? '')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (mb_strlen($namaDepot) < 3 || mb_strlen($namaDepot) > 100) {
        $error = 'Nama depot harus 3 sampai 100 karakter.';
    } elseif (mb_strlen($deskripsi) > 300) {
        $error = 'Deskripsi maksimal 300 karakter.';
    } elseif ($alamat === '') {
        $error = 'Alamat lengkap wajib diisi.';
    } elseif (!$coordsValid) {
        $error = 'Koordinat lokasi depot pada peta tidak valid.';
    } elseif (!is_valid_whatsapp($noTelepon)) {
        $error = 'Nomor telepon depot tidak valid. Gunakan format 08... atau 628...';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $jamBuka) || !preg_match('/^\d{2}:\d{2}$/', $jamTutup)) {
        $error = 'Format jam buka / tutup tidak valid.';
    } elseif (!ctype_digit($hargaBaru['galon']) || !ctype_digit($hargaBaru['gas'])) {
        $error = 'Harga galon dan gas harus berupa angka bulat, minimal 0.';
    } elseif ($password !== '' && !preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $error = 'Password baru minimal 8 karakter dan memuat huruf serta angka.';
    } elseif ($password !== '' && $password !== $confirm) {
        $error = 'Konfirmasi password baru tidak sama.';
    } else {
        $fotoUpload = safe_upload_image($_FILES['foto_usaha'] ?? [], 'depots');
        $qrisUpload = safe_upload_image($_FILES['qris_image'] ?? [], 'qris');

        if (!$fotoUpload['ok']) {
            $error = 'Foto usaha: ' . $fotoUpload['message'];
        } elseif (!$qrisUpload['ok']) {
            $error = 'Gambar QRIS: ' . $qrisUpload['message'];
        } else {
            $newFotoPath = $fotoUpload['path'] ?? (string) ($depot['foto_usaha'] ?? '');
            $newQrisPath = $qrisUpload['path'] ?? (string) ($depot['qris_image'] ?? '');
            $jamOperasional = $jamBuka . ' - ' . $jamTutup;
            $statusOperasional = $tutupSementara ? 'tutup' : 'buka';
            $depotId = (int) $depot['id'];
            $ownerId = (int) $user['id'];

            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE depots
                     SET nama_depot = ?, deskripsi = ?, alamat = ?, latitude = ?, longitude = ?, no_telepon = ?,
                         jam_operasional = ?, status_operasional = ?, foto_usaha = ?, qris_image = ?,
                         updated_at = NOW()
                     WHERE id = ? AND owner_id = ?'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'sssddsssssii',
                    $namaDepot,
                    $deskripsi,
                    $alamat,
                    $newLatitude,
                    $newLongitude,
                    $noTelepon,
                    $jamOperasional,
                    $statusOperasional,
                    $newFotoPath,
                    $newQrisPath,
                    $depotId,
                    $ownerId
                );
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                // Simpan harga produk utama (berdasarkan id produk agar tidak menimpa varian lain)
                $defaultNama = ['galon' => 'Isi Ulang Air 19L', 'gas' => 'Gas LPG 3 kg'];
                $updatedProduk = $produk;
                foreach ($hargaBaru as $jenis => $nilai) {
                    $harga = (int) $nilai;
                    if ($produk[$jenis] !== null) {
                        $prodId = (int) $produk[$jenis]['id'];
                        $stmt = mysqli_prepare($conn, 'UPDATE products SET harga = ? WHERE id = ? AND depot_id = ?');
                        mysqli_stmt_bind_param($stmt, 'iii', $harga, $prodId, $depotId);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $updatedProduk[$jenis] = ['id' => $prodId, 'harga' => $harga];
                    } else {
                        $nama = $defaultNama[$jenis];
                        $stmt = mysqli_prepare($conn, 'INSERT INTO products (depot_id, jenis, nama_produk, harga, is_available) VALUES (?, ?, ?, ?, 1)');
                        mysqli_stmt_bind_param($stmt, 'issi', $depotId, $jenis, $nama, $harga);
                        mysqli_stmt_execute($stmt);
                        $newProdId = (int) mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);
                        $updatedProduk[$jenis] = ['id' => $newProdId, 'harga' => $harga];
                    }
                }

                if ($password !== '') {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $pwStmt = mysqli_prepare(
                        $conn,
                        'UPDATE users SET password = ?, updated_at = NOW() WHERE id = ? AND role = "depot"'
                    );
                    mysqli_stmt_bind_param($pwStmt, 'si', $hashedPassword, $ownerId);
                    mysqli_stmt_execute($pwStmt);
                    mysqli_stmt_close($pwStmt);
                }
                mysqli_commit($conn);

                $produk = $updatedProduk;
                $depot['nama_depot'] = $namaDepot;
                $depot['deskripsi'] = $deskripsi;
                $depot['alamat'] = $alamat;
                $depot['latitude'] = $newLatitude;
                $depot['longitude'] = $newLongitude;
                $depot['no_telepon'] = $noTelepon;
                $depot['jam_operasional'] = $jamOperasional;
                $depot['status_operasional'] = $statusOperasional;
                $depot['foto_usaha'] = $newFotoPath;
                $depot['qris_image'] = $newQrisPath;

                $success = $password !== ''
                    ? 'Perubahan profil depot dan password akun berhasil disimpan.'
                    : 'Perubahan profil depot berhasil disimpan.';
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                error_log('[depot/profil] ' . $e->getMessage());
                $error = 'Gagal menyimpan profil depot. Silakan coba lagi.';
            }
        }
    }
}

$jamBukaVal = '07:00';
$jamTutupVal = '17:00';
if ($depot !== null && preg_match('/^(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})$/', (string) ($depot['jam_operasional'] ?? ''), $m)) {
    $jamBukaVal = $m[1];
    $jamTutupVal = $m[2];
}

$verifBadge = match ($depot['status_verifikasi'] ?? '') {
    'disetujui' => ['class' => 'is-success', 'icon' => 'bi-check-circle-fill', 'text' => 'Terverifikasi'],
    'ditolak' => ['class' => 'is-danger', 'icon' => 'bi-x-circle-fill', 'text' => 'Ditolak'],
    default => ['class' => 'is-warning', 'icon' => 'bi-hourglass-split', 'text' => 'Menunggu Verifikasi'],
};

$pageTitle = 'Edit Profil Depot';
$layout = 'depot';
$activeMenu = 'profil';
$extraStyles = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css',
];
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js',
    APP_BASE_URL . '/assets/js/depot-map.js',
];
include __DIR__ . '/../layouts/header.php';
?>

<?= depot_status_notice($depot) ?>

<section class="hf-banner">
  <div>
    <span class="hf-banner-eyebrow">Pengaturan akun</span>
    <h1>Edit Profil Depot</h1>
    <p>Kelola informasi depot, kontak, jam operasional, harga, dan media usaha Anda.</p>
  </div>
</section>

<?php if ($depot !== null): ?>
<div class="hf-profile-grid">
  <section class="hf-card">
    <?php if ($error !== ''): ?>
    <div class="hf-alert is-danger" role="alert">
      <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
      <span><?= e($error) ?></span>
    </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <div class="hf-alert is-success" role="status">
      <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
      <span><?= e($success) ?></span>
    </div>
    <?php endif; ?>

    <form method="post" action="profil.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="hf-profile-section">
        <div class="hf-profile-section-head">
          <span class="hf-profile-section-icon" aria-hidden="true"><i class="bi bi-shop"></i></span>
          <div>
            <h2>Informasi Depot</h2>
            <p>Nama dan deskripsi yang ditampilkan kepada pelanggan.</p>
          </div>
        </div>

        <div class="hf-field">
          <label for="nama_depot" class="hf-label">Nama depot</label>
          <input type="text" id="nama_depot" name="nama_depot" class="hf-input" value="<?= e($depot['nama_depot']) ?>" maxlength="100" required>
        </div>

        <div class="hf-field">
          <label for="deskripsi" class="hf-label">Deskripsi</label>
          <textarea id="deskripsi" name="deskripsi" class="hf-input" rows="3" maxlength="300"><?= e($depot['deskripsi'] ?? '') ?></textarea>
          <span class="hf-field-help">Maksimal 300 karakter.</span>
        </div>
      </div>

      <div class="hf-profile-section">
        <div class="hf-profile-section-head">
          <span class="hf-profile-section-icon" aria-hidden="true"><i class="bi bi-geo-alt"></i></span>
          <div>
            <h2>Kontak &amp; Operasional</h2>
            <p>Alamat, nomor kontak, dan jam buka depot.</p>
          </div>
        </div>

        <div class="hf-field">
          <label for="alamat" class="hf-label">Alamat lengkap</label>
          <textarea id="alamat" name="alamat" class="hf-input" rows="3" required><?= e($depot['alamat']) ?></textarea>
        </div>

        <div class="hf-field">
          <span class="hf-label">Titik lokasi depot pada peta</span>
          <div class="hf-map-picker" data-depot-map-picker>
            <div class="hf-map-toolbar">
              <span class="small text-muted">Klik pada peta atau geser pin untuk memperbarui titik lokasi depot.</span>
              <button type="button" class="hf-btn hf-btn-outline hf-btn-sm" data-map-locate>
                <i class="bi bi-crosshair" aria-hidden="true"></i> Gunakan lokasi saya
              </button>
            </div>
            <div class="hf-map-canvas" data-map-canvas aria-label="Peta lokasi depot"></div>
            <div class="hf-map-coords">
              <div>
                <label class="hf-label" for="latitude">Latitude</label>
                <input type="text" id="latitude" name="latitude" class="hf-input" data-map-lat readonly placeholder="Belum dipilih" value="<?= e($_POST['latitude'] ?? ($depot['latitude'] !== null ? (string) $depot['latitude'] : '')) ?>">
              </div>
              <div>
                <label class="hf-label" for="longitude">Longitude</label>
                <input type="text" id="longitude" name="longitude" class="hf-input" data-map-lng readonly placeholder="Belum dipilih" value="<?= e($_POST['longitude'] ?? ($depot['longitude'] !== null ? (string) $depot['longitude'] : '')) ?>">
              </div>
            </div>
            <div class="hf-map-status" data-map-status aria-live="polite"></div>
          </div>
          <span class="hf-field-help">Koordinat ini dipakai pelanggan untuk mencari depot terdekat dalam radius 3 km.</span>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="no_telepon" class="hf-label">Nomor telepon depot</label>
            <input type="tel" id="no_telepon" name="no_telepon" class="hf-input" value="<?= e($depot['no_telepon']) ?>" pattern="[0-9]{10,15}" required>
          </div>
          <div class="col-md-3">
            <label for="jam_buka" class="hf-label">Jam buka</label>
            <input type="time" id="jam_buka" name="jam_buka" class="hf-input" value="<?= e($jamBukaVal) ?>" required>
          </div>
          <div class="col-md-3">
            <label for="jam_tutup" class="hf-label">Jam tutup</label>
            <input type="time" id="jam_tutup" name="jam_tutup" class="hf-input" value="<?= e($jamTutupVal) ?>" required>
          </div>
        </div>

        <div class="hf-switch-box">
          <div>
            <strong class="d-block small">Tutup sementara</strong>
            <small class="text-muted">Nonaktifkan sementara saat depot tidak menerima pesanan.</small>
          </div>
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="tutup_sementara" name="tutup_sementara" <?= $depot['status_operasional'] === 'tutup' ? 'checked' : '' ?>>
            <label class="visually-hidden" for="tutup_sementara">Tutup sementara</label>
          </div>
        </div>
      </div>

      <div class="hf-profile-section">
        <div class="hf-profile-section-head">
          <span class="hf-profile-section-icon" aria-hidden="true"><i class="bi bi-tags"></i></span>
          <div>
            <h2>Harga Produk</h2>
            <p>Harga yang dilihat pelanggan saat memesan.</p>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="harga_galon" class="hf-label">Harga galon (Rp)</label>
            <input type="number" id="harga_galon" name="harga_galon" class="hf-input" min="0" step="1" value="<?= e((string) ($produk['galon']['harga'] ?? 5000)) ?>" required>
          </div>
          <div class="col-md-6">
            <label for="harga_gas" class="hf-label">Harga gas 3 kg (Rp)</label>
            <input type="number" id="harga_gas" name="harga_gas" class="hf-input" min="0" step="1" value="<?= e((string) ($produk['gas']['harga'] ?? 22000)) ?>" required>
          </div>
        </div>
      </div>

      <div class="hf-profile-section">
        <div class="hf-profile-section-head">
          <span class="hf-profile-section-icon" aria-hidden="true"><i class="bi bi-images"></i></span>
          <div>
            <h2>Foto &amp; QRIS</h2>
            <p>Unggah gambar baru untuk mengganti media yang sudah ada.</p>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label for="foto_usaha" class="hf-label">Ganti foto usaha</label>
            <input type="file" id="foto_usaha" name="foto_usaha" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <span class="hf-field-help">JPG atau PNG, maksimal 2 MB.</span>
            <?php if (!empty($depot['foto_usaha'])): ?>
            <div class="mt-2">
              <img src="<?= e(APP_BASE_URL . '/' . ltrim($depot['foto_usaha'], '/')) ?>" alt="Foto usaha saat ini" class="img-thumbnail w-50">
            </div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="qris_image" class="hf-label">Ganti gambar QRIS</label>
            <input type="file" id="qris_image" name="qris_image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <span class="hf-field-help">Kosongkan jika tidak ingin mengganti QRIS.</span>
            <?php if (!empty($depot['qris_image'])): ?>
            <div class="mt-2">
              <img src="<?= e(APP_BASE_URL . '/' . ltrim($depot['qris_image'], '/')) ?>" alt="QRIS saat ini" class="img-thumbnail w-50">
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="hf-profile-section">
        <div class="hf-profile-section-head">
          <span class="hf-profile-section-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
          <div>
            <h2>Keamanan Akun</h2>
            <p>Buat password baru untuk akun depot. Kosongkan jika tidak ingin mengganti password.</p>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label for="password" class="hf-label">Password baru</label>
            <input type="password" id="password" name="password" class="hf-input" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tetap">
            <span class="hf-field-help">Minimal 8 karakter (kombinasi huruf dan angka).</span>
          </div>
          <div class="col-md-6">
            <label for="password_confirmation" class="hf-label">Konfirmasi password baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="hf-input" minlength="8" autocomplete="new-password" placeholder="Ulangi password baru">
          </div>
        </div>
      </div>

      <div class="hf-reg-actions">
        <button type="reset" class="hf-btn hf-btn-outline">Batal</button>
        <button type="submit" class="hf-btn hf-btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </section>

  <aside class="hf-card hf-profile-aside">
    <div class="hf-profile-avatar-lg" aria-hidden="true"><i class="bi bi-droplet-fill"></i></div>
    <span class="hf-eyebrow">Profil Depot</span>
    <h2 class="h5 fw-bold mb-1"><?= e($depot['nama_depot']) ?></h2>
    <p class="text-muted small mb-3"><?= e($depot['alamat']) ?></p>
    <span class="hf-badge <?= e($verifBadge['class']) ?> mb-3"><i class="bi <?= e($verifBadge['icon']) ?>" aria-hidden="true"></i> <?= e($verifBadge['text']) ?></span>
    <div class="hf-alert is-info text-start mb-0 small">
      <i class="bi bi-info-circle" aria-hidden="true"></i>
      <span>Perubahan profil tidak mengubah status verifikasi depot.</span>
    </div>
  </aside>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>