-- Skema pendukung backend panel Admin HydroFlow
-- Jalankan di database `hydroflow` (MySQL / MariaDB, utf8mb4).
-- Selaras dengan query di auth/login.php, auth/daftar.php, auth/register-depot.php, dan docs/backend-flow.md.

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(25) NOT NULL DEFAULT '',
    alamat TEXT NULL,
    jumlah_galon INT UNSIGNED NOT NULL DEFAULT 1,
    role ENUM('pelanggan', 'depot', 'admin') NOT NULL DEFAULT 'pelanggan',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_aktif (role, aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    INDEX idx_depots_operasional (status_operasional)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    metode_pembayaran VARCHAR(40) NOT NULL DEFAULT 'COD',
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

CREATE TABLE IF NOT EXISTS pesanan_item (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    nama_produk VARCHAR(120) NOT NULL,
    jumlah INT UNSIGNED NOT NULL DEFAULT 1,
    harga_satuan INT UNSIGNED NOT NULL DEFAULT 0,
    subtotal INT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_pesanan_item_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    INDEX idx_pesanan_item_pesanan (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pesanan_riwayat_status (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    status_lama VARCHAR(40) NULL,
    status_baru VARCHAR(40) NOT NULL,
    diubah_oleh INT UNSIGNED NULL,
    peran_pengubah VARCHAR(30) NOT NULL DEFAULT 'admin',
    catatan VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_user FOREIGN KEY (diubah_oleh) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_riwayat_pesanan (pesanan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- Jika tabel `depots` sudah ada sebelum kolom audit admin ditambahkan, jalankan manual seperlunya:
-- ALTER TABLE depots
--   ADD COLUMN alasan_penolakan VARCHAR(255) NULL AFTER status_verifikasi,
--   ADD COLUMN verified_by INT UNSIGNED NULL AFTER alasan_penolakan,
--   ADD COLUMN verified_at DATETIME NULL AFTER verified_by,
--   ADD COLUMN status_operasional ENUM('buka', 'tutup', 'tidak_aktif') NOT NULL DEFAULT 'buka' AFTER verified_at,
--   ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
--   ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
