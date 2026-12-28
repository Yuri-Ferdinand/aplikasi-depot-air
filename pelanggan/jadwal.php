<?php
require_once __DIR__ . '/_bootstrap.php';
$user = pelanggan_context($conn);
$id = (int) $user['id'];
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {   // cek notifikasi aplikasi
    $res = mysqli_query($conn, "SELECT id, nama_item FROM pengingat WHERE pelanggan_id = $id AND app_pending = 1");
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_query($conn, "UPDATE pengingat SET app_pending = 0 WHERE pelanggan_id = $id");
    exit(json_encode($rows));
}

if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(403); exit('{}'); }

// sesuaikan kalau nama kolom nomor HP lu beda
$wa = preg_replace('/\D/', '', (string) ($user['no_hp'] ?? $user['nomor_whatsapp'] ?? $user['telepon'] ?? ''));
if ($wa === '') { http_response_code(422); exit('{"message":"Nomor WA pelanggan tidak ditemukan"}'); }

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$auto = ($in['mode'] ?? '') === 'auto';
$sekali = $auto || !empty($in['tes5']) ? 1 : 0;

if ($auto) {
    $hari = intdiv((int) $in['daily_usage'] > 0 ? (int) $in['remaining_stock'] : 0, max(1, (int) $in['daily_usage']));
    $menit = max(0, $hari - (int) $in['reminder_time']) * 1440;
} else {
    $menit = !empty($in['tes5']) ? 5 : max(1, (int) $in['frequency']) * 1440;
}

$stmt = mysqli_prepare($conn, "UPDATE pengingat SET no_wa = ?, sekali = ?, app_pending = 0,
    jadwal_berikutnya = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE pelanggan_id = ? AND jenis = 'galon'");
mysqli_stmt_bind_param($stmt, 'siii', $wa, $sekali, $menit, $id);
mysqli_stmt_execute($stmt);
echo '{"success":true}';