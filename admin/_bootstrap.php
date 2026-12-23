<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

if (!defined('ADMIN_BASE_URL')) {
    define('ADMIN_BASE_URL', defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air');
}

/**
 * Escapes text for safe HTML output.
 */
function admin_e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Detects whether the current request expects a JSON response.
 */
function admin_wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

    return str_contains(strtolower($accept), 'application/json')
        || str_contains(strtolower($contentType), 'application/json')
        || strtolower($requestedWith) === 'xmlhttprequest'
        || strtolower($requestedWith) === 'fetch';
}

/**
 * Sends a JSON response and terminates execution.
 */
function admin_json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Reads request body supporting both JSON and form-encoded payloads.
 */
function admin_request_data(): array
{
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'PATCH') {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $parsed = [];
            parse_str($raw, $parsed);
            if (!empty($parsed)) {
                return $parsed;
            }
        }
    }

    return $_POST;
}

/**
 * Returns the authenticated admin record verified directly against the database.
 */
function admin_fetch_authenticated_user(mysqli $conn): ?array
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $role = (string) ($_SESSION['role'] ?? '');

    if ($userId <= 0 || $role !== 'admin') {
        return null;
    }

    $stmt = mysqli_prepare($conn, 'SELECT id, nama, email, role, aktif FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$user || $user['role'] !== 'admin' || (int) $user['aktif'] !== 1) {
        return null;
    }

    return [
        'id' => (int) $user['id'],
        'nama' => (string) $user['nama'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
        'aktif' => (int) $user['aktif'],
    ];
}

/**
 * Protects admin HTML pages: redirects unauthenticated/non-admin users and validates active status in DB.
 */
function admin_require_page(mysqli $conn): array
{
    require_login('admin');

    $admin = admin_fetch_authenticated_user($conn);
    if ($admin === null) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . ADMIN_BASE_URL . '/auth/login.php');
        exit;
    }

    return $admin;
}

/**
 * Protects admin API endpoints: returns 401/403 instead of silently succeeding.
 */
function admin_require_api(mysqli $conn): array
{
    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $role = (string) ($_SESSION['role'] ?? '');

    if ($userId <= 0 || $role === '') {
        if (admin_wants_json()) {
            admin_json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }
        header('Location: ' . ADMIN_BASE_URL . '/auth/login.php');
        exit;
    }

    if ($role !== 'admin') {
        if (admin_wants_json()) {
            admin_json_response(['success' => false, 'message' => 'Akses ditolak. Hanya admin yang diizinkan.'], 403);
        }
        http_response_code(403);
        exit('Akses ditolak. Hanya admin yang diizinkan.');
    }

    $admin = admin_fetch_authenticated_user($conn);
    if ($admin === null) {
        if (admin_wants_json()) {
            admin_json_response(['success' => false, 'message' => 'Akun admin tidak valid atau sudah dinonaktifkan.'], 403);
        }
        http_response_code(403);
        exit('Akun admin tidak valid atau sudah dinonaktifkan.');
    }

    return $admin;
}

/**
 * Generates or returns the session CSRF token.
 */
function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf_token']) || !is_string($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf_token'];
}

/**
 * Renders a hidden CSRF input field.
 */
function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . admin_e(admin_csrf_token()) . '">';
}

/**
 * Validates the supplied CSRF token using timing-safe comparison.
 */
function admin_verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['admin_csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

/**
 * Extracts CSRF token from payload or X-CSRF-Token header.
 */
function admin_extract_csrf_token(array $payload): ?string
{
    if (isset($payload['csrf_token']) && is_string($payload['csrf_token'])) {
        return $payload['csrf_token'];
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    return is_string($headerToken) ? $headerToken : null;
}

/**
 * Stores a one-time flash message in session.
 */
function admin_flash_set(string $type, string $message, ?string $tempPassword = null): void
{
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message,
        'temp_password' => $tempPassword,
    ];
}

/**
 * Retrieves and clears the flash message from session.
 */
function admin_flash_get(): ?array
{
    if (empty($_SESSION['admin_flash']) || !is_array($_SESSION['admin_flash'])) {
        return null;
    }
    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);
    return $flash;
}

/**
 * Renders a Bootstrap alert for flash messages.
 */
function admin_render_flash(?array $flash): string
{
    if ($flash === null) {
        return '';
    }

    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $type = in_array($flash['type'] ?? '', $allowedTypes, true) ? $flash['type'] : 'info';
    $message = admin_e($flash['message'] ?? '');

    $extra = '';
    if (!empty($flash['temp_password'])) {
        $extra = '<div class="mt-2">Password sementara: <code class="user-select-all fw-bold fs-6">'
            . admin_e($flash['temp_password'])
            . '</code> <small class="d-block text-muted mt-1">Salin dan berikan kepada pengguna secara aman. Password ini hanya ditampilkan sekali.</small></div>';
    }

    return '<div class="alert alert-' . $type . ' alert-dismissible fade show mb-3" role="alert">'
        . $message
        . $extra
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>'
        . '</div>';
}

/**
 * Records an administrative audit entry.
 */
function admin_log_action(
    mysqli $conn,
    int $adminId,
    string $aksi,
    string $targetType,
    int $targetId,
    ?string $detail = null
): void {
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO admin_logs (admin_id, aksi, target_type, target_id, detail, created_at) VALUES (?, ?, ?, ?, ?, NOW())'
    );
    mysqli_stmt_bind_param($stmt, 'issis', $adminId, $aksi, $targetType, $targetId, $detail);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Computes pagination metadata safely.
 */
function admin_pagination(int $totalItems, int $requestedPage, int $perPage = 10): array
{
    $perPage = max(1, min(100, $perPage));
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    $page = max(1, min($totalPages, $requestedPage));
    $offset = ($page - 1) * $perPage;
    $from = $totalItems > 0 ? $offset + 1 : 0;
    $to = $totalItems > 0 ? min($totalItems, $offset + $perPage) : 0;

    return [
        'total' => $totalItems,
        'per_page' => $perPage,
        'page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'from' => $from,
        'to' => $to,
    ];
}

/**
 * Renders Bootstrap pagination links preserving existing GET parameters.
 */
function admin_render_pagination(array $meta, array $queryParams = []): string
{
    if (($meta['total_pages'] ?? 1) <= 1) {
        return '';
    }

    $current = (int) $meta['page'];
    $totalPages = (int) $meta['total_pages'];
    $buildUrl = static function (int $targetPage) use ($queryParams): string {
        $params = array_merge($queryParams, ['page' => $targetPage]);
        $params = array_filter($params, static fn($v) => $v !== null && $v !== '');
        return '?' . http_build_query($params);
    };

    $start = max(1, $current - 2);
    $end = min($totalPages, $current + 2);

    $html = '<nav class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2" aria-label="Navigasi halaman">';
    $html .= '<small class="text-muted">Halaman ' . $current . ' dari ' . $totalPages . '</small>';
    $html .= '<ul class="pagination pagination-sm mb-0">';

    $prevDisabled = $current <= 1 ? ' disabled' : '';
    $prevHref = $current <= 1 ? '#' : admin_e($buildUrl($current - 1));
    $html .= '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . $prevHref . '" aria-label="Sebelumnya">&laquo;</a></li>';

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . admin_e($buildUrl(1)) . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
    }

    for ($p = $start; $p <= $end; $p++) {
        $active = $p === $current ? ' active' : '';
        $aria = $p === $current ? ' aria-current="page"' : '';
        $html .= '<li class="page-item' . $active . '"><a class="page-link" href="' . admin_e($buildUrl($p)) . '"' . $aria . '>' . $p . '</a></li>';
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . admin_e($buildUrl($totalPages)) . '">' . $totalPages . '</a></li>';
    }

    $nextDisabled = $current >= $totalPages ? ' disabled' : '';
    $nextHref = $current >= $totalPages ? '#' : admin_e($buildUrl($current + 1));
    $html .= '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . $nextHref . '" aria-label="Berikutnya">&raquo;</a></li>';

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Formats integer/float amounts as Rupiah.
 */
function admin_format_rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Formats MySQL date/datetime into Indonesian display format.
 */
function admin_format_date(?string $datetime, bool $withTime = false): string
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
    $monthLabel = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $dateStr = date('d', $ts) . ' ' . $monthLabel . ' ' . date('Y', $ts);

    return $withTime ? $dateStr . ', ' . date('H:i', $ts) : $dateStr;
}

/**
 * Resolves a safe redirect URL limited to known admin pages.
 */
function admin_safe_return_path(string $candidate, string $fallback = 'dashboard.php'): string
{
    $allowed = ['dashboard.php', 'depot_checked.php', 'pengguna.php', 'pesanan.php'];
    $parts = parse_url($candidate);
    $path = basename($parts['path'] ?? '');
    if (!in_array($path, $allowed, true)) {
        return $fallback;
    }

    $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== ''
        ? '?' . $parts['query']
        : '';

    return $path . $query;
}

/**
 * Validates and formats a photo path to avoid javascript:/data: or directory traversal.
 */
function admin_safe_photo_url(?string $path): ?string
{
    if ($path === null) {
        return null;
    }
    $trimmed = trim($path);
    if ($trimmed === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $trimmed)) {
        return $trimmed;
    }
    if (str_contains($trimmed, '..') || str_contains($trimmed, ':')) {
        return null;
    }
    return ADMIN_BASE_URL . '/' . ltrim($trimmed, '/');
}

/**
 * Shared order status metadata and allowed admin transitions.
 */
function admin_order_status_labels(): array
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

function admin_order_status_class(string $status): string
{
    return match ($status) {
        'disiapkan', 'baru', 'diterima' => 'pending',
        'diproses' => 'process',
        'dalam_perjalanan', 'dikirim' => 'delivery',
        'selesai' => 'done',
        'dibatalkan' => 'cancelled',
        default => 'pending',
    };
}

function admin_order_allowed_transitions(): array
{
    return [
        'disiapkan' => ['baru', 'dibatalkan'],
        'baru' => ['diproses', 'dibatalkan'],
        'diterima' => ['diproses', 'dibatalkan'],
        'diproses' => ['dalam_perjalanan', 'dibatalkan'],
        'dalam_perjalanan' => ['selesai', 'dibatalkan'],
        'dikirim' => ['selesai', 'dibatalkan'],
        'selesai' => [],
        'dibatalkan' => [],
    ];
}

/**
 * Shared depot operational status metadata (strictly separate from status_verifikasi).
 */
function admin_depot_operational_labels(): array
{
    return [
        'buka' => 'Buka / Aktif',
        'tutup' => 'Tutup Sementara',
        'tidak_aktif' => 'Tidak Aktif',
    ];
}

function admin_depot_operational_class(string $status): string
{
    return match ($status) {
        'buka' => 'active',
        'tutup' => 'process',
        'tidak_aktif' => 'disabled',
        default => 'process',
    };
}

function admin_depot_verification_labels(): array
{
    return [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];
}

function admin_depot_verification_class(string $status): string
{
    return match ($status) {
        'menunggu' => 'pending',
        'disetujui' => 'approved',
        'ditolak' => 'rejected',
        default => 'pending',
    };
}

/**
 * Generates a cryptographically secure temporary password containing letters and digits.
 */
function admin_generate_temp_password(int $length = 12): string
{
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    $digits = '23456789';
    $all = $letters . $digits;
    $length = max(10, $length);

    $chars = [
        $letters[random_int(0, strlen($letters) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
    ];

    for ($i = 2; $i < $length; $i++) {
        $chars[] = $all[random_int(0, strlen($all) - 1)];
    }

    for ($i = count($chars) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
    }

    return implode('', $chars);
}
