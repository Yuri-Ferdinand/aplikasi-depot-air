-- =====================================================================
-- HydroFlow — Skema Lengkap + Data Dummy (migrasi dari hydroflow_dummy.sql)
-- Cara pakai: Impor file ini di phpMyAdmin (tab Import) atau MySQL CLI.
-- Database target: `hydroflow`
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `hydroflow`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hydroflow`;

-- 1. Pengguna (pelanggan, pemilik depot, admin)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `no_hp` VARCHAR(25) NOT NULL DEFAULT '',
    `alamat` TEXT NULL,
    `role` ENUM('pelanggan', 'depot', 'admin') NOT NULL DEFAULT 'pelanggan',
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role_aktif` (`role`, `aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Depot air & gas terdaftar
CREATE TABLE IF NOT EXISTS `depots` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT UNSIGNED NOT NULL,
    `nama_depot` VARCHAR(120) NOT NULL,
    `deskripsi` TEXT NULL,
    `alamat` TEXT NOT NULL,
    `latitude` DECIMAL(10, 7) NULL,
    `longitude` DECIMAL(10, 7) NULL,
    `no_telepon` VARCHAR(25) NOT NULL DEFAULT '',
    `jam_operasional` VARCHAR(60) NOT NULL DEFAULT '08:00 - 20:00',
    `foto_usaha` VARCHAR(255) NOT NULL DEFAULT '',
    `qris_image` VARCHAR(255) NOT NULL DEFAULT '',
    `status_verifikasi` ENUM('menunggu', 'disetujui', 'ditolak') NOT NULL DEFAULT 'menunggu',
    `alasan_penolakan` VARCHAR(255) NULL,
    `verified_by` INT UNSIGNED NULL,
    `verified_at` DATETIME NULL,
    `status_operasional` ENUM('buka', 'tutup', 'tidak_aktif') NOT NULL DEFAULT 'buka',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_depots_owner` FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_depots_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_depots_verifikasi` (`status_verifikasi`),
    INDEX `idx_depots_operasional` (`status_operasional`),
    INDEX `idx_depots_owner` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Produk per depot
CREATE TABLE IF NOT EXISTS `products` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `depot_id` INT UNSIGNED NOT NULL,
    `jenis` ENUM('galon', 'gas') NOT NULL DEFAULT 'galon',
    `nama_produk` VARCHAR(120) NOT NULL,
    `harga` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_products_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots`(`id`) ON DELETE CASCADE,
    INDEX `idx_products_depot` (`depot_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Depot langganan pelanggan
CREATE TABLE IF NOT EXISTS `depot_langganan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pelanggan_id` INT UNSIGNED NOT NULL,
    `nama_depot` VARCHAR(120) NOT NULL,
    `nomor_whatsapp` VARCHAR(25) NOT NULL,
    `depot_id` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_langganan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_langganan_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots`(`id`) ON DELETE SET NULL,
    INDEX `idx_langganan_pelanggan` (`pelanggan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Pesanan
CREATE TABLE IF NOT EXISTS `pesanan` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `kode_pesanan` VARCHAR(30) NULL UNIQUE,
    `pelanggan_id` INT UNSIGNED NOT NULL,
    `depot_id` INT UNSIGNED NULL,
    `nama_depot` VARCHAR(120) NOT NULL,
    `nomor_whatsapp_depot` VARCHAR(25) NOT NULL DEFAULT '',
    `nama_penerima` VARCHAR(120) NOT NULL,
    `nomor_whatsapp_pelanggan` VARCHAR(25) NOT NULL DEFAULT '',
    `alamat_pengiriman` TEXT NOT NULL,
    `catatan` TEXT NULL,
    `kurir` VARCHAR(100) NULL,
    `metode_pembayaran` VARCHAR(40) NOT NULL DEFAULT 'COD',
    `is_lunas` TINYINT(1) NOT NULL DEFAULT 0,
    `total` INT UNSIGNED NOT NULL DEFAULT 0,
    `pesan_whatsapp` TEXT NULL,
    `status` ENUM('disiapkan', 'baru', 'diterima', 'diproses', 'dalam_perjalanan', 'dikirim', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'disiapkan',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pesanan_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots`(`id`) ON DELETE SET NULL,
    INDEX `idx_pesanan_status` (`status`),
    INDEX `idx_pesanan_depot` (`depot_id`),
    INDEX `idx_pesanan_pelanggan` (`pelanggan_id`),
    INDEX `idx_pesanan_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Rincian item pesanan
CREATE TABLE IF NOT EXISTS `pesanan_item` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pesanan_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `jenis_produk` VARCHAR(30) NOT NULL DEFAULT 'galon',
    `nama_produk` VARCHAR(120) NOT NULL,
    `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
    `harga_satuan` INT UNSIGNED NOT NULL DEFAULT 0,
    `subtotal` INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT `fk_pesanan_item_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan`(`id`) ON DELETE CASCADE,
    INDEX `idx_pesanan_item_pesanan` (`pesanan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Riwayat perubahan status pesanan
CREATE TABLE IF NOT EXISTS `pesanan_riwayat_status` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pesanan_id` INT UNSIGNED NOT NULL,
    `status_lama` VARCHAR(40) NULL,
    `status_baru` VARCHAR(40) NOT NULL,
    `diubah_oleh` INT UNSIGNED NULL,
    `peran_pengubah` VARCHAR(30) NOT NULL DEFAULT 'sistem',
    `catatan` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_riwayat_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`diubah_oleh`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_riwayat_pesanan` (`pesanan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Pengingat stok pelanggan
CREATE TABLE IF NOT EXISTS `pengingat` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pelanggan_id` INT UNSIGNED NOT NULL,
    `jenis` ENUM('galon', 'gas', 'custom') NOT NULL DEFAULT 'galon',
    `nama_item` VARCHAR(100) NOT NULL DEFAULT 'Air Galon',
    `jumlah` INT UNSIGNED NOT NULL DEFAULT 1,
    `liter` INT UNSIGNED NULL,
    `frekuensi_hari` INT UNSIGNED NOT NULL DEFAULT 3,
    `pemakaian_harian` INT UNSIGNED NOT NULL DEFAULT 1,
    `sisa_stok` INT UNSIGNED NOT NULL DEFAULT 0,
    `mode` ENUM('manual', 'auto') NOT NULL DEFAULT 'manual',
    `saluran_whatsapp` TINYINT(1) NOT NULL DEFAULT 1,
    `saluran_aplikasi` TINYINT(1) NOT NULL DEFAULT 1,
    `waktu_pengingat` VARCHAR(40) NOT NULL DEFAULT '1 Hari',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pengingat_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_pengingat_pelanggan` (`pelanggan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Riwayat pengiriman pengingat
CREATE TABLE IF NOT EXISTS `pengingat_riwayat` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `pelanggan_id` INT UNSIGNED NOT NULL,
    `pengingat_id` INT UNSIGNED NULL,
    `jenis` VARCHAR(50) NOT NULL,
    `saluran` VARCHAR(40) NOT NULL,
    `status` ENUM('Terkirim', 'Gagal', 'Dijadwalkan') NOT NULL DEFAULT 'Dijadwalkan',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pengingat_riwayat_user` FOREIGN KEY (`pelanggan_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pengingat_riwayat_ref` FOREIGN KEY (`pengingat_id`) REFERENCES `pengingat`(`id`) ON DELETE SET NULL,
    INDEX `idx_pengingat_riwayat_user` (`pelanggan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Log administrasi
CREATE TABLE IF NOT EXISTS `admin_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT UNSIGNED NOT NULL,
    `aksi` VARCHAR(100) NOT NULL,
    `target_type` VARCHAR(50) NOT NULL,
    `target_id` INT UNSIGNED NOT NULL,
    `detail` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_admin_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
    INDEX `idx_admin_logs_target` (`target_type`, `target_id`),
    INDEX `idx_admin_logs_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sinkronisasi kolom tambahan jika tabel lama sudah ada sebelumnya (MariaDB 10.2+)
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `alamat` TEXT NULL AFTER `no_hp`,
    ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

ALTER TABLE `depots`
    MODIFY COLUMN `latitude` DECIMAL(10, 7) NULL,
    MODIFY COLUMN `longitude` DECIMAL(10, 7) NULL,
    ADD COLUMN IF NOT EXISTS `jam_operasional` VARCHAR(60) NOT NULL DEFAULT '08:00 - 20:00' AFTER `no_telepon`,
    ADD COLUMN IF NOT EXISTS `qris_image` VARCHAR(255) NOT NULL DEFAULT '' AFTER `foto_usaha`,
    ADD COLUMN IF NOT EXISTS `alasan_penolakan` VARCHAR(255) NULL AFTER `status_verifikasi`,
    ADD COLUMN IF NOT EXISTS `verified_by` INT UNSIGNED NULL AFTER `alasan_penolakan`,
    ADD COLUMN IF NOT EXISTS `verified_at` DATETIME NULL AFTER `verified_by`,
    ADD COLUMN IF NOT EXISTS `status_operasional` ENUM('buka', 'tutup', 'tidak_aktif') NOT NULL DEFAULT 'buka' AFTER `verified_at`,
    ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `is_available` TINYINT(1) NOT NULL DEFAULT 1 AFTER `harga`,
    ADD COLUMN IF NOT EXISTS `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `is_available`;

-- Perbaiki baris lama depots yang status_verifikasinya kosong ''
UPDATE `depots` SET `status_verifikasi` = 'disetujui', `verified_by` = COALESCE(`verified_by`, 1), `verified_at` = COALESCE(`verified_at`, `approved_at`) WHERE `status_verifikasi` = '' AND `approved_at` IS NOT NULL;
UPDATE `depots` SET `status_verifikasi` = 'menunggu' WHERE `status_verifikasi` = '' AND `approved_at` IS NULL;

-- =====================================================================
-- DATA DUMMY DARI hydroflow_dummy.sql (dipertahankan hash password aslinya)
-- =====================================================================

INSERT IGNORE INTO `users` (`id`, `nama`, `email`, `password`, `no_hp`, `alamat`, `role`, `aktif`, `created_at`) VALUES
(1,  'Admin HydroFlow',    'admin@hydroflow.test',       '$2y$12$ZjpihJbfd8o.9sok1ISoKOMZv1pEjrHkiYhzEXADFVOtcFzd2BzQG', '6281200000000', 'Batam Centre, Kepulauan Riau', 'admin',     1, '2026-12-10 10:53:56'),
(11, 'Budi Santoso',       'budi@hydroflow.test',        '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000001', 'Jl. Melati No. 12, Batam Kota', 'pelanggan', 1, '2026-12-10 02:15:00'),
(12, 'Siti Aminah',        'siti@hydroflow.test',        '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000002', 'Perum Bukit Indah Blok C4',     'pelanggan', 1, '2026-12-11 03:15:00'),
(13, 'Andi Pratama',       'andi@hydroflow.test',        '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000003', 'Jl. Pelita Raya No. 7',         'pelanggan', 1, '2026-12-11 04:15:00'),
(14, 'Dewi Lestari',       'dewi@hydroflow.test',        '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000004', 'Ruko Nagoya Mansion Lt. 2',     'pelanggan', 1, '2026-12-12 05:15:00'),
(15, 'Rizky Ramadhan',     'rizky@hydroflow.test',       '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000005', 'Perum Citra Indah Blok B12',    'pelanggan', 1, '2026-12-12 06:15:00'),
(16, 'Depot Tirta Jaya',   'tirtajaya@hydroflow.test',   '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000006', 'Perumahan Baloi Impian Blok B2 No. 14, Batam Kota', 'depot', 1, '2026-12-13 07:15:00'),
(17, 'Depot Air Segar',    'airsegar@hydroflow.test',    '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000007', 'Jl. Kenanga No. 5, Jakarta',   'depot', 1, '2026-12-13 08:15:00'),
(18, 'Depot Banyu Bening', 'banyubening@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000008', 'Jl. Mawar No. 22, Jakarta',    'depot', 1, '2026-12-14 09:15:00'),
(19, 'Depot Sumber Sehat', 'sumbersehat@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000009', 'Jl. Anggrek No. 8, Jakarta',   'depot', 1, '2026-12-14 10:15:00'),
(20, 'Depot Mata Air',     'mataair@hydroflow.test',     '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000010', 'Jl. Cempaka No. 15, Jakarta',  'depot', 1, '2026-12-15 11:15:00');

INSERT IGNORE INTO `depots`
(`id`, `owner_id`, `nama_depot`, `deskripsi`, `alamat`, `latitude`, `longitude`, `no_telepon`, `jam_operasional`, `foto_usaha`, `qris_image`, `status_verifikasi`, `alasan_penolakan`, `verified_by`, `verified_at`, `status_operasional`, `created_at`) VALUES
(8,  16, 'Depot Tirta Jaya',   'Menyediakan isi ulang air galon dan antar ke rumah',  'Perumahan Baloi Impian Blok B2 No. 14, Kel. Baloi Permai, Kec. Batam Kota, Kota Batam, Kepulauan Riau 29432', -6.1754000, 106.8272000, '6281200000006', '07:00 - 20:00', '', '', 'disetujui', NULL, 1, '2026-12-16 09:00:00', 'buka',  '2026-12-15 02:00:00'),
(9,  17, 'Depot Air Segar',    'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Kenanga No. 5, Jakarta',  -6.1862000, 106.8340000, '6281200000007', '08:00 - 20:00', '', '', 'disetujui', NULL, 1, '2026-12-16 10:00:00', 'buka',  '2026-12-15 03:00:00'),
(10, 18, 'Depot Banyu Bening', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Mawar No. 22, Jakarta',   -6.1935000, 106.8219000, '6281200000008', '08:00 - 19:00', '', '', 'disetujui', NULL, 1, '2026-12-16 11:00:00', 'buka',  '2026-12-15 04:00:00'),
(11, 19, 'Depot Sumber Sehat', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Anggrek No. 8, Jakarta',  -6.2001000, 106.8451000, '6281200000009', '08:00 - 18:00', '', '', 'disetujui', NULL, 1, '2026-12-16 12:00:00', 'tutup', '2026-12-15 05:00:00'),
(12, 20, 'Depot Mata Air',     'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Cempaka No. 15, Jakarta', -6.1689000, 106.8456000, '6281200000010', '08:00 - 20:00', '', '', 'menunggu',  NULL, NULL, NULL,                 'buka',  '2026-12-15 06:00:00');

-- Produk awal untuk depot dummy
INSERT IGNORE INTO `products` (`id`, `depot_id`, `jenis`, `nama_produk`, `harga`, `is_available`) VALUES
(1,  8,  'galon', 'Aqua (19L)',              18000, 1),
(2,  8,  'galon', 'Isi Ulang Air 19L',        6000, 1),
(3,  8,  'gas',   'Gas Melon 3 kg (Subsidi)', 22000, 1),
(4,  9,  'galon', 'Aqua (19L)',              18000, 1),
(5,  9,  'galon', 'Le Minerale (19L)',       18000, 1),
(6,  9,  'gas',   'Gas Melon 3 kg (Subsidi)', 22000, 1),
(7,  10, 'galon', 'Isi Ulang Air 19L',        6000, 1),
(8,  10, 'gas',   'Bright Gas 12 kg',       200000, 1),
(9,  11, 'galon', 'Aqua (19L)',              19000, 1),
(10, 12, 'galon', 'Isi Ulang Air 19L',        5000, 1);

-- Contoh depot langganan untuk Budi Santoso
INSERT IGNORE INTO `depot_langganan` (`id`, `pelanggan_id`, `nama_depot`, `nomor_whatsapp`, `depot_id`) VALUES
(1, 11, 'Depot Tirta Jaya', '6281200000006', 8);

-- Contoh pesanan untuk pengujian dashboard admin, depot, dan pelanggan
INSERT IGNORE INTO `pesanan`
(`id`, `kode_pesanan`, `pelanggan_id`, `depot_id`, `nama_depot`, `nomor_whatsapp_depot`, `nama_penerima`, `nomor_whatsapp_pelanggan`, `alamat_pengiriman`, `catatan`, `kurir`, `metode_pembayaran`, `is_lunas`, `total`, `status`, `created_at`) VALUES
(1, 'WP-00001', 11, 8, 'Depot Tirta Jaya', '6281200000006', 'Budi Santoso', '6281200000001', 'Jl. Melati No. 12, Batam Kota', 'Rumah pagar hijau', 'Andi', 'COD',  1, 58000, 'selesai',          '2026-12-20 09:15:00'),
(2, 'WP-00002', 12, 8, 'Depot Tirta Jaya', '6281200000006', 'Siti Aminah',  '6281200000002', 'Perum Bukit Indah Blok C4',     'Depan pos satpam',  NULL,   'QRIS', 0, 36000, 'diproses',         '2026-12-22 14:30:00'),
(3, 'WP-00003', 13, 9, 'Depot Air Segar',  '6281200000007', 'Andi Pratama', '6281200000003', 'Jl. Pelita Raya No. 7',         NULL,                NULL,   'COD',  0, 40000, 'baru',             '2026-12-23 08:10:00');

INSERT IGNORE INTO `pesanan_item` (`id`, `pesanan_id`, `product_id`, `jenis_produk`, `nama_produk`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 1, 'galon', 'Aqua (19L)',               2, 18000, 36000),
(2, 1, 3, 'gas',   'Gas Melon 3 kg (Subsidi)', 1, 22000, 22000),
(3, 2, 1, 'galon', 'Aqua (19L)',               2, 18000, 36000),
(4, 3, 4, 'galon', 'Aqua (19L)',               1, 18000, 18000),
(5, 3, 6, 'gas',   'Gas Melon 3 kg (Subsidi)', 1, 22000, 22000);

INSERT IGNORE INTO `pesanan_riwayat_status` (`id`, `pesanan_id`, `status_lama`, `status_baru`, `diubah_oleh`, `peran_pengubah`, `catatan`, `created_at`) VALUES
(1, 1, NULL,       'selesai',  16, 'depot',     'Pesanan telah diterima pelanggan', '2026-12-20 10:00:00'),
(2, 2, 'baru',     'diproses', 16, 'depot',     'Sedang disiapkan oleh depot',      '2026-12-22 14:40:00'),
(3, 3, NULL,       'baru',     13, 'pelanggan', 'Pesanan baru masuk',               '2026-12-23 08:10:00');

COMMIT;
