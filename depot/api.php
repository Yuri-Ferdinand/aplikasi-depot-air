<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$ctx = depot_context($conn, true);
$user = $ctx['user'];
$depot = $ctx['depot'];

if ($depot === null) {
    json_response(['success' => false, 'message' => 'Data depot untuk akun ini tidak ditemukan.'], 404);
}

$depotId = (int) $depot['id'];
$userId = (int) $user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// ==================================================
// GET — Detail pesanan & Ekspor CSV (khusus depot ini)
// ==================================================
if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? '');

    if ($action === 'order_detail') {
        $orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($orderId <= 0) {
            json_response(['success' => false, 'message' => 'ID pesanan tidak valid.'], 422);
        }

        $stmt = mysqli_prepare(
            $conn,
            'SELECT p.id, p.kode_pesanan, p.pelanggan_id, p.depot_id,
                    p.nama_penerima, p.nomor_whatsapp_pelanggan, p.alamat_pengiriman,
                    p.catatan, p.kurir, p.metode_pembayaran, p.is_lunas, p.total,
                    p.status, p.created_at, p.updated_at,
                    u.nama AS pelanggan_nama
             FROM pesanan p
             LEFT JOIN users u ON u.id = p.pelanggan_id
             WHERE p.id = ? AND p.depot_id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'ii', $orderId, $depotId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            json_response(['success' => false, 'message' => 'Pesanan tidak ditemukan atau bukan milik depot Anda.'], 404);
        }

        $itemsMap = depot_items_by_order($conn, [$orderId]);
        $itemData = $itemsMap[$orderId] ?? ['galon' => 0, 'gas' => 0, 'items' => [], 'text' => '-'];

        $hStmt = mysqli_prepare(
            $conn,
            'SELECT h.status_lama, h.status_baru, h.peran_pengubah, h.catatan, h.created_at,
                    u.nama AS pengubah_nama
             FROM pesanan_riwayat_status h
             LEFT JOIN users u ON u.id = h.diubah_oleh
             WHERE h.pesanan_id = ?
             ORDER BY h.created_at DESC, h.id DESC'
        );
        mysqli_stmt_bind_param($hStmt, 'i', $orderId);
        mysqli_stmt_execute($hStmt);
        $hRes = mysqli_stmt_get_result($hStmt);
        $statusLabels = order_status_labels();
        $history = [];
        while ($h = mysqli_fetch_assoc($hRes)) {
            $history[] = [
                'status_lama' => $h['status_lama'] !== null ? ($statusLabels[$h['status_lama']] ?? $h['status_lama']) : '-',
                'status_baru' => $statusLabels[$h['status_baru']] ?? $h['status_baru'],
                'pengubah' => (string) ($h['pengubah_nama'] ?? 'Sistem'),
                'peran' => (string) $h['peran_pengubah'],
                'catatan' => (string) ($h['catatan'] ?? ''),
                'created_at' => format_date_id($h['created_at'], true),
            ];
        }
        mysqli_stmt_close($hStmt);

        $view = depot_status_view((string) $order['status']);

        json_response([
            'success' => true,
            'order' => [
                'id' => (int) $order['id'],
                'kode' => depot_order_code($order),
                'pelanggan' => (string) ($order['pelanggan_nama'] ?: $order['nama_penerima']),
                'wa_pelanggan' => (string) $order['nomor_whatsapp_pelanggan'],
                'alamat' => (string) $order['alamat_pengiriman'],
                'catatan' => (string) ($order['catatan'] ?? ''),
                'kurir' => (string) ($order['kurir'] ?: '-'),
                'pembayaran' => (string) $order['metode_pembayaran'],
                'is_lunas' => (int) $order['is_lunas'] === 1,
                'total' => (int) $order['total'],
                'total_formatted' => format_rupiah((int) $order['total']),
                'status' => (string) $order['status'],
                'status_label' => $statusLabels[$order['status']] ?? $view['label'],
                'status_slug' => $view['slug'],
                'tanggal' => format_date_id($order['created_at'], true),
                'item_ringkas' => $itemData['text'],
                'items' => $itemData['items'],
                'history' => $history,
            ],
        ]);
    }

    if ($action === 'export_csv') {
        $statusFilter = strtolower(trim((string) ($_GET['status'] ?? 'semua')));
        $search = trim((string) ($_GET['q'] ?? ''));
        $dateFilter = trim((string) ($_GET['date'] ?? ''));

        $where = ['p.depot_id = ?'];
        $params = [$depotId];
        $types = 'i';

        if (in_array($statusFilter, ['selesai', 'dibatalkan'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $statusFilter;
            $types .= 's';
        } else {
            $where[] = 'p.status IN ("selesai", "dibatalkan")';
        }

        if ($dateFilter !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
            $where[] = 'DATE(p.created_at) = ?';
            $params[] = $dateFilter;
            $types .= 's';
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(p.kode_pesanan LIKE ? OR p.nama_penerima LIKE ? OR u.nama LIKE ? OR p.alamat_pengiriman LIKE ?)';
            array_push($params, $like, $like, $like, $like);
            $types .= 'ssss';
        }

        $sql = 'SELECT p.id, p.kode_pesanan, p.nama_penerima, p.alamat_pengiriman,
                       p.kurir, p.metode_pembayaran, p.total, p.status, p.created_at,
                       u.nama AS pelanggan_nama
                FROM pesanan p
                LEFT JOIN users u ON u.id = p.pelanggan_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.created_at DESC, p.id DESC';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        $ids = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $rows[] = $r;
            $ids[] = (int) $r['id'];
        }
        mysqli_stmt_close($stmt);

        $itemsMap = depot_items_by_order($conn, $ids);
        $statusLabels = order_status_labels();

        $filename = 'riwayat-pengiriman-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'wb');
        // UTF-8 BOM for Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Kode Pesanan', 'Tanggal', 'Pelanggan', 'Alamat', 'Item', 'Total (Rp)', 'Pembayaran', 'Kurir', 'Status']);

        foreach ($rows as $r) {
            $pid = (int) $r['id'];
            $itemText = $itemsMap[$pid]['text'] ?? '-';
            fputcsv($out, [
                csv_safe_cell(depot_order_code($r)),
                csv_safe_cell(format_date_id($r['created_at'], true)),
                csv_safe_cell($r['pelanggan_nama'] ?: $r['nama_penerima']),
                csv_safe_cell($r['alamat_pengiriman']),
                csv_safe_cell($itemText),
                (int) $r['total'],
                csv_safe_cell($r['metode_pembayaran']),
                csv_safe_cell($r['kurir'] ?: '-'),
                csv_safe_cell($statusLabels[$r['status']] ?? $r['status']),
            ]);
        }

        fclose($out);
        exit;
    }

    json_response(['success' => false, 'message' => 'Action GET tidak dikenali.'], 400);
}

// ==================================================
// POST / PATCH / PUT — Ubah status pesanan depot
// ==================================================
if (!in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
    json_response(['success' => false, 'message' => 'Metode HTTP tidak diizinkan.'], 405);
}

$payload = request_payload();
$csrf = extract_csrf_token($payload);
if (!verify_csrf($csrf)) {
    json_response(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

$action = (string) ($payload['action'] ?? $_GET['action'] ?? 'update_status');

if ($action === 'update_status') {
    $orderId = isset($payload['pesanan_id']) ? (int) $payload['pesanan_id'] : (isset($payload['id']) ? (int) $payload['id'] : 0);
    $rawStatus = strtolower(trim((string) ($payload['status'] ?? $payload['status_baru'] ?? '')));
    // Map UI slug aliases to canonical DB enum values
    $newStatus = match ($rawStatus) {
        'dalam-pengiriman' => 'dalam_perjalanan',
        default => $rawStatus,
    };
    $kurir = isset($payload['kurir']) ? trim((string) $payload['kurir']) : null;
    $catatan = trim((string) ($payload['catatan'] ?? ''));

    $statusLabels = order_status_labels();
    $transitions = order_allowed_transitions();

    if ($orderId <= 0 || !isset($statusLabels[$newStatus])) {
        json_response(['success' => false, 'message' => 'ID pesanan atau status tujuan tidak valid.'], 422);
    }

    if ($kurir !== null && mb_strlen($kurir) > 100) {
        $kurir = mb_substr($kurir, 0, 100);
    }
    if (mb_strlen($catatan) > 255) {
        $catatan = mb_substr($catatan, 0, 255);
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, kode_pesanan, depot_id, status, kurir FROM pesanan WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $orderId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            mysqli_rollback($conn);
            json_response(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if ((int) ($order['depot_id'] ?? 0) !== $depotId) {
            mysqli_rollback($conn);
            json_response(['success' => false, 'message' => 'Akses ditolak. Pesanan bukan milik depot Anda.'], 403);
        }

        $oldStatus = (string) $order['status'];
        if ($oldStatus === $newStatus) {
            mysqli_rollback($conn);
            json_response(['success' => false, 'message' => 'Pesanan sudah berada pada status tersebut.'], 409);
        }

        $allowedNext = $transitions[$oldStatus] ?? [];
        if (!in_array($newStatus, $allowedNext, true)) {
            mysqli_rollback($conn);
            $oldLabel = $statusLabels[$oldStatus] ?? $oldStatus;
            $newLabel = $statusLabels[$newStatus] ?? $newStatus;
            json_response([
                'success' => false,
                'message' => 'Urutan status tidak valid: tidak dapat mengubah dari "' . $oldLabel . '" ke "' . $newLabel . '".',
            ], 409);
        }

        $updatedKurir = $kurir !== null && $kurir !== '' ? $kurir : ($order['kurir'] ?? null);
        $isLunasSql = $newStatus === 'selesai' ? ', is_lunas = 1' : '';
        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE pesanan SET status = ?, kurir = ?' . $isLunasSql . ', updated_at = NOW() WHERE id = ? AND depot_id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'ssii', $newStatus, $updatedKurir, $orderId, $depotId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        $noteParam = $catatan !== '' ? $catatan : 'Diperbarui oleh pemilik depot';
        $rolePengubah = 'depot';
        $hStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pesanan_riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, peran_pengubah, catatan, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        mysqli_stmt_bind_param($hStmt, 'ississ', $orderId, $oldStatus, $newStatus, $userId, $rolePengubah, $noteParam);
        mysqli_stmt_execute($hStmt);
        mysqli_stmt_close($hStmt);

        mysqli_commit($conn);

        $view = depot_status_view($newStatus);
        json_response([
            'success' => true,
            'message' => 'Status pesanan ' . depot_order_code($order) . ' diperbarui menjadi ' . ($statusLabels[$newStatus] ?? $newStatus) . '.',
            'order' => [
                'id' => $orderId,
                'status' => $newStatus,
                'status_label' => $view['label'],
                'status_slug' => $view['slug'],
                'kurir' => $updatedKurir ?: '-',
            ],
        ]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[depot/api update_status] ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Gagal memperbarui status pesanan.'], 500);
    }
}

json_response(['success' => false, 'message' => 'Action tidak dikenali.'], 400);
