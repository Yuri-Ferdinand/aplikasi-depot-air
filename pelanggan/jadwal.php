<?php
require_once __DIR__ . '/_bootstrap.php';
$user = pelanggan_context($conn, true);
$id = (int) $user['id'];
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {   // cek yang sudah jatuh tempo
    $res = mysqli_query($conn, "SELECT id, nama_item FROM pengingat
        WHERE pelanggan_id = $id AND jadwal_berikutnya <= NOW()");
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    foreach ($rows as $r) {
        mysqli_query($conn, "UPDATE pengingat SET jadwal_berikutnya =
            IF(sekali = 1, NULL, DATE_ADD(NOW(), INTERVAL GREATEST(frekuensi_hari,1) DAY))
            WHERE id = " . (int) $r['id']);
    }
    exit(json_encode($rows));
}

if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) { http_response_code(403); exit('{}'); }

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$sekali = !empty($in['tes5']) ? 1 : 0;
$menit = $sekali ? 5 : max(1, (int) ($in['frequency'] ?? 1)) * 1440;

mysqli_query($conn, "UPDATE pengingat SET sekali = $sekali,
    jadwal_berikutnya = DATE_ADD(NOW(), INTERVAL $menit MINUTE)
    WHERE pelanggan_id = $id AND jenis = 'galon'");
echo '{"success":true}';