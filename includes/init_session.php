<?php
declare(strict_types=1);

// Load optional .env file from project root before resolving APP_BASE_URL.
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
    if ($envBaseUrl !== false && $envBaseUrl !== '') {
        define('APP_BASE_URL', rtrim($envBaseUrl, '/'));
    } else {
        $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $appRoot = realpath(dirname(__DIR__));
        $detected = '';
        if ($docRoot !== false && $appRoot !== false) {
            $docNorm = str_replace('\\', '/', rtrim($docRoot, '\\/'));
            $appNorm = str_replace('\\', '/', rtrim($appRoot, '\\/'));
            if (stripos($appNorm, $docNorm) === 0) {
                $detected = substr($appNorm, strlen($docNorm));
            }
        }
        define('APP_BASE_URL', rtrim($detected, '/'));
    }
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Returns dashboard path for a given role.
 */
function role_dashboard_path(string $role): string
{
    return match ($role) {
        'pelanggan' => '/pelanggan/dashboard.php',
        'depot' => '/depot/dashboard.php',
        'admin' => '/admin/dashboard.php',
        default => '/auth/login.php',
    };
}

/**
 * Ensures the user is logged in and matches the required role.
 */
function require_login(?string $role = null): void
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $sessionRole = (string) ($_SESSION['role'] ?? '');
    $validRoles = ['pelanggan', 'depot', 'admin'];

    if ($userId <= 0 || !in_array($sessionRole, $validRoles, true)) {
        header('Location: ' . APP_BASE_URL . '/auth/login.php');
        exit;
    }

    if ($role !== null && $sessionRole !== $role) {
        header('Location: ' . APP_BASE_URL . role_dashboard_path($sessionRole));
        exit;
    }
}

/**
 * Returns sanitized current session user data, or null when unauthenticated.
 */
function current_user(): ?array
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $role = (string) ($_SESSION['role'] ?? '');
    $validRoles = ['pelanggan', 'depot', 'admin'];

    if ($userId <= 0 || !in_array($role, $validRoles, true)) {
        return null;
    }

    return [
        'id' => $userId,
        'nama' => (string) ($_SESSION['name'] ?? ''),
        'email' => (string) ($_SESSION['email'] ?? ''),
        'role' => $role,
    ];
}

/**
 * Escapes text safely for HTML output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Checks if request prefers JSON response.
 */
function wants_json(): bool
{
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    $requestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json')
        || $requestedWith === 'xmlhttprequest'
        || $requestedWith === 'fetch';
}

/**
 * Sends JSON response and exits.
 */
function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Reads POST/PUT/PATCH request payload from JSON or form-encoded body.
 */
function request_payload(): array
{
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $parsed = [];
            parse_str($raw, $parsed);
            if ($parsed !== []) {
                return $parsed;
            }
        }
    }

    return $_POST;
}

/**
 * Shared session CSRF token helpers.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function extract_csrf_token(array $payload = []): ?string
{
    if (isset($payload['csrf_token']) && is_string($payload['csrf_token'])) {
        return $payload['csrf_token'];
    }
    if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    return is_string($headerToken) ? $headerToken : null;
}

function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Flash message helpers scoped by namespace.
 */
function flash_set(string $namespace, string $type, string $message): void
{
    $_SESSION['flash'][$namespace] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flash_get(string $namespace): ?array
{
    if (empty($_SESSION['flash'][$namespace]) || !is_array($_SESSION['flash'][$namespace])) {
        return null;
    }
    $flash = $_SESSION['flash'][$namespace];
    unset($_SESSION['flash'][$namespace]);
    return $flash;
}

/**
 * Normalizes Indonesian WhatsApp numbers into international format (62...).
 */
function normalize_whatsapp(string $raw): string
{
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function is_valid_whatsapp(string $normalized): bool
{
    return (bool) preg_match('/^62\d{9,13}$/', $normalized);
}

/**
 * Computes Haversine distance in kilometers.
 */
function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

/**
 * Formatting helpers.
 */
function format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_date_id(?string $datetime, bool $withTime = false): string
{
    if ($datetime === null || trim($datetime) === '' || str_starts_with($datetime, '0000-00-00')) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '-';
    }
    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $label = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $result = date('d', $ts) . ' ' . $label . ' ' . date('Y', $ts);
    return $withTime ? $result . ', ' . date('H:i', $ts) : $result;
}

/**
 * Shared pagination helper.
 */
function pagination_meta(int $totalItems, int $requestedPage, int $perPage = 10): array
{
    $perPage = max(1, min(100, $perPage));
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    $page = max(1, min($totalPages, $requestedPage));
    $offset = ($page - 1) * $perPage;
    return [
        'total' => $totalItems,
        'per_page' => $perPage,
        'page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'from' => $totalItems > 0 ? $offset + 1 : 0,
        'to' => $totalItems > 0 ? min($totalItems, $offset + $perPage) : 0,
    ];
}

/**
 * Validates and saves uploaded JPG/PNG image (max 2 MB) with random filename.
 * Returns relative path from project root (e.g. "assets/uploads/depots/abc.jpg").
 */
function safe_upload_image(array $file, string $subDir = 'depots', int $maxBytes = 2097152): array
{
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Upload file gagal. Silakan coba lagi.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'message' => 'Ukuran gambar maksimal 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'message' => 'Sumber file upload tidak valid.'];
    }

    $origName = basename((string) ($file['name'] ?? ''));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'message' => 'Format gambar harus JPG atau PNG.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    if (!is_string($mime) || !isset($allowedMime[$mime])) {
        return ['ok' => false, 'message' => 'Isi file bukan gambar JPG atau PNG yang valid.'];
    }

    $cleanSubDir = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'depots';
    $targetDir = dirname(__DIR__) . '/assets/uploads/' . $cleanSubDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'message' => 'Gagal menyiapkan folder penyimpanan gambar.'];
    }

    // Add minimal .htaccess to prevent script execution in upload directory.
    $htaccess = $targetDir . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|php8|phar)$\">\n  Require all denied\n</FilesMatch>\n");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMime[$mime];
    $destPath = $targetDir . '/' . $filename;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'message' => 'Gagal menyimpan file gambar.'];
    }

    return [
        'ok' => true,
        'path' => 'assets/uploads/' . $cleanSubDir . '/' . $filename,
    ];
}

/**
 * Shared order status labels, CSS badges, and allowed workflow transitions.
 */
function order_status_labels(): array
{
    return [
        'disiapkan' => 'Disiapkan (Menunggu WA)',
        'baru' => 'Baru',
        'diterima' => 'Diterima',
        'diproses' => 'Diproses',
        'dalam_perjalanan' => 'Dalam Perjalanan',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];
}

function order_status_badge(string $status): string
{
    return match ($status) {
        'selesai' => 'ok',
        'dibatalkan' => 'bad',
        'diproses' => 'warn',
        default => 'info',
    };
}

function order_allowed_transitions(): array
{
    return [
        'disiapkan' => ['baru', 'diterima', 'dibatalkan'],
        'baru' => ['diterima', 'diproses', 'dibatalkan'],
        'diterima' => ['diproses', 'dibatalkan'],
        'diproses' => ['dalam_perjalanan', 'dikirim', 'dibatalkan'],
        'dalam_perjalanan' => ['selesai', 'dibatalkan'],
        'dikirim' => ['selesai', 'dibatalkan'],
        'selesai' => [],
        'dibatalkan' => [],
    ];
}

/**
 * Guards CSV cell values against formula injection in spreadsheets.
 */
function csv_safe_cell(mixed $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}
