<?php
session_start();

// ================================
// TODO BACKEND — Perlindungan halaman dan otorisasi
// ================================
//
// 1. Pastikan require_login() memeriksa user_id dan role sebelum halaman dibuka.
//
// 2. Untuk halaman pelanggan, role harus pelanggan.
//
// 3. Untuk halaman depot, role harus depot.
//
// 4. Untuk halaman admin, role harus admin.
//
// 5. Jika role tidak sesuai, arahkan ke dashboard yang tepat agar tidak terjadi akses lintas role.
//
// 6. Gunakan session_regenerate_id(true) setelah login berhasil.
//
// Pengujian:
//
// 7. Uji user belum login.
//
// 8. Uji role salah, role benar, dan session tidak valid.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
function require_login(?string $role = null): void
{
    $baseUrl = '/aplikasi-depot-air';

    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: ' . $baseUrl . '/auth/login.php');
        exit;
    }

    if ($role !== null && $_SESSION['role'] !== $role) {
        $dashboards = [
            'pelanggan' => '/pelanggan/dashboard.php',
            'depot' => '/depot/dashboard.php',
            'admin' => '/admin/dashboard.php',
        ];
        header('Location: ' . $baseUrl . ($dashboards[$_SESSION['role']] ?? '/auth/login.php'));
        exit;
    }
}