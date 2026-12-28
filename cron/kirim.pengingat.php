<?php
if (PHP_SAPI !== 'cli') exit;
$conn = mysqli_connect('localhost', 'root', '', 'NAMA_DATABASE');
$token = 'TOKEN_FONNTE';

$res = mysqli_query($conn, "SELECT * FROM pengingat WHERE jadwal_berikutnya <= NOW()");
foreach (mysqli_fetch_all($res, MYSQLI_ASSOC) as $r) {
    $id = (int) $r['id'];
    mysqli_query($conn, "UPDATE pengingat SET app_pending = saluran_aplikasi,
        jadwal_berikutnya = IF(sekali = 1, NULL, DATE_ADD(NOW(), INTERVAL GREATEST(frekuensi_hari,1) DAY))
        WHERE id = $id");
    if (!$r['saluran_whatsapp']) continue;

    $ch = curl_init('https://api.fonnte.com/send');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ["Authorization: $token"],
        CURLOPT_POSTFIELDS => ['target' => $r['no_wa'],
            'message' => "Halo, waktunya isi ulang {$r['nama_item']}."],
    ]);
    echo "ID $id: " . curl_exec($ch) . PHP_EOL;
}