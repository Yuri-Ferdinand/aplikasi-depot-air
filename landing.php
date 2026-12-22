<?php
// ================================
// TODO BACKEND — Halaman beranda
// ================================
//
// 1. Tambahkan data publik yang benar-benar dinamis hanya jika dibutuhkan.
//
// 2. Pastikan pencarian dan login mengarah ke endpoint serta halaman autentikasi yang benar.
//
// 3. Hindari menampilkan angka, jumlah depot, atau status yang belum berasal dari database.
//
// Pengujian:
//
// 4. Uji halaman publik tanpa session dan pastikan tautan login tetap benar.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$pageTitle = 'Beranda';
$layout = 'landing';
include __DIR__ . '/layouts/header.php';
?>

<section class="hero">
  <div class="wrap">
    <h1>HYDRO FLOW</h1>
    <p>Aplikasi pengelolaan depot air yang berfungsi untuk memudahkan pengguna dalam monitoring galon &amp; gas.</p>
  </div>
</section>

<section class="dark" id="info">
  <div class="wrap">
    <div class="two">
      <div>
        <small>INFORMATION</small>
        <h2>Kelola depot air lebih mudah</h2>
      </div>
      <p>HydroFlow membantu admin, pemilik depot, dan pelanggan mengelola layanan galon air isi ulang dan gas 3 kg di satu tempat. Pesanan, pengiriman, dan riwayat tidak lagi dicatat manual.</p>
    </div>

    <small>FITUR</small>
    <div class="cards3">
      <div class="fc"><span>01</span><b>Monitoring Galon &amp; Gas</b><p>Pantau persediaan galon air dan gas dari satu dashboard.</p></div>
      <div class="fc"><span>02</span><b>Status Pesanan</b><p>Lihat pesanan yang berjalan, dikirim, dan selesai.</p></div>
      <div class="fc"><span>03</span><b>Riwayat Pengiriman</b><p>Semua pesanan tersimpan rapi dan mudah dicari.</p></div>
    </div>

    <small>CARA MENGGUNAKAN</small>
    <div class="steps3">
      <div><b>1. Masuk</b><p>Login, atau daftar akun jika belum punya.</p></div>
      <div><b>2. Pesan</b><p>Pilih galon air atau gas 3 kg.</p></div>
      <div><b>3. Pantau</b><p>Ikuti status pengiriman sampai pesanan tiba.</p></div>
    </div>

    <div class="cta">
      <b>Siap mulai?</b>
      <a class="btn-pill" href="/aplikasi-depot-air/auth/login.php">Login Sekarang</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/layouts/footer.php'; ?>
