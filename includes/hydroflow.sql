-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 28, 2026 at 01:42 PM
-- Server version: 8.0.30
-- PHP Version: 8.5.8

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hydroflow`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int UNSIGNED NOT NULL,
  `admin_id` int UNSIGNED NOT NULL,
  `aksi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int UNSIGNED NOT NULL,
  `detail` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`id`, `admin_id`, `aksi`, `target_type`, `target_id`, `detail`, `created_at`) VALUES
(1, 1, 'approve_depot', 'depot', 13, 'Status verifikasi anjay depot diubah dari \"menunggu\" menjadi \"disetujui\"', '2026-12-24 15:01:46'),
(2, 1, 'reject_depot', 'depot', 12, 'Status verifikasi Depot Mata Air diubah dari \"menunggu\" menjadi \"ditolak\"', '2026-12-24 15:01:52'),
(3, 1, 'approve_depot', 'depot', 14, 'Status verifikasi depot jaya diubah dari \"menunggu\" menjadi \"disetujui\"', '2026-12-24 17:30:14'),
(4, 1, 'approve_depot', 'depot', 15, 'Status verifikasi depot nanda diubah dari \"menunggu\" menjadi \"disetujui\"', '2026-12-24 20:34:36'),
(5, 1, 'reject_depot', 'depot', 15, 'Status verifikasi depot nanda diubah dari \"disetujui\" menjadi \"ditolak\" (Alasan: malas)', '2026-12-24 20:35:45'),
(6, 1, 'approve_depot', 'depot', 15, 'Status verifikasi depot nanda diubah dari \"ditolak\" menjadi \"disetujui\"', '2026-12-24 21:11:32'),
(7, 1, 'reset_password_user', 'user', 27, 'Password akun Zhafif Farhan Putra (putra.818@gmail.com) direset oleh admin.', '2026-12-28 20:23:21');

-- --------------------------------------------------------

--
-- Table structure for table `depots`
--

CREATE TABLE `depots` (
  `id` int UNSIGNED NOT NULL,
  `owner_id` int UNSIGNED NOT NULL,
  `nama_depot` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `no_telepon` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jam_operasional` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '08:00 - 20:00',
  `foto_usaha` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qris_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_verifikasi` enum('menunggu','disetujui','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `alasan_penolakan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_by` int UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `status_operasional` enum('buka','tutup','tidak_aktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'buka',
  `catatan_admin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `depots`
--

INSERT INTO `depots` (`id`, `owner_id`, `nama_depot`, `deskripsi`, `alamat`, `latitude`, `longitude`, `no_telepon`, `jam_operasional`, `foto_usaha`, `qris_image`, `status_verifikasi`, `alasan_penolakan`, `verified_by`, `verified_at`, `status_operasional`, `catatan_admin`, `approved_at`, `created_at`, `updated_at`) VALUES
(8, 16, 'Depot Tirta Jaya', 'Menyediakan isi ulang air galon dan antar ke rumah', 'Perumahan Baloi Impian Blok B2 No. 14, Kel. Baloi Permai, Kec. Batam Kota, Kota Batam, Kepulauan Riau 29432', -6.1754000, 106.8272000, '6281200000006', '08:00 - 20:00', '', NULL, 'disetujui', NULL, NULL, NULL, 'buka', NULL, '2026-12-16 09:00:00', '2026-12-15 02:00:00', '2026-12-23 10:14:46'),
(9, 17, 'Depot Air Segar', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Kenanga No. 5, Jakarta', -6.1862000, 106.8340000, '6281200000007', '08:00 - 20:00', '', NULL, 'disetujui', NULL, 1, '2026-12-16 10:00:00', 'buka', NULL, '2026-12-16 10:00:00', '2026-12-15 03:00:00', '2026-12-23 10:14:47'),
(10, 18, 'Depot Banyu Bening', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Mawar No. 22, Jakarta', -6.1935000, 106.8219000, '6281200000008', '08:00 - 20:00', '', NULL, 'disetujui', NULL, 1, '2026-12-16 11:00:00', 'buka', NULL, '2026-12-16 11:00:00', '2026-12-15 04:00:00', '2026-12-23 10:14:47'),
(11, 19, 'Depot Sumber Sehat', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Anggrek No. 8, Jakarta', -6.2001000, 106.8451000, '6281200000009', '08:00 - 20:00', '', NULL, 'disetujui', NULL, 1, '2026-12-16 12:00:00', 'buka', NULL, '2026-12-16 12:00:00', '2026-12-15 05:00:00', '2026-12-23 10:14:47'),
(12, 20, 'Depot Mata Air', 'Menyediakan isi ulang air galon dan antar ke rumah.', 'Jl. Cempaka No. 15, Jakarta', -6.1689000, 106.8456000, '6281200000010', '08:00 - 20:00', '', NULL, 'ditolak', NULL, 1, '2026-12-24 15:01:52', 'buka', NULL, NULL, '2026-12-15 06:00:00', '2026-12-24 15:01:52'),
(13, 22, 'anjay depot', '', 'jalan asal jadi, 001, lubuk minturun, koto tangah, padang, sumatera barat', NULL, NULL, '628123452342', '08:00 - 20:00', 'assets/uploads/depots/ac82a1c2628ac10f32b593c2038f1ed9.jpg', '', 'disetujui', NULL, 1, '2026-12-24 15:01:46', 'buka', NULL, NULL, '2026-12-24 07:58:43', '2026-12-24 15:06:43'),
(14, 27, 'depot jaya', '', 'Bengkong Sadai Blok D3 No 15, Kepulauan Riau, Kota Batam, 04, Sadai, Bengkong, KOTA BATAM, Kepulauan Riau', NULL, NULL, '6281268971668', '08:00 - 20:00', '', NULL, 'disetujui', NULL, 1, '2026-12-24 17:30:14', 'buka', NULL, NULL, '2026-12-24 10:29:22', '2026-12-24 17:30:14'),
(15, 29, 'depot nanda', 'apa aja kek', 'Bengkong Sadai Blok D3 No 15, Kepulauan Riau, Kota Batam, 04, Sepanjang Jaya, Bengkong, KOTA BATAM, Kepulauan Riau', NULL, NULL, '6281276896668', '08:00 - 20:00', 'assets/uploads/depots/800d999113b94cb191a36dd6a0826d7a.jpg', 'assets/uploads/qris/ec899106710dcfb1bb0464c6632321b7.jpg', 'disetujui', NULL, 1, '2026-12-24 21:11:32', 'buka', NULL, NULL, '2026-12-24 13:28:21', '2026-12-27 13:42:11');

-- --------------------------------------------------------

--
-- Table structure for table `depot_langganan`
--

CREATE TABLE `depot_langganan` (
  `id` int UNSIGNED NOT NULL,
  `pelanggan_id` int UNSIGNED NOT NULL,
  `nama_depot` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_whatsapp` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `depot_id` int UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `depot_langganan`
--

INSERT INTO `depot_langganan` (`id`, `pelanggan_id`, `nama_depot`, `nomor_whatsapp`, `depot_id`, `created_at`, `updated_at`) VALUES
(1, 11, 'Depot Tirta Jaya', '6281200000006', 8, '2026-12-23 10:14:47', '2026-12-23 10:14:47'),
(2, 21, 'asd', '6281231313123', NULL, '2026-12-23 11:43:16', '2026-12-23 11:43:16'),
(3, 28, 'depot nanda', '6281276896668', 15, '2026-12-24 20:57:41', '2026-12-27 13:43:57');

-- --------------------------------------------------------

--
-- Table structure for table `pengingat`
--

CREATE TABLE `pengingat` (
  `id` int UNSIGNED NOT NULL,
  `pelanggan_id` int UNSIGNED NOT NULL,
  `jenis` enum('galon','gas','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'galon',
  `nama_item` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Air Galon',
  `jumlah` int UNSIGNED NOT NULL DEFAULT '1',
  `liter` int UNSIGNED DEFAULT NULL,
  `frekuensi_hari` int UNSIGNED NOT NULL DEFAULT '3',
  `pemakaian_harian` int UNSIGNED NOT NULL DEFAULT '1',
  `sisa_stok` int UNSIGNED NOT NULL DEFAULT '0',
  `mode` enum('manual','auto') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `saluran_whatsapp` tinyint(1) NOT NULL DEFAULT '1',
  `saluran_aplikasi` tinyint(1) NOT NULL DEFAULT '1',
  `waktu_pengingat` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1 Hari',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengingat`
--

INSERT INTO `pengingat` (`id`, `pelanggan_id`, `jenis`, `nama_item`, `jumlah`, `liter`, `frekuensi_hari`, `pemakaian_harian`, `sisa_stok`, `mode`, `saluran_whatsapp`, `saluran_aplikasi`, `waktu_pengingat`, `created_at`, `updated_at`) VALUES
(1, 11, 'galon', 'Air Galon', 1, NULL, 1, 1, 1, 'auto', 1, 1, '1 Hari', '2026-12-24 15:09:37', '2026-12-24 15:09:49'),
(2, 28, 'galon', 'Air Galon', 1, NULL, 2, 7, 1, 'manual', 1, 1, '1 Hari', '2026-12-24 21:02:14', '2026-12-24 21:02:41');

-- --------------------------------------------------------

--
-- Table structure for table `pengingat_riwayat`
--

CREATE TABLE `pengingat_riwayat` (
  `id` int UNSIGNED NOT NULL,
  `pelanggan_id` int UNSIGNED NOT NULL,
  `pengingat_id` int UNSIGNED DEFAULT NULL,
  `jenis` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `saluran` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Terkirim','Gagal','Dijadwalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Dijadwalkan',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengingat_riwayat`
--

INSERT INTO `pengingat_riwayat` (`id`, `pelanggan_id`, `pengingat_id`, `jenis`, `saluran`, `status`, `created_at`) VALUES
(1, 11, 1, 'Air Galon', 'WhatsApp & Aplikasi', 'Dijadwalkan', '2026-12-24 15:09:37'),
(2, 11, 1, 'Air Galon', 'WhatsApp & Aplikasi', 'Dijadwalkan', '2026-12-24 15:09:49'),
(3, 28, 2, 'Air Galon', 'WhatsApp & Aplikasi', 'Dijadwalkan', '2026-12-24 21:02:14'),
(4, 28, 2, 'Air Galon', 'WhatsApp & Aplikasi', 'Dijadwalkan', '2026-12-24 21:02:41');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int UNSIGNED NOT NULL,
  `kode_pesanan` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pelanggan_id` int UNSIGNED NOT NULL,
  `depot_id` int UNSIGNED DEFAULT NULL,
  `nama_depot` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_whatsapp_depot` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nama_penerima` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_whatsapp_pelanggan` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `alamat_pengiriman` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `kurir` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metode_pembayaran` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COD',
  `is_lunas` tinyint(1) NOT NULL DEFAULT '0',
  `total` int UNSIGNED NOT NULL DEFAULT '0',
  `pesan_whatsapp` text COLLATE utf8mb4_unicode_ci,
  `status` enum('disiapkan','baru','diterima','diproses','dalam_perjalanan','dikirim','selesai','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'disiapkan',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id`, `kode_pesanan`, `pelanggan_id`, `depot_id`, `nama_depot`, `nomor_whatsapp_depot`, `nama_penerima`, `nomor_whatsapp_pelanggan`, `alamat_pengiriman`, `catatan`, `kurir`, `metode_pembayaran`, `is_lunas`, `total`, `pesan_whatsapp`, `status`, `created_at`, `updated_at`) VALUES
(1, 'WP-00001', 11, 8, 'Depot Tirta Jaya', '6281200000006', 'Budi Santoso', '6281200000001', 'Jl. Melati No. 12, Batam Kota', 'Rumah pagar hijau', 'Andi', 'COD', 1, 58000, NULL, 'selesai', '2026-12-20 09:15:00', '2026-12-23 10:14:47'),
(2, 'WP-00002', 12, 8, 'Depot Tirta Jaya', '6281200000006', 'Siti Aminah', '6281200000002', 'Perum Bukit Indah Blok C4', 'Depan pos satpam', NULL, 'QRIS', 0, 36000, NULL, 'diproses', '2026-12-22 14:30:00', '2026-12-23 10:14:47'),
(3, 'WP-00003', 13, 9, 'Depot Air Segar', '6281200000007', 'Andi Pratama', '6281200000003', 'Jl. Pelita Raya No. 7', NULL, NULL, 'COD', 0, 40000, NULL, 'baru', '2026-12-23 08:10:00', '2026-12-23 10:14:47'),
(4, 'WP-00004', 11, 8, 'Depot Tirta Jaya', '6281200000006', 'Budi Santoso', '6281200000001', 'asal asalan', 'rumah putih', NULL, 'QRIS', 0, 198000, 'Halo Depot Tirta Jaya,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: Budi Santoso\nWhatsApp pelanggan: 6281200000001\n\nAlamat pengiriman:\nasal asalan\n\nPesanan:\n- 11 x Aqua (19L) — Rp 198.000\n\nTotal: Rp 198.000\nMetode pembayaran: QRIS\nCatatan: rumah putih\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'disiapkan', '2026-12-23 10:26:48', '2026-12-23 10:26:48'),
(5, 'WP-00005', 11, 8, 'Depot Tirta Jaya', '6281200000006', 'Budi Santoso', '6281268971668', 'bengkong', '', NULL, 'COD', 0, 40000, 'Halo Depot Tirta Jaya,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: Budi Santoso\nWhatsApp pelanggan: 6281268971668\n\nAlamat pengiriman:\nbengkong\n\nPesanan:\n- 1 x Aqua (19L) — Rp 18.000\n- 1 x Gas Melon 3 kg (Subsidi) — Rp 22.000\n\nTotal: Rp 40.000\nMetode pembayaran: COD\nCatatan: -\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'disiapkan', '2026-12-24 17:21:26', '2026-12-24 17:21:26'),
(6, 'WP-00006', 28, 14, 'depot jaya', '6281268971668', 'hydro', '6281267891668', 'Padang', '', NULL, 'COD', 0, 27000, 'Halo depot jaya,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: hydro\nWhatsApp pelanggan: 6281267891668\n\nAlamat pengiriman:\nPadang\n\nPesanan:\n- 1 x Isi Ulang Air 19L — Rp 5.000\n- 1 x Gas LPG 3 kg — Rp 22.000\n\nTotal: Rp 27.000\nMetode pembayaran: COD\nCatatan: -\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'disiapkan', '2026-12-24 20:59:31', '2026-12-24 20:59:31'),
(7, 'WP-00007', 28, 14, 'depot jaya', '6281268971668', 'hydro', '6281267891668', 'Padang', '', NULL, 'COD', 0, 27000, 'Halo depot jaya,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: hydro\nWhatsApp pelanggan: 6281267891668\n\nAlamat pengiriman:\nPadang\n\nPesanan:\n- 1 x Isi Ulang Air 19L — Rp 5.000\n- 1 x Gas LPG 3 kg — Rp 22.000\n\nTotal: Rp 27.000\nMetode pembayaran: COD\nCatatan: -\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'disiapkan', '2026-12-24 21:00:39', '2026-12-24 21:00:39'),
(8, 'WP-00008', 28, 15, 'depot nanda', '6281276896668', 'hydro', '6281267891668', 'Padang', '', NULL, 'COD', 1, 27000, 'Halo depot nanda,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: hydro\nWhatsApp pelanggan: 6281267891668\n\nAlamat pengiriman:\nPadang\n\nPesanan:\n- 1 x Isi Ulang Air 19L — Rp 5.000\n- 1 x Gas LPG 3 kg — Rp 22.000\n\nTotal: Rp 27.000\nMetode pembayaran: COD\nCatatan: -\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'selesai', '2026-12-24 21:15:44', '2026-12-25 09:46:40'),
(9, 'WP-00009', 28, 15, 'depot nanda', '6281276896668', 'hydro', '6281268971668', 'Padang', '', 'udin', 'COD', 0, 3000, 'Halo depot nanda,\n\nSaya ingin memesan melalui Hydro Flow.\n\nNama pelanggan: hydro\nWhatsApp pelanggan: 6281268971668\n\nAlamat pengiriman:\nPadang\n\nPesanan:\n- 3 x Isi Ulang Air 19L — Rp 3.000\n\nTotal: Rp 3.000\nMetode pembayaran: COD\nCatatan: -\n\nMohon konfirmasi ketersediaan dan estimasi pengiriman.\nTerima kasih.', 'dalam_perjalanan', '2026-12-27 13:44:09', '2026-12-28 20:34:15');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan_item`
--

CREATE TABLE `pesanan_item` (
  `id` int UNSIGNED NOT NULL,
  `pesanan_id` int UNSIGNED NOT NULL,
  `product_id` int UNSIGNED DEFAULT NULL,
  `jenis_produk` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'galon',
  `nama_produk` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int UNSIGNED NOT NULL DEFAULT '1',
  `harga_satuan` int UNSIGNED NOT NULL DEFAULT '0',
  `subtotal` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan_item`
--

INSERT INTO `pesanan_item` (`id`, `pesanan_id`, `product_id`, `jenis_produk`, `nama_produk`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(1, 1, 1, 'galon', 'Aqua (19L)', 2, 18000, 36000),
(2, 1, 3, 'gas', 'Gas Melon 3 kg (Subsidi)', 1, 22000, 22000),
(3, 2, 1, 'galon', 'Aqua (19L)', 2, 18000, 36000),
(4, 3, 4, 'galon', 'Aqua (19L)', 1, 18000, 18000),
(5, 3, 6, 'gas', 'Gas Melon 3 kg (Subsidi)', 1, 22000, 22000),
(6, 4, 1, 'galon', 'Aqua (19L)', 11, 18000, 198000),
(7, 5, 1, 'galon', 'Aqua (19L)', 1, 18000, 18000),
(8, 5, 3, 'gas', 'Gas Melon 3 kg (Subsidi)', 1, 22000, 22000),
(9, 6, 15, 'galon', 'Isi Ulang Air 19L', 1, 5000, 5000),
(10, 6, 16, 'gas', 'Gas LPG 3 kg', 1, 22000, 22000),
(11, 7, 15, 'galon', 'Isi Ulang Air 19L', 1, 5000, 5000),
(12, 7, 16, 'gas', 'Gas LPG 3 kg', 1, 22000, 22000),
(13, 8, 17, 'galon', 'Isi Ulang Air 19L', 1, 5000, 5000),
(14, 8, 18, 'gas', 'Gas LPG 3 kg', 1, 22000, 22000),
(15, 9, 17, 'galon', 'Isi Ulang Air 19L', 3, 1000, 3000);

-- --------------------------------------------------------

--
-- Table structure for table `pesanan_riwayat_status`
--

CREATE TABLE `pesanan_riwayat_status` (
  `id` int UNSIGNED NOT NULL,
  `pesanan_id` int UNSIGNED NOT NULL,
  `status_lama` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_baru` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diubah_oleh` int UNSIGNED DEFAULT NULL,
  `peran_pengubah` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sistem',
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan_riwayat_status`
--

INSERT INTO `pesanan_riwayat_status` (`id`, `pesanan_id`, `status_lama`, `status_baru`, `diubah_oleh`, `peran_pengubah`, `catatan`, `created_at`) VALUES
(1, 1, NULL, 'selesai', 16, 'depot', 'Pesanan telah diterima pelanggan', '2026-12-20 10:00:00'),
(2, 2, 'baru', 'diproses', 16, 'depot', 'Sedang disiapkan oleh depot', '2026-12-22 14:40:00'),
(3, 3, NULL, 'baru', 13, 'pelanggan', 'Pesanan baru masuk', '2026-12-23 08:10:00'),
(4, 4, NULL, 'disiapkan', 11, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-23 10:26:48'),
(5, 5, NULL, 'disiapkan', 11, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-24 17:21:26'),
(6, 6, NULL, 'disiapkan', 28, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-24 20:59:31'),
(7, 7, NULL, 'disiapkan', 28, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-24 21:00:39'),
(8, 8, NULL, 'disiapkan', 28, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-24 21:15:44'),
(9, 8, 'disiapkan', 'diterima', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-25 09:45:22'),
(10, 8, 'diterima', 'diproses', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-25 09:46:31'),
(11, 8, 'diproses', 'dalam_perjalanan', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-25 09:46:34'),
(12, 8, 'dalam_perjalanan', 'selesai', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-25 09:46:40'),
(13, 9, NULL, 'disiapkan', 28, 'pelanggan', 'Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.', '2026-12-27 13:44:09'),
(14, 9, 'disiapkan', 'diterima', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-27 13:44:34'),
(15, 9, 'diterima', 'diproses', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-28 20:33:48'),
(16, 9, 'diproses', 'dalam_perjalanan', 29, 'depot', 'Diperbarui oleh pemilik depot', '2026-12-28 20:34:15');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int UNSIGNED NOT NULL,
  `depot_id` int UNSIGNED NOT NULL,
  `jenis` enum('galon','gas') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_produk` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` int UNSIGNED NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `depot_id`, `jenis`, `nama_produk`, `harga`, `is_available`, `created_at`) VALUES
(1, 8, 'galon', 'Aqua (19L)', 18000, 1, '2026-12-23 10:14:47'),
(2, 8, 'galon', 'Isi Ulang Air 19L', 6000, 1, '2026-12-23 10:14:47'),
(3, 8, 'gas', 'Gas Melon 3 kg (Subsidi)', 22000, 1, '2026-12-23 10:14:47'),
(4, 9, 'galon', 'Aqua (19L)', 18000, 1, '2026-12-23 10:14:47'),
(5, 9, 'galon', 'Le Minerale (19L)', 18000, 1, '2026-12-23 10:14:47'),
(6, 9, 'gas', 'Gas Melon 3 kg (Subsidi)', 22000, 1, '2026-12-23 10:14:47'),
(7, 10, 'galon', 'Isi Ulang Air 19L', 6000, 1, '2026-12-23 10:14:47'),
(8, 10, 'gas', 'Bright Gas 12 kg', 200000, 1, '2026-12-23 10:14:47'),
(9, 11, 'galon', 'Aqua (19L)', 19000, 1, '2026-12-23 10:14:47'),
(10, 12, 'galon', 'Isi Ulang Air 19L', 5000, 1, '2026-12-23 10:14:47'),
(13, 13, 'galon', 'Isi Ulang Air 19L', 5000, 1, '2026-12-24 14:58:43'),
(14, 13, 'gas', 'Gas LPG 3 kg', 22000, 1, '2026-12-24 14:58:43'),
(15, 14, 'galon', 'Isi Ulang Air 19L', 5000, 1, '2026-12-24 17:29:22'),
(16, 14, 'gas', 'Gas LPG 3 kg', 22000, 1, '2026-12-24 17:29:22'),
(17, 15, 'galon', 'Isi Ulang Air 19L', 1000, 1, '2026-12-24 20:28:21'),
(18, 15, 'gas', 'Gas LPG 3 kg', 30000, 1, '2026-12-24 20:28:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `role` enum('pelanggan','depot','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pelanggan',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `no_hp`, `alamat`, `role`, `aktif`, `created_at`, `updated_at`) VALUES
(1, 'Admin HydroFlow', 'admin@hydroflow.test', '$2y$12$jSYmc3GA725UDtVch3vZG.kuad/N2b0Y.bbeguv2TTsOQ5eM3JE8C', '6281200000000', NULL, 'admin', 1, '2026-12-10 10:53:56', '2026-12-24 15:00:36'),
(11, 'Budi Santoso', 'budi@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000001', NULL, 'pelanggan', 1, '2026-12-10 02:15:00', '2026-12-23 10:14:46'),
(12, 'Siti Aminah', 'siti@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000002', NULL, 'pelanggan', 1, '2026-12-11 03:15:00', '2026-12-23 10:14:46'),
(13, 'Andi Pratama', 'andi@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000003', NULL, 'pelanggan', 1, '2026-12-11 04:15:00', '2026-12-23 10:14:46'),
(14, 'Dewi Lestari', 'dewi@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000004', NULL, 'pelanggan', 1, '2026-12-12 05:15:00', '2026-12-23 10:14:46'),
(15, 'Rizky Ramadhan', 'rizky@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000005', NULL, 'pelanggan', 1, '2026-12-12 06:15:00', '2026-12-23 10:14:46'),
(16, 'Depot Tirta Jaya', 'tirtajaya@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000006', NULL, 'depot', 1, '2026-12-13 07:15:00', '2026-12-23 10:14:46'),
(17, 'Depot Air Segar', 'airsegar@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000007', NULL, 'depot', 1, '2026-12-13 08:15:00', '2026-12-23 10:14:46'),
(18, 'Depot Banyu Bening', 'banyubening@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000008', NULL, 'depot', 1, '2026-12-14 09:15:00', '2026-12-23 10:14:46'),
(19, 'Depot Sumber Sehat', 'sumbersehat@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000009', NULL, 'depot', 1, '2026-12-14 10:15:00', '2026-12-23 10:14:46'),
(20, 'Depot Mata Air', 'mataair@hydroflow.test', '$2y$12$6O407zFZ8OdyTpDlC2RXXuJNRw/455npkZ2Xj/wmaM9vgMM4NflBu', '6281200000010', NULL, 'depot', 1, '2026-12-15 11:15:00', '2026-12-23 10:14:46'),
(21, 'testing 1', 'testinganjay@gmail.com', '$2y$12$EVmxRkg2Jo1jk7yuk0UmC.oeL/8FPeK1yAF1Y6EVh/9foggAkDkAO', '6281234567890', 'jalan ahmad yani, 003, Belian, Batam Kota, Batam, Kepulauan Riau', 'pelanggan', 1, '2026-12-23 03:32:19', '2026-12-23 10:32:19'),
(22, 'anjay', 'anjay@gmail.com', '$2y$12$CZJfOs10oLyt8YMJV9VCBuTa9AU8P/ayeB5NWoERFyin37ROo/l62', '628123452342', 'jalan asal jadi, 001, lubuk minturun, koto tangah, padang, sumatera barat', 'depot', 1, '2026-12-24 07:58:43', '2026-12-24 14:58:43'),
(23, 'testing3', 'test3@gmail.com', '$2y$12$rC78YWC3SgoRAbKXoVz5beekNoEwkXnuInK4BK48c82eg5mAXa7TG', '6281234567823', 'wewe, 003, Belian, Batam Kota, Batam, Kepulauan Riau', 'pelanggan', 1, '2026-12-24 10:04:10', '2026-12-24 17:04:10'),
(24, 'asal5', 'asal5@gmail.com', '$2y$12$aRDJzjomAkYYJSWJfVI6RuKtqVBzyMtFdqI1UQaw7r5QafBUQOgMi', '62812345672345', 'wdfewd, 021, Tanjungpinang Timur, Bukit Bestari, Tanjungpinang, Kepulauan Riau', 'pelanggan', 1, '2026-12-24 10:10:59', '2026-12-24 17:10:59'),
(25, 'Zhafif Farhan Putra', 'zhafif.farhan818@gmail.com', '$2y$12$1s4gd/v09mVozD6BKt6VWu5fDMg75nCKxvA6IVBxPZHe8Mvx8Uzvq', '6281268971668', 'Bengkong Sadai Blok D3 No 15, Kepulauan Riau, Kota Batam, 04, Belian, Batam Kota, Batam, Kepulauan Riau', 'pelanggan', 1, '2026-12-24 10:17:04', '2026-12-24 17:17:04'),
(27, 'Zhafif Farhan Putra', 'putra.818@gmail.com', '$2y$12$MGZo28fVhAbp/nWkw3g3zeHqTrgNGJvtglj70pRxuHSc1HDmW/Y2i', '6281268971668', 'Bengkong Sadai Blok D3 No 15, Kepulauan Riau, Kota Batam, 04, Sadai, Bengkong, KOTA BATAM, Kepulauan Riau', 'depot', 1, '2026-12-24 10:29:22', '2026-12-28 20:23:21'),
(28, 'hydro', 'hydro@gmail.com', '$2y$12$SJgBh7udFINw0xqb3D.ilewBgHJXyhSKO9Q6WjrkkdRe8MTN3mAJq', '6281268971668', 'Padang', 'pelanggan', 1, '2026-12-24 13:25:54', '2026-12-25 08:26:31'),
(29, 'ananda', 'ananda@gmail.com', '$2y$12$SrYOT3FC/JhmQ6iIVUssCO5Mg0ohq9JqWJFlXs0wlhJGYndHAn7B2', '6281276896668', 'Bengkong Sadai Blok D3 No 15, Kepulauan Riau, Kota Batam, 04, Sepanjang Jaya, Bengkong, KOTA BATAM, Kepulauan Riau', 'depot', 1, '2026-12-24 13:28:21', '2026-12-24 20:28:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_admin_logs_admin` (`admin_id`),
  ADD KEY `idx_admin_logs_target` (`target_type`,`target_id`),
  ADD KEY `idx_admin_logs_created` (`created_at`);

--
-- Indexes for table `depots`
--
ALTER TABLE `depots`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `owner_id` (`owner_id`),
  ADD KEY `idx_geo` (`latitude`,`longitude`),
  ADD KEY `idx_status` (`status_verifikasi`);

--
-- Indexes for table `depot_langganan`
--
ALTER TABLE `depot_langganan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_langganan_depot` (`depot_id`),
  ADD KEY `idx_langganan_pelanggan` (`pelanggan_id`);

--
-- Indexes for table `pengingat`
--
ALTER TABLE `pengingat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pengingat_pelanggan` (`pelanggan_id`);

--
-- Indexes for table `pengingat_riwayat`
--
ALTER TABLE `pengingat_riwayat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pengingat_riwayat_ref` (`pengingat_id`),
  ADD KEY `idx_pengingat_riwayat_user` (`pelanggan_id`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `idx_pesanan_status` (`status`),
  ADD KEY `idx_pesanan_depot` (`depot_id`),
  ADD KEY `idx_pesanan_pelanggan` (`pelanggan_id`),
  ADD KEY `idx_pesanan_created` (`created_at`);

--
-- Indexes for table `pesanan_item`
--
ALTER TABLE `pesanan_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pesanan_item_pesanan` (`pesanan_id`);

--
-- Indexes for table `pesanan_riwayat_status`
--
ALTER TABLE `pesanan_riwayat_status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_riwayat_user` (`diubah_oleh`),
  ADD KEY `idx_riwayat_pesanan` (`pesanan_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_depot` (`depot_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `depots`
--
ALTER TABLE `depots`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `depot_langganan`
--
ALTER TABLE `depot_langganan`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pengingat`
--
ALTER TABLE `pengingat`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pengingat_riwayat`
--
ALTER TABLE `pengingat_riwayat`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `pesanan_item`
--
ALTER TABLE `pesanan_item`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `pesanan_riwayat_status`
--
ALTER TABLE `pesanan_riwayat_status`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `fk_admin_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `depots`
--
ALTER TABLE `depots`
  ADD CONSTRAINT `fk_depots_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `depot_langganan`
--
ALTER TABLE `depot_langganan`
  ADD CONSTRAINT `fk_langganan_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_langganan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pengingat`
--
ALTER TABLE `pengingat`
  ADD CONSTRAINT `fk_pengingat_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pengingat_riwayat`
--
ALTER TABLE `pengingat_riwayat`
  ADD CONSTRAINT `fk_pengingat_riwayat_ref` FOREIGN KEY (`pengingat_id`) REFERENCES `pengingat` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pengingat_riwayat_user` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pesanan_pelanggan` FOREIGN KEY (`pelanggan_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pesanan_item`
--
ALTER TABLE `pesanan_item`
  ADD CONSTRAINT `fk_pesanan_item_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pesanan_riwayat_status`
--
ALTER TABLE `pesanan_riwayat_status`
  ADD CONSTRAINT `fk_riwayat_pesanan` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`diubah_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_depot` FOREIGN KEY (`depot_id`) REFERENCES `depots` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
