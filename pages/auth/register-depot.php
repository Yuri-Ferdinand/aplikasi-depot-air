<?php
$pageTitle = 'Registrasi Depot';
$pageStylesheets = [
    'css/register-depot.css',
    'css/register-depot-2.css',
    'css/register-depot-3.css',
];
$useJakartaFont = true;
include __DIR__ . '/../../includes/header-auth.php';
?>
    <h1 class="page-title">Halaman Registrasi Pemilik Depot</h1>

    <div class="card-container">
        <aside class="sidebar-section">
            <div class="water-icon-badge" aria-hidden="true">
                <svg width="22" height="26" viewBox="0 0 24 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2.5C12 2.5 4 12.8 4 19.2C4 23.6 7.6 27.2 12 27.2C16.4 27.2 20 23.6 20 19.2C20 12.8 12 2.5 12 2.5Z" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>

            <h2 class="sidebar-title">Daftarkan depot<br>Anda</h2>
            <p class="sidebar-desc">Lengkapi data umum, lokasi, dan operasional depot untuk menjadi pemilik depot di Hydro Flow.</p>

            <nav class="steps-nav" aria-label="Tahap registrasi depot">
                <div class="step-card active" data-depot-indicator="1" aria-current="step">
                    <span class="step-circle active">1</span>
                    <span class="step-info">
                        <span class="step-name">Informasi Depot</span>
                        <span class="step-sub">Nama &amp; deskripsi depot</span>
                    </span>
                </div>
                <div class="step-card" data-depot-indicator="2">
                    <span class="step-circle">2</span>
                    <span class="step-info">
                        <span class="step-name">Lokasi</span>
                        <span class="step-sub">Alamat &amp; titik peta</span>
                    </span>
                </div>
                <div class="step-card" data-depot-indicator="3">
                    <span class="step-circle">3</span>
                    <span class="step-info">
                        <span class="step-name">Operasional &amp; Harga</span>
                        <span class="step-sub">Jam buka &amp; harga produk</span>
                    </span>
                </div>
            </nav>

            <div class="important-box">
                <span class="important-title">Penting</span>
                <p class="important-desc">Ini hanya pratinjau tampilan. Data depot tidak dikirim atau disimpan.</p>
            </div>
        </aside>

        <form class="form-section depot-form" id="depotWizard" onsubmit="return false;">
            <section data-depot-step="1" aria-labelledby="step-title-1">
                <div class="form-header">
                    <h2 class="form-title" id="step-title-1" tabindex="-1">Informasi Depot</h2>
                    <p class="form-subtitle">Lengkapi nama dan deskripsi depot Anda untuk memulai registrasi.</p>
                </div>

                <div class="form-group">
                    <label for="nama_depot">Nama depot</label>
                    <input type="text" id="nama_depot" name="nama_depot" class="form-control" placeholder="mis. Depot Air Tirta Jaya">
                    <span class="helper-text">Nama yang tampil di pencarian depot</span>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-control textarea-deskripsi" maxlength="300" placeholder="Ceritakan layanan, area antar, dan keunggulan depot Anda"></textarea>
                    <div class="char-count-row">
                        <span class="helper-text">Maksimal 300 karakter</span>
                        <span id="char-counter" class="char-counter" aria-live="polite">0 / 300</span>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="login.php" class="btn-cancel">Batal</a>
                    <button type="button" class="btn-next" data-depot-next>Lanjut</button>
                </div>
            </section>

            <section data-depot-step="2" aria-labelledby="step-title-2" hidden>
                <div class="form-header">
                    <h2 class="form-title" id="step-title-2" tabindex="-1">Lokasi Depot</h2>
                    <p class="form-subtitle">Tentukan alamat lengkap depot agar pelanggan lebih mudah menemukannya.</p>
                </div>

                <div class="form-row">
                    <div class="form-group flex-1">
                        <label for="provinsi">Provinsi</label>
                        <input type="text" id="provinsi" name="provinsi" class="form-control">
                    </div>
                    <div class="form-group flex-1">
                        <label for="kota">Kota / Kabupaten</label>
                        <input type="text" id="kota" name="kota" class="form-control">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group flex-1">
                        <label for="kecamatan">Kecamatan</label>
                        <input type="text" id="kecamatan" name="kecamatan" class="form-control">
                    </div>
                    <div class="form-group flex-1">
                        <label for="kelurahan">Kelurahan</label>
                        <input type="text" id="kelurahan" name="kelurahan" class="form-control">
                    </div>
                </div>

                <div class="form-row align-start">
                    <div class="form-group rtrw-col">
                        <label for="rtrw">RT / RW</label>
                        <input type="text" id="rtrw" name="rtrw" class="form-control" placeholder="003 / 005">
                    </div>
                    <div class="form-group flex-1">
                        <label for="alamat_detail">Alamat detail depot</label>
                        <textarea id="alamat_detail" name="alamat_detail" class="form-control textarea-detail" placeholder="Nama jalan, nomor bangunan / toko, patokan lokasi"></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" data-depot-prev>Kembali</button>
                    <button type="button" class="btn-next" data-depot-next>Lanjut</button>
                </div>
            </section>

            <section data-depot-step="3" aria-labelledby="step-title-3" hidden>
                <div class="form-header">
                    <h2 class="form-title" id="step-title-3" tabindex="-1">Operasional &amp; Harga</h2>
                    <p class="form-subtitle">Atur jam operasional dan harga produk depot Anda.</p>
                </div>

                <div class="schedule-section">
                    <span class="section-label">Jam Operasional</span>
                    <div class="schedule-toggle-group" role="group" aria-label="Pilihan jadwal operasional">
                        <button type="button" class="btn-toggle-schedule active" data-schedule="semua">
                            <span class="check-circle-icon" aria-hidden="true">✓</span> Semua hari
                        </button>
                        <button type="button" class="btn-toggle-schedule" data-schedule="hari">Atur per hari</button>
                    </div>

                    <div class="form-row">
                        <div class="form-group flex-1">
                            <label for="jam_buka">Jam buka</label>
                            <input type="time" id="jam_buka" name="jam_buka" class="form-control" value="08:00">
                        </div>
                        <div class="form-group flex-1">
                            <label for="jam_tutup">Jam tutup</label>
                            <input type="time" id="jam_tutup" name="jam_tutup" class="form-control" value="20:00">
                        </div>
                    </div>
                    <span class="helper-text schedule-note">Berlaku untuk Senin sampai Minggu</span>
                </div>

                <div class="pricing-section">
                    <h3 class="section-subtitle">Harga Produk</h3>
                    <div class="form-row">
                        <div class="form-group flex-1">
                            <label for="harga_galon">Harga galon</label>
                            <div class="price-box">
                                <span aria-hidden="true">Rp</span>
                                <input type="number" id="harga_galon" name="harga_galon" class="price-input" min="0" value="5000">
                                <span class="price-unit">/ Galon</span>
                            </div>
                            <span class="helper-text">Harga per galon isi ulang</span>
                        </div>
                        <div class="form-group flex-1">
                            <label for="harga_gas">Harga gas</label>
                            <div class="price-box">
                                <span aria-hidden="true">Rp</span>
                                <input type="number" id="harga_gas" name="harga_gas" class="price-input" min="0" value="22000">
                                <span class="price-unit">/ Gas</span>
                            </div>
                            <span class="helper-text">Harga per tabung gas</span>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" data-depot-prev>Kembali</button>
                    <button type="button" class="btn-submit-depot">Daftar sebagai Pemilik Depot</button>
                </div>
            </section>
        </form>
    </div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>