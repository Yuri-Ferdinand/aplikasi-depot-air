<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/init_session.php';
require_once __DIR__ . '/../includes/config.php';

/**
 * Validates logged-in customer against DB and returns user record.
 */
function pelanggan_context(mysqli $conn, bool $isApi = false): array
{
    if ($isApi) {
        $sessionUser = current_user();
        if ($sessionUser === null) {
            json_response(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }
        if ($sessionUser['role'] !== 'pelanggan') {
            json_response(['success' => false, 'message' => 'Akses ditolak. Hanya pelanggan yang diizinkan.'], 403);
        }
    } else {
        require_login('pelanggan');
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt = mysqli_prepare($conn, 'SELECT id, nama, email, no_hp, alamat, jumlah_galon, role, aktif, created_at FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$user || $user['role'] !== 'pelanggan' || (int) $user['aktif'] !== 1) {
        if ($isApi) {
            json_response(['success' => false, 'message' => 'Akun pelanggan tidak aktif atau tidak valid.'], 403);
        }
        $_SESSION = [];
        session_destroy();
        header('Location: ' . APP_BASE_URL . '/auth/login.php');
        exit;
    }

    return $user;
}

function pelanggan_order_code(array $row): string
{
    return !empty($row['kode_pesanan'])
        ? (string) $row['kode_pesanan']
        : 'WP-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT);
}

/**
 * Loads items for customer orders grouped by pesanan_id.
 */
function pelanggan_items_by_order(mysqli $conn, array $orderIds): array
{
    $map = [];
    $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
    if ($orderIds === []) {
        return $map;
    }

    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = mysqli_prepare(
        $conn,
        'SELECT pesanan_id, jenis_produk, nama_produk, jumlah, harga_satuan, subtotal
         FROM pesanan_item
         WHERE pesanan_id IN (' . $placeholders . ')
         ORDER BY id ASC'
    );
    mysqli_stmt_bind_param($stmt, str_repeat('i', count($orderIds)), ...$orderIds);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $pid = (int) $row['pesanan_id'];
        $jenisLabel = $row['jenis_produk'] === 'gas' ? 'Gas LPG' : 'Galon Air';
        $map[$pid][] = [
            'jenis' => (string) $row['jenis_produk'],
            'produk' => $jenisLabel,
            'varian' => (string) $row['nama_produk'],
            'jumlah' => (int) $row['jumlah'],
            'harga_satuan' => (int) $row['harga_satuan'],
            'subtotal' => (int) $row['subtotal'],
        ];
    }
    mysqli_stmt_close($stmt);

    return $map;
}

/**
 * Fetches latest saved subscription depot for a customer.
 */
function pelanggan_saved_depot(mysqli $conn, int $userId): ?array
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT dl.id, dl.nama_depot, dl.nomor_whatsapp, dl.depot_id,
                d.alamat AS depot_alamat, d.status_operasional, d.status_verifikasi
         FROM depot_langganan dl
         LEFT JOIN depots d ON d.id = dl.depot_id
         WHERE dl.pelanggan_id = ?
         ORDER BY dl.updated_at DESC, dl.id DESC
         LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
    mysqli_stmt_close($stmt);
    return $row;
}
