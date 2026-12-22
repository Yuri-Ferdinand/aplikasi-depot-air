<?php
// ================================
// TODO BACKEND — Konfigurasi database
// ================================
//
// 1. Pastikan konfigurasi database tidak memuat kredensial langsung pada kode produksi.
//
// 2. Gunakan variabel lingkungan untuk host, username, password, dan nama database.
//
// 3. Pertahankan mysqli_REPORT_ERROR dan mysqli_REPORT_STRICT untuk menangkap query bermasalah.
//
// 4. Pastikan setiap koneksi menggunakan utf8mb4 agar nomor, teks, dan karakter Indonesia aman.
//
// Pengujian:
//
// 5. Uji koneksi berhasil.
//
// 6. Uji password salah dan database tidak ditemukan.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect('localhost', 'root', '', 'hydroflow');
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    die("Gagal menyambung ke database!");
}
?>