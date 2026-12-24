-- =====================================================================
-- Skema Database Lengkap HydroFlow
-- Jalankan file ini di phpMyAdmin / MySQL pada database `hydroflow`.
-- Engine: InnoDB, Charset: utf8mb4_unicode_ci
-- =====================================================================

CREATE DATABASE IF NOT EXISTS hydroflow
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hydroflow;

-- 1. Pengguna (pelanggan, pemilik depot, admin)
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(25) NOT NULL DEFAULT '',
    alamat TEXT NULL,
    role ENUM('pelanggan', 'depot', 'admin') NOT NULL DEFAULT 'pelanggan',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_aktif (role, aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Depot air & gas terdaftar
CREATE TABLE IF NOT EXISTS depots (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id INT UNSIGNED NOT NULL,
    nama_depot VARCHAR(120) NOT NULL,
    deskripsi TEXT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10, 7) NULL,
    longitude DECIMAL(10, 7) NULL,
    no_telepon VARCHAR(25) NOT NULL DEFAULT '',
    jam_operasional VARCHAR(60) NOT NULL DEFAULT '',
    foto_usaha VARCHAR(255) NOT NULL DEFAULT '',
    qris_image VARCHAR(255) NOT NULL DEFAULT '',
    status_verifikasi ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    alasan_penolakan VARCHAR(255) NULL,
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    status_operasional ENUM('buka', 'tutup', 'tidak_aktif') NOT NULL DEFAULT 'buka',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_depots_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_depots_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_depots_verifikasi (status_verifikasi),
    INDEX idx_depots_operasional (status_operasional),
    INDEX idx_depots_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Produk per depot
CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    depot_id INT UNSIGNED NOT NULL,
    jenis ENUM('galon', 'gas') NOT NULL DEFAULT 'galon',
    nama_produk VARCHAR(120) NOT NULL,
    harga INT UNSIGNED NOT NULL DEFAULT 0,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE CASCADE,
    INDEX idx_products_depot (depot_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Depot langganan pelanggan (terdaftar maupun manual/non-terdaftar)
CREATE TABLE IF NOT EXISTS depot_langganan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT UNSIGNED NOT NULL,
    nama_depot VARCHAR(120) NOT NULL,
    nomor_whatsapp VARCHAR(25) NOT NULL,
    depot_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_langganan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_langganan_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE SET NULL,
    INDEX idx_langganan_pelanggan (pelanggan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Pesanan
CREATE TABLE IF NOT EXISTS pesanan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan VARCHAR(30) NULL UNIQUE,
    pelanggan_id INT UNSIGNED NOT NULL,
    depot_id INT UNSIGNED NULL,
    nama_depot VARCHAR(120) NOT NULL,
    nomor_whatsapp_depot VARCHAR(25) NOT NULL DEFAULT '',
    nama_penerima VARCHAR(120) NOT NULL,
    nomor_whatsapp_pelanggan VARCHAR(25) NOT NULL DEFAULT '',
    alamat_pengiriman TEXT NOT NULL,
    catatan TEXT NULL,
    kurir VARCHAR(100) NULL,
    metode_pembayaran VARCHAR(40) NOT NULL DEFAULT 'COD',
    is_lunas TINYINT(1) NOT NULL DEFAULT 0,
    total INT UNSIGNED NOT NULL DEFAULT 0,
    pesan_whatsapp TEXT NULL,
    status ENUM('disiapkan', 'baru', 'diterima', 'diproses', 'dalam_perjalanan', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'disiapkan',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pesanan_depot FOREIGN KEY (depot_id) REFERENCES depots(id) ON DELETE SET NULL,
    INDEX idx_pesanan_status (status),
    INDEX idx_pesanan_depot (depot_id),
    INDEX idx_pesanan_pelanggan (pelanggan_id),
    INDEX idx_pesanan_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Rincian item pesanan
CREATE TABLE IF NOT EXISTS pesanan_item (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    jenis_produk VARCHAR(30) NOT NULL DEFAULT 'galon',
    nama_produk VARCHAR(120) NOT NULL,
    jumlah INT UNSIGNED NOT NULL DEFAULT 1,
    harga_satuan INT UNSIGNED NOT NULL DEFAULT 0,
    subtotal INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_pesanan_item_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    INDEX idx_pesanan_item_pesanan (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Riwayat perubahan status pesanan
CREATE TABLE IF NOT EXISTS pesanan_riwayat_status (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    status_lama VARCHAR(40) NULL,
    status_baru VARCHAR(40) NOT NULL,
    diubah_oleh INT UNSIGNED NULL,
    peran_pengubah VARCHAR(30) NOT NULL DEFAULT 'sistem',
    catatan VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_user FOREIGN KEY (diubah_oleh) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_riwayat_pesanan (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Pengingat stok pelanggan
CREATE TABLE IF NOT EXISTS pengingat (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT UNSIGNED NOT NULL,
    jenis ENUM('galon', 'gas', 'custom') NOT NULL DEFAULT 'galon',
    nama_item VARCHAR(100) NOT NULL DEFAULT 'Air Galon',
    jumlah INT UNSIGNED NOT NULL DEFAULT 1,
    liter INT UNSIGNED NULL,
    frekuensi_hari INT UNSIGNED NOT NULL DEFAULT 3,
    pemakaian_harian INT UNSIGNED NOT NULL DEFAULT 1,
    sisa_stok INT UNSIGNED NOT NULL DEFAULT 0,
    mode ENUM('manual', 'auto') NOT NULL DEFAULT 'manual',
    saluran_whatsapp TINYINT(1) NOT NULL DEFAULT 1,
    saluran_aplikasi TINYINT(1) NOT NULL DEFAULT 1,
    waktu_pengingat VARCHAR(40) NOT NULL DEFAULT '1 Hari',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengingat_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_pengingat_pelanggan (pelanggan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Riwayat pengiriman pengingat
CREATE TABLE IF NOT EXISTS pengingat_riwayat (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT UNSIGNED NOT NULL,
    pengingat_id INT UNSIGNED NULL,
    jenis VARCHAR(50) NOT NULL,
    saluran VARCHAR(40) NOT NULL,
    status ENUM('Terkirim', 'Gagal', 'Dijadwalkan') NOT NULL DEFAULT 'Dijadwalkan',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengingat_riwayat_user FOREIGN KEY (pelanggan_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pengingat_riwayat_ref FOREIGN KEY (pengingat_id) REFERENCES pengingat(id) ON DELETE SET NULL,
    INDEX idx_pengingat_riwayat_user (pelanggan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Log administrasi
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    aksi VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id INT UNSIGNED NOT NULL,
    detail TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_admin_logs_target (target_type, target_id),
    INDEX idx_admin_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
