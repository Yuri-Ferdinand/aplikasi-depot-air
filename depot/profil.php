<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('depot');
// ================================
// TODO BACKEND — Profil depot
// ================================
//
// 1. Ambil depots berdasarkan owner_id session user_id.
//
// 2. Validasi nama, deskripsi, alamat, nomor, jam buka/tutup, status tutup sementara, foto, dan QRIS.
//
// 3. Upload foto/QRIS dengan ekstensi JPG/PNG, batas 2 MB, nama acak, dan pencegahan path traversal.
//
// 4. Simpan perubahan melalui transaksi dan pertahankan status_verifikasi yang sudah ada.
//
// 5. Ganti nama, alamat, nomor, status, dan nilai form demo dengan data database.
//
// Pengujian:
//
// 6. Uji upload valid, tipe salah, ukuran besar, pemilik salah, dan perubahan profil dengan verifikasi tetap.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Edit Profil Depot';
$layout = 'depot';
$activeMenu = 'profil';
$extraScripts = ['/aplikasi-depot-air/assets/js/app.js'];
include __DIR__ . '/../layouts/header.php';
?>

<section class="banner-depot profile-banner mb-4">
  <div>
    <span class="profile-eyebrow">Pengaturan akun</span>
    <h1>Edit Profil Depot</h1>
    <p class="mb-0">Kelola informasi depot, kontak, jam operasional, dan media usaha.</p>
  </div>
</section>

<div class="profile-layout">
  <section class="card border-0 shadow-sm profile-card">
    <div id="depotProfileSuccess" class="alert alert-success profile-feedback" role="status" tabindex="-1">
      Perubahan profil depot berhasil disimpan.
    </div>

    <form id="depotProfileForm">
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
          <input type="text" id="nama_depot" name="nama_depot" class="form-control" value="Depot Air Segar" maxlength="100" required>
        </div>

        <div class="mb-0">
          <label for="deskripsi" class="form-label">Deskripsi</label>
          <textarea id="deskripsi" name="deskripsi" class="form-control" rows="3" maxlength="300">Depot air isi ulang dan gas LPG untuk wilayah Batam Center.</textarea>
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
          <textarea id="alamat" name="alamat" class="form-control" rows="3" required>Jl. Pelita Batam Centre Blok A2, Batam Center</textarea>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label for="no_telepon" class="form-label">Nomor telepon depot</label>
            <input type="tel" id="no_telepon" name="no_telepon" class="form-control" value="6281234567890" pattern="[0-9]{10,15}" required>
          </div>
          <div class="col-md-3">
            <label for="jam_buka" class="form-label">Jam buka</label>
            <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="07:00" required>
          </div>
          <div class="col-md-3">
            <label for="jam_tutup" class="form-label">Jam tutup</label>
            <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="17:00" required>
          </div>
        </div>

        <div class="profile-switch">
          <div>
            <strong>Tutup sementara</strong>
            <small>Nonaktifkan sementara saat depot tidak menerima pesanan.</small>
          </div>
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="tutup_sementara" name="tutup_sementara">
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
          </div>
          <div class="col-md-6">
            <label for="qris_image" class="form-label">Ganti gambar QRIS</label>
            <input type="file" id="qris_image" name="qris_image" class="form-control" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
            <div class="form-text">Kosongkan jika tidak ingin mengganti QRIS.</div>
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
    <h2>Depot Air Segar</h2>
    <p>Batam Center</p>
    <div class="profile-status"><i class="bi bi-check-circle-fill"></i> Terverifikasi</div>
    <div class="profile-sidebar-note">
      <i class="bi bi-info-circle"></i>
      Perubahan profil tidak mengubah status verifikasi depot.
    </div>
  </aside>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
