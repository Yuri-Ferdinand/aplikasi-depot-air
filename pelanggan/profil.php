<?php
require_once __DIR__ . '/../includes/init_session.php';
require_login('pelanggan');
// ================================
// TODO BACKEND — Profil pelanggan
// ================================
//
// 1. Ambil users berdasarkan session user_id untuk mengisi form.
//
// 2. Terima PUT/PATCH nama, email, no_hp, alamat, dan password baru dengan validasi CSRF.
//
// 3. Pastikan email unik, nomor WhatsApp valid, dan password baru di-hash.
//
// 4. Simpan perubahan melalui prepared statement dan kirim feedback hanya setelah berhasil.
//
// Pengujian:
//
// 5. Uji password kosong, password berubah, email duplikat, nomor invalid, dan sesi bukan pemilik.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Edit Profil';
$activeMenu = 'profil';
$layout = 'pelanggan';
include __DIR__ . '/../layouts/header.php';
?>

<section class="banner">
  <h1>Edit Profil Pelanggan</h1>
  <p>Perbarui data akun yang digunakan untuk pemesanan dan kontak pengiriman.</p>
</section>

<div class="profile-grid">
  <section class="card profile-card" aria-labelledby="profile-form-title">
    <h2 id="profile-form-title">Data Akun</h2>
    <p class="note">Kolom password boleh dikosongkan jika tidak ingin mengganti password.</p>

    <div id="customerProfileSuccess" class="profile-feedback" role="status" tabindex="-1" hidden>
      Perubahan profil berhasil disimpan.
    </div>

    <form id="customerProfileForm" class="profile-form">
      <label for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" value="Raihan Nawawi" maxlength="100" required>

      <div class="field-grid">
        <div>
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="raihan@example.com" maxlength="100" required>
        </div>
        <div>
          <label for="no_hp">Nomor WhatsApp / HP</label>
          <input type="tel" id="no_hp" name="no_hp" value="6281234567890" pattern="[0-9]{10,15}" required>
          <span class="field-help">Gunakan angka tanpa spasi atau tanda hubung.</span>
        </div>
      </div>

      <div class="field-grid">
        <div>
          <label for="password">Password baru</label>
          <input type="password" id="password" name="password" minlength="8" autocomplete="new-password">
          <span class="field-help">Minimal 8 karakter.</span>
        </div>
        <div>
          <label for="password_confirmation">Konfirmasi password baru</label>
          <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
        </div>
      </div>

      <div class="profile-actions">
        <button type="reset" class="btn-out">Batal</button>
        <button type="submit" class="btn">Simpan Perubahan</button>
      </div>
    </form>
  </section>

  <aside class="card profile-summary">
    <div class="profile-avatar" aria-hidden="true">R</div>
    <h2>Raihan Nawawi</h2>
    <p>Pelanggan HydroFlow</p>
  </aside>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
