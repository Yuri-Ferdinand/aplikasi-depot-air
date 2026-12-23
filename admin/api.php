<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$admin = admin_require_api($conn);
$adminId = (int) $admin['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/**
 * Responds either with JSON or with flash message + redirect back to an admin page.
 */
function admin_api_finish(
    bool $success,
    string $message,
    int $statusCode,
    string $redirectFallback,
    array $data = [],
    ?string $tempPassword = null
): never {
    if (admin_wants_json()) {
        $payload = array_merge(['success' => $success, 'message' => $message], $data);
        if ($tempPassword !== null) {
            $payload['temp_password'] = $tempPassword;
        }
        admin_json_response($payload, $statusCode);
    }

    $flashType = $success ? 'success' : ($statusCode === 409 ? 'warning' : 'danger');
    admin_flash_set($flashType, $message, $tempPassword);

    $returnTo = (string) ($_POST['return_to'] ?? $_SERVER['HTTP_REFERER'] ?? $redirectFallback);
    $safeTarget = admin_safe_return_path($returnTo, $redirectFallback);
    header('Location: ' . $safeTarget);
    exit;
}

// ==================================================
// GET — Read-only detail endpoints for modals / API
// ==================================================
if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? '');
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id <= 0) {
        admin_json_response(['success' => false, 'message' => 'ID tidak valid.'], 422);
    }

    if ($action === 'depot_detail') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT d.id, d.owner_id, d.nama_depot, d.deskripsi, d.alamat,
                    d.latitude, d.longitude, d.no_telepon, d.jam_operasional, d.foto_usaha,
                    d.status_verifikasi, d.alasan_penolakan, d.verified_by, d.verified_at,
                    d.status_operasional, d.created_at, d.updated_at,
                    u.nama AS pemilik_nama, u.email AS pemilik_email, u.no_hp AS pemilik_hp, u.aktif AS pemilik_aktif,
                    v.nama AS verifier_nama
             FROM depots d
             INNER JOIN users u ON u.id = d.owner_id
             LEFT JOIN users v ON v.id = d.verified_by
             WHERE d.id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $depot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$depot) {
            admin_json_response(['success' => false, 'message' => 'Depot tidak ditemukan.'], 404);
        }

        $pStmt = mysqli_prepare(
            $conn,
            'SELECT id, jenis, nama_produk, harga, is_available
             FROM products
             WHERE depot_id = ?
             ORDER BY jenis ASC, nama_produk ASC'
        );
        mysqli_stmt_bind_param($pStmt, 'i', $id);
        mysqli_stmt_execute($pStmt);
        $pResult = mysqli_stmt_get_result($pStmt);
        $products = [];
        while ($row = mysqli_fetch_assoc($pResult)) {
            $products[] = [
                'id' => (int) $row['id'],
                'jenis' => (string) $row['jenis'],
                'nama_produk' => (string) $row['nama_produk'],
                'harga' => (int) $row['harga'],
                'is_available' => (int) $row['is_available'] === 1,
            ];
        }
        mysqli_stmt_close($pStmt);

        $lat = $depot['latitude'] !== null ? (float) $depot['latitude'] : null;
        $lng = $depot['longitude'] !== null ? (float) $depot['longitude'] : null;
        $hasCoordinates = ($lat !== null && $lng !== null && ($lat != 0.0 || $lng != 0.0));

        $verifLabels = admin_depot_verification_labels();
        $opLabels = admin_depot_operational_labels();

        admin_json_response([
            'success' => true,
            'depot' => [
                'id' => (int) $depot['id'],
                'kode' => 'DEP-' . str_pad((string) $depot['id'], 3, '0', STR_PAD_LEFT),
                'nama_depot' => (string) $depot['nama_depot'],
                'deskripsi' => (string) ($depot['deskripsi'] ?? ''),
                'alamat' => (string) $depot['alamat'],
                'no_telepon' => (string) $depot['no_telepon'],
                'jam_operasional' => (string) $depot['jam_operasional'],
                'foto_url' => admin_safe_photo_url($depot['foto_usaha']),
                'latitude' => $hasCoordinates ? $lat : null,
                'longitude' => $hasCoordinates ? $lng : null,
                'koordinat_teks' => $hasCoordinates ? sprintf('%.6f, %.6f', $lat, $lng) : 'Belum diatur',
                'status_verifikasi' => (string) $depot['status_verifikasi'],
                'status_verifikasi_label' => $verifLabels[$depot['status_verifikasi']] ?? (string) $depot['status_verifikasi'],
                'alasan_penolakan' => $depot['alasan_penolakan'] !== null ? (string) $depot['alasan_penolakan'] : null,
                'verifier_nama' => $depot['verifier_nama'] !== null ? (string) $depot['verifier_nama'] : null,
                'verified_at' => admin_format_date($depot['verified_at'], true),
                'status_operasional' => (string) $depot['status_operasional'],
                'status_operasional_label' => $opLabels[$depot['status_operasional']] ?? (string) $depot['status_operasional'],
                'created_at' => admin_format_date($depot['created_at'], true),
                'pemilik' => [
                    'id' => (int) $depot['owner_id'],
                    'nama' => (string) $depot['pemilik_nama'],
                    'email' => (string) $depot['pemilik_email'],
                    'no_hp' => (string) $depot['pemilik_hp'],
                    'aktif' => (int) $depot['pemilik_aktif'] === 1,
                ],
                'produk' => $products,
            ],
        ]);
    }

    if ($action === 'user_detail') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.id, u.nama, u.email, u.no_hp, u.alamat, u.role, u.aktif, u.created_at, u.updated_at,
                    (SELECT COUNT(*) FROM depots d WHERE d.owner_id = u.id) AS total_depot,
                    (SELECT COUNT(*) FROM pesanan p WHERE p.pelanggan_id = u.id) AS total_pesanan
             FROM users u
             WHERE u.id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$user) {
            admin_json_response(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }

        if ($user['role'] === 'admin' && (int) $user['id'] !== $adminId) {
            admin_json_response(['success' => false, 'message' => 'Akses detail akun admin lain dibatasi.'], 403);
        }

        $logStmt = mysqli_prepare(
            $conn,
            'SELECT l.aksi, l.detail, l.created_at, a.nama AS admin_nama
             FROM admin_logs l
             LEFT JOIN users a ON a.id = l.admin_id
             WHERE l.target_type = "user" AND l.target_id = ?
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT 5'
        );
        mysqli_stmt_bind_param($logStmt, 'i', $id);
        mysqli_stmt_execute($logStmt);
        $logRes = mysqli_stmt_get_result($logStmt);
        $logs = [];
        while ($row = mysqli_fetch_assoc($logRes)) {
            $logs[] = [
                'aksi' => (string) $row['aksi'],
                'detail' => (string) ($row['detail'] ?? ''),
                'admin_nama' => (string) ($row['admin_nama'] ?? 'Admin'),
                'created_at' => admin_format_date($row['created_at'], true),
            ];
        }
        mysqli_stmt_close($logStmt);

        admin_json_response([
            'success' => true,
            'user' => [
                'id' => (int) $user['id'],
                'kode' => 'USR-' . str_pad((string) $user['id'], 3, '0', STR_PAD_LEFT),
                'nama' => (string) $user['nama'],
                'email' => (string) $user['email'],
                'no_hp' => (string) $user['no_hp'],
                'alamat' => (string) ($user['alamat'] ?? ''),
                'role' => (string) $user['role'],
                'role_label' => match ($user['role']) {
                    'depot' => 'Pemilik Depot',
                    'admin' => 'Administrator',
                    default => 'Pelanggan',
                },
                'aktif' => (int) $user['aktif'] === 1,
                'status_label' => (int) $user['aktif'] === 1 ? 'Aktif' : 'Dinonaktifkan',
                'total_depot' => (int) $user['total_depot'],
                'total_pesanan' => (int) $user['total_pesanan'],
                'created_at' => admin_format_date($user['created_at'], true),
                'updated_at' => admin_format_date($user['updated_at'], true),
                'logs' => $logs,
            ],
        ]);
    }

    if ($action === 'order_detail') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT p.id, p.kode_pesanan, p.pelanggan_id, p.depot_id,
                    p.nama_depot, p.nomor_whatsapp_depot,
                    p.nama_penerima, p.nomor_whatsapp_pelanggan,
                    p.alamat_pengiriman, p.catatan, p.metode_pembayaran,
                    p.total, p.status, p.created_at, p.updated_at,
                    u.nama AS pelanggan_nama, u.email AS pelanggan_email,
                    d.nama_depot AS depot_terdaftar_nama, d.status_verifikasi AS depot_verifikasi
             FROM pesanan p
             LEFT JOIN users u ON u.id = p.pelanggan_id
             LEFT JOIN depots d ON d.id = p.depot_id
             WHERE p.id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            admin_json_response(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
        }

        $iStmt = mysqli_prepare(
            $conn,
            'SELECT id, nama_produk, jumlah, harga_satuan, subtotal
             FROM pesanan_item
             WHERE pesanan_id = ?
             ORDER BY id ASC'
        );
        mysqli_stmt_bind_param($iStmt, 'i', $id);
        mysqli_stmt_execute($iStmt);
        $iRes = mysqli_stmt_get_result($iStmt);
        $items = [];
        while ($row = mysqli_fetch_assoc($iRes)) {
            $items[] = [
                'id' => (int) $row['id'],
                'nama_produk' => (string) $row['nama_produk'],
                'jumlah' => (int) $row['jumlah'],
                'harga_satuan' => (int) $row['harga_satuan'],
                'subtotal' => (int) $row['subtotal'],
            ];
        }
        mysqli_stmt_close($iStmt);

        $hStmt = mysqli_prepare(
            $conn,
            'SELECT h.status_lama, h.status_baru, h.peran_pengubah, h.catatan, h.created_at,
                    u.nama AS pengubah_nama
             FROM pesanan_riwayat_status h
             LEFT JOIN users u ON u.id = h.diubah_oleh
             WHERE h.pesanan_id = ?
             ORDER BY h.created_at DESC, h.id DESC'
        );
        mysqli_stmt_bind_param($hStmt, 'i', $id);
        mysqli_stmt_execute($hStmt);
        $hRes = mysqli_stmt_get_result($hStmt);
        $history = [];
        $statusLabels = admin_order_status_labels();
        while ($row = mysqli_fetch_assoc($hRes)) {
            $oldStatus = $row['status_lama'];
            $newStatus = (string) $row['status_baru'];
            $history[] = [
                'status_lama' => $oldStatus,
                'status_lama_label' => $oldStatus !== null ? ($statusLabels[$oldStatus] ?? $oldStatus) : '-',
                'status_baru' => $newStatus,
                'status_baru_label' => $statusLabels[$newStatus] ?? $newStatus,
                'pengubah_nama' => (string) ($row['pengubah_nama'] ?? 'Sistem'),
                'peran_pengubah' => (string) $row['peran_pengubah'],
                'catatan' => (string) ($row['catatan'] ?? ''),
                'created_at' => admin_format_date($row['created_at'], true),
            ];
        }
        mysqli_stmt_close($hStmt);

        $transitions = admin_order_allowed_transitions();
        $currentStatus = (string) $order['status'];
        $nextOptions = [];
        foreach ($transitions[$currentStatus] ?? [] as $nextKey) {
            $nextOptions[] = [
                'value' => $nextKey,
                'label' => $statusLabels[$nextKey] ?? $nextKey,
            ];
        }

        $kode = !empty($order['kode_pesanan'])
            ? (string) $order['kode_pesanan']
            : 'PSN-' . str_pad((string) $order['id'], 4, '0', STR_PAD_LEFT);

        admin_json_response([
            'success' => true,
            'order' => [
                'id' => (int) $order['id'],
                'kode' => $kode,
                'pelanggan_nama' => (string) ($order['pelanggan_nama'] ?: $order['nama_penerima']),
                'pelanggan_email' => (string) ($order['pelanggan_email'] ?? ''),
                'nama_penerima' => (string) $order['nama_penerima'],
                'wa_pelanggan' => (string) $order['nomor_whatsapp_pelanggan'],
                'depot_id' => $order['depot_id'] !== null ? (int) $order['depot_id'] : null,
                'depot_nama' => (string) ($order['depot_terdaftar_nama'] ?: $order['nama_depot']),
                'depot_terdaftar' => $order['depot_id'] !== null,
                'wa_depot' => (string) $order['nomor_whatsapp_depot'],
                'alamat_pengiriman' => (string) $order['alamat_pengiriman'],
                'catatan' => (string) ($order['catatan'] ?? ''),
                'metode_pembayaran' => (string) $order['metode_pembayaran'],
                'total' => (int) $order['total'],
                'status' => $currentStatus,
                'status_label' => $statusLabels[$currentStatus] ?? $currentStatus,
                'created_at' => admin_format_date($order['created_at'], true),
                'updated_at' => admin_format_date($order['updated_at'], true),
                'items' => $items,
                'history' => $history,
                'allowed_next_statuses' => $nextOptions,
            ],
        ]);
    }

    admin_json_response(['success' => false, 'message' => 'Action GET tidak dikenali.'], 400);
}

// ==================================================
// POST / PUT / PATCH — Mutating admin actions
// ==================================================
if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    admin_json_response(['success' => false, 'message' => 'Metode HTTP tidak diizinkan.'], 405);
}

$payload = admin_request_data();
$csrfToken = admin_extract_csrf_token($payload);
$action = (string) ($payload['action'] ?? $_GET['action'] ?? '');

if (!admin_verify_csrf($csrfToken)) {
    $fallback = match ($action) {
        'depot_operational_status' => 'depot_checked.php',
        'toggle_user_status', 'reset_user_password' => 'pengguna.php',
        'update_order_status' => 'pesanan.php',
        default => 'dashboard.php',
    };
    admin_api_finish(false, 'Token keamanan (CSRF) tidak valid atau kedaluwarsa. Muat ulang halaman lalu coba lagi.', 403, $fallback);
}

// --------------------------------------------------
// 1. Approval / Rejection Depot (admin/dashboard.php)
// --------------------------------------------------
if ($action === 'verify_depot') {
    $depotId = isset($payload['depot_id']) ? (int) $payload['depot_id'] : 0;
    $rawDecision = strtolower(trim((string) ($payload['decision'] ?? '')));
    $decision = match ($rawDecision) {
        'approve', 'disetujui' => 'disetujui',
        'reject', 'ditolak' => 'ditolak',
        default => '',
    };
    $reason = trim((string) ($payload['alasan_penolakan'] ?? ''));

    if ($depotId <= 0 || $decision === '') {
        admin_api_finish(false, 'Data pengajuan atau keputusan verifikasi tidak valid.', 422, 'dashboard.php');
    }

    if (mb_strlen($reason) > 255) {
        $reason = mb_substr($reason, 0, 255);
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, nama_depot, status_verifikasi FROM depots WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $depotId);
        mysqli_stmt_execute($stmt);
        $depot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$depot) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Pengajuan depot tidak ditemukan.', 404, 'dashboard.php');
        }

        if ($depot['status_verifikasi'] === $decision) {
            mysqli_rollback($conn);
            $label = $decision === 'disetujui' ? 'disetujui' : 'ditolak';
            admin_api_finish(
                false,
                'Aksi dibatalkan: "' . $depot['nama_depot'] . '" sudah berstatus ' . $label . '.',
                409,
                'dashboard.php'
            );
        }

        $reasonParam = $decision === 'ditolak' && $reason !== '' ? $reason : null;
        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE depots
             SET status_verifikasi = ?, alasan_penolakan = ?, verified_by = ?, verified_at = NOW(), updated_at = NOW()
             WHERE id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'ssii', $decision, $reasonParam, $adminId, $depotId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        $logAction = $decision === 'disetujui' ? 'approve_depot' : 'reject_depot';
        $logDetail = sprintf(
            'Status verifikasi %s diubah dari "%s" menjadi "%s"%s',
            $depot['nama_depot'],
            $depot['status_verifikasi'],
            $decision,
            $reasonParam !== null ? ' (Alasan: ' . $reasonParam . ')' : ''
        );
        admin_log_action($conn, $adminId, $logAction, 'depot', $depotId, $logDetail);

        mysqli_commit($conn);

        $msg = $decision === 'disetujui'
            ? 'Depot "' . $depot['nama_depot'] . '" berhasil disetujui.'
            : 'Pengajuan depot "' . $depot['nama_depot'] . '" telah ditolak.';

        admin_api_finish(true, $msg, 200, 'dashboard.php', [
            'depot_id' => $depotId,
            'status_verifikasi' => $decision,
            'verified_by' => $adminId,
        ]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[admin/api verify_depot] ' . $e->getMessage());
        admin_api_finish(false, 'Terjadi kesalahan saat memproses verifikasi depot.', 500, 'dashboard.php');
    }
}

// --------------------------------------------------
// 2. Operational Status Depot (admin/depot_checked.php)
//    Strictly separated from status_verifikasi!
// --------------------------------------------------
if ($action === 'depot_operational_status') {
    $depotId = isset($payload['depot_id']) ? (int) $payload['depot_id'] : 0;
    $newStatus = strtolower(trim((string) ($payload['status_operasional'] ?? '')));
    $allowedOp = ['buka', 'tutup', 'tidak_aktif'];

    if ($depotId <= 0 || !in_array($newStatus, $allowedOp, true)) {
        admin_api_finish(false, 'ID depot atau status operasional tidak valid.', 422, 'depot_checked.php');
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, nama_depot, status_verifikasi, status_operasional FROM depots WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $depotId);
        mysqli_stmt_execute($stmt);
        $depot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$depot) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Depot tidak ditemukan.', 404, 'depot_checked.php');
        }

        if ($depot['status_operasional'] === $newStatus) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Status operasional depot sudah "' . $newStatus . '".', 409, 'depot_checked.php');
        }

        // Only update status_operasional — NEVER modify status_verifikasi!
        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE depots SET status_operasional = ?, updated_at = NOW() WHERE id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'si', $newStatus, $depotId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        $logDetail = sprintf(
            'Status operasional %s diubah dari "%s" menjadi "%s" (status_verifikasi tetap "%s")',
            $depot['nama_depot'],
            $depot['status_operasional'],
            $newStatus,
            $depot['status_verifikasi']
        );
        admin_log_action($conn, $adminId, 'ubah_operasional_depot', 'depot', $depotId, $logDetail);

        mysqli_commit($conn);

        $labels = admin_depot_operational_labels();
        admin_api_finish(
            true,
            'Status operasional "' . $depot['nama_depot'] . '" diubah menjadi ' . ($labels[$newStatus] ?? $newStatus) . '.',
            200,
            'depot_checked.php',
            [
                'depot_id' => $depotId,
                'status_operasional' => $newStatus,
                'status_verifikasi' => (string) $depot['status_verifikasi'],
            ]
        );
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[admin/api depot_operational_status] ' . $e->getMessage());
        admin_api_finish(false, 'Terjadi kesalahan saat mengubah status operasional depot.', 500, 'depot_checked.php');
    }
}

// --------------------------------------------------
// 3. Activate / Deactivate User (admin/pengguna.php)
// --------------------------------------------------
if ($action === 'toggle_user_status') {
    $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;
    $targetAktifRaw = $payload['aktif'] ?? null;

    if ($userId <= 0 || ($targetAktifRaw !== '0' && $targetAktifRaw !== '1' && $targetAktifRaw !== 0 && $targetAktifRaw !== 1)) {
        admin_api_finish(false, 'Data pengguna atau target status tidak valid.', 422, 'pengguna.php');
    }

    $targetAktif = (int) $targetAktifRaw;

    if ($userId === $adminId) {
        admin_api_finish(false, 'Admin tidak dapat mengubah status aktif akunnya sendiri.', 403, 'pengguna.php');
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, nama, email, role, aktif FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$user) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Pengguna tidak ditemukan.', 404, 'pengguna.php');
        }

        if ($user['role'] === 'admin') {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Tidak diizinkan mengubah akun admin lain tanpa otorisasi khusus.', 403, 'pengguna.php');
        }

        if ((int) $user['aktif'] === $targetAktif) {
            mysqli_rollback($conn);
            $label = $targetAktif === 1 ? 'aktif' : 'dinonaktifkan';
            admin_api_finish(false, 'Akun "' . $user['nama'] . '" sudah berstatus ' . $label . '.', 409, 'pengguna.php');
        }

        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE users SET aktif = ?, updated_at = NOW() WHERE id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'ii', $targetAktif, $userId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        $logAction = $targetAktif === 1 ? 'aktifkan_user' : 'nonaktifkan_user';
        $logDetail = sprintf(
            'Akun %s (%s, role: %s) diubah menjadi %s',
            $user['nama'],
            $user['email'],
            $user['role'],
            $targetAktif === 1 ? 'aktif' : 'dinonaktifkan'
        );
        admin_log_action($conn, $adminId, $logAction, 'user', $userId, $logDetail);

        mysqli_commit($conn);

        $msg = $targetAktif === 1
            ? 'Akun "' . $user['nama'] . '" berhasil diaktifkan kembali.'
            : 'Akun "' . $user['nama'] . '" berhasil dinonaktifkan.';

        admin_api_finish(true, $msg, 200, 'pengguna.php', [
            'user_id' => $userId,
            'aktif' => $targetAktif,
        ]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[admin/api toggle_user_status] ' . $e->getMessage());
        admin_api_finish(false, 'Terjadi kesalahan saat mengubah status pengguna.', 500, 'pengguna.php');
    }
}

// --------------------------------------------------
// 4. Reset User Password (admin/pengguna.php)
// --------------------------------------------------
if ($action === 'reset_user_password') {
    $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;

    if ($userId <= 0) {
        admin_api_finish(false, 'ID pengguna tidak valid.', 422, 'pengguna.php');
    }

    if ($userId === $adminId) {
        admin_api_finish(false, 'Gunakan halaman profil untuk mengganti password akun sendiri.', 403, 'pengguna.php');
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, nama, email, role FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$user) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Pengguna tidak ditemukan.', 404, 'pengguna.php');
        }

        if ($user['role'] === 'admin') {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Tidak diizinkan mereset password akun admin lain tanpa otorisasi khusus.', 403, 'pengguna.php');
        }

        $tempPassword = admin_generate_temp_password(12);
        $hashed = password_hash($tempPassword, PASSWORD_DEFAULT);

        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'si', $hashed, $userId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        // NEVER log the plaintext password or hash!
        $logDetail = sprintf('Password akun %s (%s) direset oleh admin.', $user['nama'], $user['email']);
        admin_log_action($conn, $adminId, 'reset_password_user', 'user', $userId, $logDetail);

        mysqli_commit($conn);

        admin_api_finish(
            true,
            'Password untuk "' . $user['nama'] . '" berhasil direset.',
            200,
            'pengguna.php',
            ['user_id' => $userId],
            $tempPassword
        );
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[admin/api reset_user_password] ' . $e->getMessage());
        admin_api_finish(false, 'Terjadi kesalahan saat mereset password pengguna.', 500, 'pengguna.php');
    }
}

// --------------------------------------------------
// 5. Update Order Status (admin/pesanan.php)
// --------------------------------------------------
if ($action === 'update_order_status') {
    $pesananId = isset($payload['pesanan_id']) ? (int) $payload['pesanan_id'] : 0;
    $newStatus = strtolower(trim((string) ($payload['status_baru'] ?? '')));
    $catatan = trim((string) ($payload['catatan'] ?? ''));
    if (mb_strlen($catatan) > 255) {
        $catatan = mb_substr($catatan, 0, 255);
    }

    $statusLabels = admin_order_status_labels();
    $transitions = admin_order_allowed_transitions();

    if ($pesananId <= 0 || !array_key_exists($newStatus, $statusLabels)) {
        admin_api_finish(false, 'ID pesanan atau status baru tidak valid.', 422, 'pesanan.php');
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, kode_pesanan, status FROM pesanan WHERE id = ? LIMIT 1 FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmt, 'i', $pesananId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            mysqli_rollback($conn);
            admin_api_finish(false, 'Pesanan tidak ditemukan.', 404, 'pesanan.php');
        }

        $oldStatus = (string) $order['status'];
        $allowedNext = $transitions[$oldStatus] ?? [];

        if (!in_array($newStatus, $allowedNext, true)) {
            mysqli_rollback($conn);
            $oldLabel = $statusLabels[$oldStatus] ?? $oldStatus;
            $newLabel = $statusLabels[$newStatus] ?? $newStatus;
            admin_api_finish(
                false,
                'Perubahan status dari "' . $oldLabel . '" ke "' . $newLabel . '" tidak diizinkan oleh aturan operasional.',
                409,
                'pesanan.php'
            );
        }

        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE pesanan SET status = ?, updated_at = NOW() WHERE id = ?'
        );
        mysqli_stmt_bind_param($uStmt, 'si', $newStatus, $pesananId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);

        $noteParam = $catatan !== '' ? $catatan : 'Diperbarui oleh admin';
        $rolePengubah = 'admin';
        $hStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pesanan_riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, peran_pengubah, catatan, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())'
        );
        mysqli_stmt_bind_param($hStmt, 'ississ', $pesananId, $oldStatus, $newStatus, $adminId, $rolePengubah, $noteParam);
        mysqli_stmt_execute($hStmt);
        mysqli_stmt_close($hStmt);

        $kode = !empty($order['kode_pesanan'])
            ? (string) $order['kode_pesanan']
            : 'PSN-' . str_pad((string) $order['id'], 4, '0', STR_PAD_LEFT);
        $logDetail = sprintf(
            'Status pesanan %s diubah dari "%s" menjadi "%s" (%s)',
            $kode,
            $oldStatus,
            $newStatus,
            $noteParam
        );
        admin_log_action($conn, $adminId, 'ubah_status_pesanan', 'pesanan', $pesananId, $logDetail);

        mysqli_commit($conn);

        admin_api_finish(
            true,
            'Status pesanan ' . $kode . ' berhasil diperbarui menjadi "' . ($statusLabels[$newStatus] ?? $newStatus) . '".',
            200,
            'pesanan.php',
            [
                'pesanan_id' => $pesananId,
                'status_lama' => $oldStatus,
                'status_baru' => $newStatus,
            ]
        );
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[admin/api update_order_status] ' . $e->getMessage());
        admin_api_finish(false, 'Terjadi kesalahan saat memperbarui status pesanan.', 500, 'pesanan.php');
    }
}

admin_api_finish(false, 'Action tidak dikenali.', 400, 'dashboard.php');
