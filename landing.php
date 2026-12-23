<?php
$pageTitle = 'Beranda';
$layout = 'landing';
include __DIR__ . '/layouts/header.php';
?>

<section class="hero">
  <div class="wrap">
    <div class="hero-copy">
      <span class="hero-eyebrow">Pengelolaan Depot Air dan Gas</span>
      <h1>Kelola pesanan dan pengiriman dalam satu tempat.</h1>
      <p>Hydro Flow membantu pelanggan, pemilik depot, dan admin mengelola layanan isi ulang galon dan gas dengan lebih teratur.</p>
      <div class="hero-actions">
        <a class="btn-pill hero-primary" href="/aplikasi-depot-air/auth/login.php">Masuk ke Aplikasi</a>
        <a class="hero-secondary" href="#info">Pelajari Fitur</a>
      </div>
    </div>

    <div class="hero-panel" aria-label="Ringkasan layanan Hydro Flow">
      <span class="hero-panel-label">Satu platform untuk seluruh layanan</span>
      <div class="hero-panel-list">
        <div>
          <b>Galon</b>
          <span>Pesanan dan riwayat</span>
        </div>
        <div>
          <b>Gas LPG</b>
          <span>Pengiriman dan status</span>
        </div>
        <div>
          <b>Dashboard</b>
          <span>Pantau operasional depot</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="dark" id="info">
  <div class="wrap">
    <div class="two">
      <div>
        <span class="section-eyebrow">Tentang Hydro Flow</span>
        <h2>Operasional depot yang lebih mudah dipantau</h2>
      </div>
      <p>Semua aktivitas penting tersaji secara terstruktur, mulai dari pemesanan pelanggan hingga perubahan status pengiriman oleh pemilik depot.</p>
    </div>

    <span class="section-eyebrow section-eyebrow-feature">Fitur Utama</span>
    <div class="cards3">
      <article class="fc">
        <span class="feature-number">01</span>
        <b>Pemesanan Terpusat</b>
        <p>Pelanggan dapat memilih layanan galon atau gas dalam satu alur pemesanan.</p>
      </article>
      <article class="fc">
        <span class="feature-number">02</span>
        <b>Status Pengiriman</b>
        <p>Pemilik depot dapat memperbarui setiap pesanan hingga proses selesai.</p>
      </article>
      <article class="fc">
        <span class="feature-number">03</span>
        <b>Riwayat Teratur</b>
        <p>Data pesanan dan pengiriman mudah ditelusuri dari dashboard.</p>
      </article>
    </div>

    <span class="section-eyebrow section-eyebrow-feature">Cara Menggunakan</span>
    <div class="steps3">
      <div><span>1</span><b>Masuk</b><p>Login atau buat akun sesuai peran Anda.</p></div>
      <div><span>2</span><b>Buat Pesanan</b><p>Pilih depot, layanan, jumlah, dan alamat pengiriman.</p></div>
      <div><span>3</span><b>Pantau Status</b><p>Ikuti proses pesanan melalui dashboard.</p></div>
    </div>

    <div class="cta">
      <div>
        <b>Mulai gunakan Hydro Flow</b>
        <p>Masuk untuk mengakses dashboard sesuai akun Anda.</p>
      </div>
      <a class="btn-pill" href="/aplikasi-depot-air/auth/login.php">Masuk Sekarang</a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/layouts/footer.php'; ?>
