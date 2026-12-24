<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/init_session.php';

$pageTitle = 'Beranda';
$layout = 'landing';
include __DIR__ . '/layouts/header.php';
?>

<section class="hf-hero">
  <div class="hf-landing-wrap">
    <h1>HYDRO FLOW</h1>
    <p>Aplikasi pengelolaan depot air yang memudahkan pelanggan, pemilik depot, dan admin memantau pesanan galon &amp; gas dalam satu tempat.</p>
    <div class="hf-hero-actions">
      <a class="hf-btn hf-btn-white" href="<?= htmlspecialchars(APP_BASE_URL . '/auth/login.php', ENT_QUOTES, 'UTF-8') ?>">
        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Login Sekarang
      </a>
      <a class="hf-btn hf-btn-outline-primary" href="<?= htmlspecialchars(APP_BASE_URL . '/auth/daftar.php', ENT_QUOTES, 'UTF-8') ?>">
        Daftar Pelanggan
      </a>
    </div>
  </div>
</section>

<section class="hf-landing-section" id="info">
  <div class="hf-landing-wrap">
    <div class="hf-landing-two">
      <div>
        <span class="hf-landing-eyebrow">Informasi</span>
        <h2>Kelola depot air lebih mudah</h2>
      </div>
      <p>Hydro Flow membantu admin, pemilik depot, dan pelanggan mengelola layanan galon air isi ulang dan gas 3 kg di satu tempat. Pesanan, pengiriman, dan riwayat tersimpan rapi tanpa pencatatan manual.</p>
    </div>

    <span class="hf-landing-eyebrow" id="fitur">Fitur Utama</span>
    <div class="hf-landing-grid3">
      <div class="hf-feature-card">
        <span>01</span>
        <b>Monitoring Galon &amp; Gas</b>
        <p>Pantau persediaan galon air dan gas dengan pengingat rutin dari satu dashboard.</p>
      </div>
      <div class="hf-feature-card">
        <span>02</span>
        <b>Status Pesanan</b>
        <p>Lihat pesanan yang berjalan, sedang dikirim, hingga selesai secara transparan.</p>
      </div>
      <div class="hf-feature-card">
        <span>03</span>
        <b>Riwayat Pengiriman</b>
        <p>Semua transaksi tersimpan rapi, mudah dicari, dan dapat diperiksa kapan saja.</p>
      </div>
    </div>

    <span class="hf-landing-eyebrow">Cara Menggunakan</span>
    <div class="hf-landing-grid3">
      <div class="hf-step-card">
        <b>1. Masuk</b>
        <p>Login menggunakan akun Anda, atau daftar akun pelanggan maupun pemilik depot.</p>
      </div>
      <div class="hf-step-card">
        <b>2. Pesan</b>
        <p>Pilih depot langganan atau terdekat, lalu tentukan galon air atau gas 3 kg.</p>
      </div>
      <div class="hf-step-card">
        <b>3. Pantau</b>
        <p>Ikuti status pengiriman hingga pesanan tiba di alamat Anda.</p>
      </div>
    </div>

    <div class="hf-landing-cta">
      <div>
        <b>Siap mulai bersama Hydro Flow?</b>
        <p class="text-muted mb-0 small">Masuk ke dashboard Anda atau daftarkan depot air Anda hari ini.</p>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="hf-btn hf-btn-outline" href="<?= htmlspecialchars(APP_BASE_URL . '/auth/register-depot.php', ENT_QUOTES, 'UTF-8') ?>">Daftar Depot</a>
        <a class="hf-btn hf-btn-primary" href="<?= htmlspecialchars(APP_BASE_URL . '/auth/login.php', ENT_QUOTES, 'UTF-8') ?>">Login Sekarang</a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/layouts/footer.php'; ?>
