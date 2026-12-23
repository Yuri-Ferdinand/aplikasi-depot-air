<?php
declare(strict_types=1);

// Load optional .env file from project root without external dependencies.
(static function (): void {
    $envPath = dirname(__DIR__) . '/.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ($key !== '' && getenv($key) === false) {
            if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                $val = substr($val, 1, -1);
            }
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
})();

if (!defined('APP_BASE_URL')) {
    $envBaseUrl = getenv('APP_BASE_URL');
    define('APP_BASE_URL', $envBaseUrl !== false && $envBaseUrl !== '' ? rtrim($envBaseUrl, '/') : '/aplikasi-depot-air');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbHost = getenv('DB_HOST') !== false && getenv('DB_HOST') !== '' ? (string) getenv('DB_HOST') : 'localhost';
$dbUser = getenv('DB_USER') !== false ? (string) getenv('DB_USER') : 'root';
$dbPass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';
$dbName = getenv('DB_NAME') !== false && getenv('DB_NAME') !== '' ? (string) getenv('DB_NAME') : 'hydroflow';
$dbPort = getenv('DB_PORT') !== false && ctype_digit((string) getenv('DB_PORT')) ? (int) getenv('DB_PORT') : 3306;

try {
    $conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('[DB Connection Error] ' . $e->getMessage());
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    if (str_contains($accept, 'application/json') || $requestedWith === 'fetch' || $requestedWith === 'xmlhttprequest') {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Gagal menyambung ke database. Silakan coba beberapa saat lagi.',
        ]);
        exit;
    }
    http_response_code(500);
    exit('Gagal menyambung ke database. Pastikan layanan MySQL aktif dan konfigurasi sesuai.');
}
