<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

/**
 * Validates the logged-in depot owner against the database and loads their depot.
 * Returns ['user' => array, 'depot' => array|null].
 */
function depot_context(mysqli $conn, bool $isApi = false): array
{
    if ($isApi) {
        $user = current_user();
        if ($user === null) {
            json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }
        if ($user['role'] !== 'depot') {
            json_response(['success' => false, 'message' => 'Akses ditolak. Hanya pemilik depot yang diizinkan.'], 403);
        }
    } else {
        require_login('depot');
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, 'SELECT id, nama, email, no_hp, role, aktif FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$user || $user['role'] !== 'depot' || (int) $user['aktif'] !== 1) {
        if ($isApi) {
            json_response(['success' => false, 'message' => 'Akun tidak aktif atau tidak valid.'], 403);
        }
        $_SESSION = [];
        session_destroy();
        header('Location: ' . APP_BASE_URL . '/auth/login.php');
        exit;
    }

    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, owner_id, nama_depot, deskripsi, alamat, latitude, longitude, no_telepon, jam_operasional,
                foto_usaha, qris_image, status_verifikasi, alasan_penolakan, status_operasional, created_at
         FROM depots WHERE owner_id = ? ORDER BY id ASC LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $depot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
    mysqli_stmt_close($stmt);

    return ['user' => $user, 'depot' => $depot];
}

/**
 * Maps database order status into the depot UI groups (slug, label).
 */
function depot_status_view(string $status): array
{
    return match ($status) {
        'disiapkan', 'baru' => ['slug' => 'baru', 'label' => 'Baru', 'dash' => 'diterima'],
        'diterima' => ['slug' => 'baru', 'label' => 'Diterima', 'dash' => 'diterima'],
        'diproses' => ['slug' => 'diproses', 'label' => 'Diproses', 'dash' => 'diproses'],
        'dalam_perjalanan', 'dikirim' => ['slug' => 'dalam-pengiriman', 'label' => 'Dalam Pengiriman', 'dash' => 'dikirim'],
        'selesai' => ['slug' => 'selesai', 'label' => 'Selesai', 'dash' => 'selesai'],
        'dibatalkan' => ['slug' => 'dibatalkan', 'label' => 'Dibatalkan', 'dash' => 'dibatalkan'],
        default => ['slug' => 'baru', 'label' => ucfirst($status), 'dash' => 'diterima'],
    };
}

/**
 * Status choices offered to depot owners in dropdowns (DB value => label, color).
 */
function depot_status_choices(): array
{
    return [
        'diterima' => ['label' => 'Diterima', 'color' => '#0ea5e9'],
        'diproses' => ['label' => 'Diproses', 'color' => '#d97706'],
        'dalam_perjalanan' => ['label' => 'Dalam Pengiriman', 'color' => '#db2777'],
        'selesai' => ['label' => 'Selesai', 'color' => '#059669'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'color' => '#dc2626'],
    ];
}

function depot_order_code(array $row): string
{
    return !empty($row['kode_pesanan'])
        ? (string) $row['kode_pesanan']
        : 'PSN-' . str_pad((string) $row['id'], 4, '0', STR_PAD_LEFT);
}

/**
 * Loads item summaries for a set of order IDs: returns [pesanan_id => ['galon'=>n,'gas'=>n,'text'=>string, 'items'=>[]]].
 */
function depot_items_by_order(mysqli $conn, array $orderIds): array
{
    $result = [];
    $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
    if ($orderIds === []) {
        return $result;
    }

    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = mysqli_prepare(
        $conn,
        'SELECT pesanan_id, jenis_produk, nama_produk, jumlah, harga_satuan, subtotal
         FROM pesanan_item WHERE pesanan_id IN (' . $placeholders . ') ORDER BY id ASC'
    );
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($orderIds)), ...$orderIds);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $pid = (int) $row['pesanan_id'];
        $result[$pid] ??= ['galon' => 0, 'gas' => 0, 'items' => [], 'text' => ''];
        $jenis = $row['jenis_produk'] === 'gas' ? 'gas' : 'galon';
        $result[$pid][$jenis] += (int) $row['jumlah'];
        $result[$pid]['items'][] = [
            'nama_produk' => (string) $row['nama_produk'],
            'jumlah' => (int) $row['jumlah'],
            'harga_satuan' => (int) $row['harga_satuan'],
            'subtotal' => (int) $row['subtotal'],
        ];
    }
    mysqli_stmt_close($stmt);

    foreach ($result as $pid => $data) {
        $parts = [];
        if ($data['galon'] > 0) {
            $parts[] = $data['galon'] . ' galon';
        }
        if ($data['gas'] > 0) {
            $parts[] = $data['gas'] . ' gas';
        }
        $result[$pid]['text'] = $parts !== [] ? implode(' + ', $parts) : '-';
    }

    return $result;
}

/**
 * Renders a notice for owners whose depot is missing or not yet approved.
 */
function depot_status_notice(?array $depot): string
{
    if ($depot === null) {
        return '<div class="alert alert-warning">Data depot untuk akun ini belum ditemukan. Hubungi admin HydroFlow.</div>';
    }
    if ($depot['status_verifikasi'] === 'menunggu') {
        return '<div class="alert alert-info">Depot Anda sedang menunggu verifikasi admin. Depot belum tampil di pencarian pelanggan.</div>';
    }
    if ($depot['status_verifikasi'] === 'ditolak') {
        $reason = !empty($depot['alasan_penolakan']) ? ' Alasan: ' . e($depot['alasan_penolakan']) : '';
        return '<div class="alert alert-danger">Pengajuan depot ditolak admin.' . $reason . '</div>';
    }
    return '';
}
