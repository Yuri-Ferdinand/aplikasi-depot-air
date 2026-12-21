<?php
session_start();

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