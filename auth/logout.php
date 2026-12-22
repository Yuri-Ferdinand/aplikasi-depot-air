<?php
session_start();

// ================================
// TODO BACKEND — Logout
// ================================
//
// 1. Kosongkan seluruh $_SESSION setelah pengguna keluar.
//
// 2. Hapus cookie session yang aktif dan jalankan session_destroy().
//
// 3. Pastikan halaman login atau beranda menjadi tujuan redirect.
//
// Pengujian:
//
// 4. Buka halaman privat setelah logout.
//
// 5. Pastikan require_login() menolak akses.
//
// PENTING:
// Komentar ini hanya panduan pengerjaan.
// Belum ada implementasi endpoint atau perubahan database di bagian ini.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookieParameters = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'],
        $cookieParameters['secure'],
        $cookieParameters['httponly']
    );
}

session_destroy();
header('Location: /aplikasi-depot-air/auth/login.php');
exit;
