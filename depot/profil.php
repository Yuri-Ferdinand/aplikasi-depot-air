<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn);
$user = $ctx['user'];
$depot = $ctx['depot'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $depot !== null) {
    $csrf = extract_csrf_token($_POST);
    $namaDepot = trim((string) ($_POST['nama_depot'] ?? ''));
    $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
    $alamat = trim((string) ($_POST['alamat'] ?? ''));
    $noTelepon = normalize_whatsapp((string) ($_POST['no_telepon'] ?? ''));
    $jamBuka = trim((string) ($_POST['jam_buka'] ?? '07:00'));
    $jamTutup = trim((string) ($_POST['jam_tutup'] ?? '17:00'));
    $tutupSementara = isset($_POST['tutup_sementara']);

    if (!verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (mb_strlen($namaDepot) < 3 || mb_strlen($namaDepot) > 100) {
        $error = 'Nama depot harus 3 sampai 100 karakter.';
    } elseif (mb_strlen($deskripsi) > 300) {
        $error = 'Deskripsi maksimal 300 karakter.';
    } elseif ($alamat === '') {
        $error = 'Alamat lengkap wajib diisi.';
    } elseif (!is_valid_whatsapp($noTelepon)) {
        $error = 'Nomor telepon depot tidak valid. Gunakan format 08... atau 628...';
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $jamBuka) || !preg_match('/^\d{2}:\d{2}$/', $jamTutup)) {
        $error = 'Format jam buka / tutup tidak valid.';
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
                // Pertahankan status_verifikasi yang sudah ada — jangan pernah diubah di sini!
                $stmt = mysqli_prepare(
                    $conn,
                    'UPDATE depots
                     SET nama_depot = ?, deskripsi = ?, alamat = ?, no_telepon = ?,
                         jam_operasional = ?, status_operasional = ?, foto_usaha = ?, qris_image = ?,
                         updated_at = NOW()
                     WHERE id = ? AND owner_id = ?'
                );
                mysqli_stmt_bind_param(
                    $stmt,
                    'ssssssssii',
                    $namaDepot,
                    $deskripsi,
                    $alamat,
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
                mysqli_commit($conn);

                // Refresh depot record
                $depot['nama_depot'] = $namaDepot;
                $depot['deskripsi'] = $deskripsi;
                $depot['alamat'] = $alamat;
                $depot['no_telepon'] = $noTelepon;
                $depot['jam_operasional'] = $jamOperasional;
                $depot['status_operasional'] = $statusOperasional;
                $depot['foto_usaha'] = $newFotoPath;
                $depot['qris_image'] = $newQrisPath;

                $success = 'Perubahan profil depot berhasil disimpan.';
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
    'disetujui' => ['class' => 'profile-status', 'icon' => 'bi-check-circle-fill', 'text' => 'Terverifikasi'],
    'ditolak' => ['class' => 'profile-status text-danger', 'icon' => 'bi-x-circle-fill', 'text' => 'Ditolak'],
    default => ['class' => 'profile-status text-warning', 'icon' => 'bi-hourglass-split', 'text' => 'Menunggu Verifikasi'],
};

$pageTitle = 'Edit Profil Depot';
$layout = 'depot';
$activeMenu = 'profil';
include __DIR__ . '/../layouts/header.php';
?>

<?= depot_status_notice($depot) ?>

<section class="banner-depot profile-banner mb-4">
  <div>
    <span class="profile-eyebrow">Pengaturan akun</span>
    <h1>Edit Profil Depot</h1>
    <p class="mb-0">Kelola informasi depot, kontak, jam operasional, dan media usaha.</p>
  </div>
</section>

<?php if ($depot !== null): ?>
<div class="profile-layout">
  <section class="card border-0 shadow-sm profile-card">
    <?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
    <div class="alert alert-success" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="post" action="profil.php" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="profile-section">
        <div class="profile-section-heading">
          <span class="profile-section-icon"><i class="bi bi-shop"></i></span>
          <div>
            <h2>Informasi Depot</h2>
            <p>Nama dan deskripsi yang ditampilkan kepada pelanggan.</p>
          </div>
        </div>

        <div class="mb-3">
          <label for="nama_depot" class="form-label">Nama depot</label>
          <input type="text" id="nama_depot" name="nama_depot" class="form-control" value="<?= e($depot['nama_depot']) ?>" maxlength="100" required>
        </div>

        <div class="mb-0">
          <label for="deskripsi" class="form-label">Deskripsi</label>
          <textarea id="deskripsi" name="deskripsi" class="form-control" rows="3" maxlength="300"><?= e($depot['deskripsi'] ?? '') ?></textarea>
          <div class="form-text">Maksimal 300 karakter.</div>
        </div>
      </div>

      <div class="profile-section">
        <div class="profile-section-heading">
          <span class="profile-section-icon"><i class="bi bi-geo-alt"></i></span>
          <div>
            <h2>Kontak &amp; Operasional</h2>
            <p>Alamat, nomor kontak, dan jam buka depot.</p>
          </div>
        </div>

        <div class="mb-3">
          <label for="alamat" class="form-label">Alamat lengkap</label>
          <textarea id="alamat" name="alamat" class="form-control" rows="3" required><?= e($depot['alamat']) ?></textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="no_telepon" class="form-label">Nomor telepon depot</label>
            <input type="tel" id="no_telepon" name="no_telepon" class="form-control" value="<?= e($depot['no_telepon']) ?>" pattern="[0-9]{10,15}" required>
          </div>
          <div class="col-md-3">
            <label for="jam_buka" class="form-label">Jam buka</label>
            <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="<?= e($jamBukaVal) ?>" required>
          </div>
          <div class="col-md-3">
            <label for="jam_tutup" class="form-label">Jam tutup</label>
            <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="<?= e($jamTutupVal) ?>" required>
          </div>
        </div>

        <div class="profile-switch">
          <div>
            <strong>Tutup sementara</strong>
            <small>Nonaktifkan sementara saat depot tidak menerima pesanan.</small>
          </div>
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="tutup_sementara" name="tutup_sementara" <?= $depot['status_operasional'] === 'tutup' ? 'checked' : '' ?>>
            <label class="visually-hidden" for="tutup_sementara">Tutup sementara</label>
          </div>
        </div>
      </div>

      <div class="profile-section">
        <div class="profile-section-heading">
          <span class="profile-section-icon"><i class="bi bi-images"></i></span>
          <div>
            <h2>Foto &amp; QRIS</h2>
            <p>Unggah gambar baru untuk mengganti media yang sudah ada.</p>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-md-6">
            <label for="foto_usaha" class="form-label">Ganti foto usaha</label>
            <input type="file" id="foto_usaha" name="foto_usaha" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <div class="form-text">JPG atau PNG, maksimal 2 MB.</div>
            <?php if (!empty($depot['foto_usaha'])): ?>
            <div class="mt-2">
              <img src="<?= e(APP_BASE_URL . '/' . ltrim($depot['foto_usaha'], '/')) ?>" alt="Foto usaha saat ini" class="img-thumbnail" style="max-height:110px;">
            </div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="qris_image" class="form-label">Ganti gambar QRIS</label>
            <input type="file" id="qris_image" name="qris_image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <div class="form-text">Kosongkan jika tidak ingin mengganti QRIS.</div>
            <?php if (!empty($depot['qris_image'])): ?>
            <div class="mt-2">
              <img src="<?= e(APP_BASE_URL . '/' . ltrim($depot['qris_image'], '/')) ?>" alt="QRIS saat ini" class="img-thumbnail" style="max-height:110px;">
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="profile-actions">
        <button type="reset" class="btn btn-outline-secondary">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </section>

  <aside class="card border-0 shadow-sm profile-card profile-sidebar">
    <div class="profile-avatar" aria-hidden="true"><i class="bi bi-droplet-fill"></i></div>
    <span class="profile-sidebar-label">Profil Depot</span>
    <h2><?= e($depot['nama_depot']) ?></h2>
    <p><?= e($depot['alamat']) ?></p>
    <div class="<?= e($verifBadge['class']) ?>"><i class="bi <?= e($verifBadge['icon']) ?>"></i> <?= e($verifBadge['text']) ?></div>
    <div class="profile-sidebar-note">
      <i class="bi bi-info-circle"></i>
      Perubahan profil tidak mengubah status verifikasi depot.
    </div>
  </aside>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
