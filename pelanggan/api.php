<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

$user = pelanggan_context($conn, true);
$userId = (int) $user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

/**
 * Queries Overpass API for nearby water/gas depots with strict timeout.
 * Failures are logged and gracefully return an empty list.
 */
function fetch_overpass_depots(float $lat, float $lng, float $radiusKm): array
{
    $radiusMeters = (int) round(min(3.0, max(0.5, $radiusKm)) * 1000);
    $query = sprintf(
        '[out:json][timeout:4];(node["name"~"depot|air|galon|isi ulang|gas|lpg",i](around:%d,%.6f,%.6f);way["name"~"depot|air|galon|isi ulang|gas|lpg",i](around:%d,%.6f,%.6f););out center 20;',
        $radiusMeters,
        $lat,
        $lng,
        $radiusMeters,
        $lat,
        $lng
    );

    $url = 'https://overpass-api.de/api/interpreter';
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: HydroFlow/1.0\r\n",
            'content' => http_build_query(['data' => $query]),
            'timeout' => 5,
            'ignore_errors' => true,
        ],
    ]);

    $raw = @file_get_contents($url, false, $ctx);
    if (!is_string($raw) || $raw === '') {
        error_log('[Overpass API] Timeout atau gagal terhubung ke Overpass API.');
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || !isset($decoded['elements']) || !is_array($decoded['elements'])) {
        error_log('[Overpass API] Respons JSON tidak valid.');
        return [];
    }

    $results = [];
    foreach ($decoded['elements'] as $el) {
        $tags = is_array($el['tags'] ?? null) ? $el['tags'] : [];
        $name = trim((string) ($tags['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $elLat = isset($el['lat']) ? (float) $el['lat'] : (isset($el['center']['lat']) ? (float) $el['center']['lat'] : null);
        $elLng = isset($el['lon']) ? (float) $el['lon'] : (isset($el['center']['lon']) ? (float) $el['center']['lon'] : null);
        if ($elLat === null || $elLng === null) {
            continue;
        }

        $dist = haversine_km($lat, $lng, $elLat, $elLng);
        if ($dist > $radiusKm) {
            continue;
        }

        $addrParts = array_filter([
            $tags['addr:street'] ?? '',
            $tags['addr:housenumber'] ?? '',
            $tags['addr:suburb'] ?? '',
            $tags['addr:city'] ?? '',
        ]);
        $phoneRaw = (string) ($tags['contact:whatsapp'] ?? $tags['phone'] ?? $tags['contact:phone'] ?? '');
        $phoneNorm = $phoneRaw !== '' ? normalize_whatsapp($phoneRaw) : '';
        if (!is_valid_whatsapp($phoneNorm)) {
            $phoneNorm = null;
        }

        $results[] = [
            'source' => 'openstreetmap',
            'osm_id' => ($el['type'] ?? 'node') . '/' . ($el['id'] ?? ''),
            'depot_id' => null,
            'nama' => $name,
            'alamat' => $addrParts !== [] ? implode(', ', $addrParts) : null,
            'nomor_whatsapp' => $phoneNorm,
            'latitude' => $elLat,
            'longitude' => $elLng,
            'jarak_km' => round($dist, 2),
            'status_operasional' => 'tidak_diketahui',
            'terdaftar' => false,
        ];
    }

    return $results;
}

/**
 * Checks whether an OSM result duplicates an existing database depot.
 */
function is_duplicate_depot(array $dbDepot, array $osmDepot): bool
{
    if ($dbDepot['latitude'] !== null && $dbDepot['longitude'] !== null) {
        $meters = haversine_km(
            (float) $dbDepot['latitude'],
            (float) $dbDepot['longitude'],
            (float) $osmDepot['latitude'],
            (float) $osmDepot['longitude']
        ) * 1000.0;
        if ($meters <= 80.0) {
            return true;
        }
    }

    $a = mb_strtolower(trim((string) $dbDepot['nama']));
    $b = mb_strtolower(trim((string) $osmDepot['nama']));
    if ($a !== '' && $b !== '') {
        similar_text($a, $b, $pct);
        if ($pct >= 82.0) {
            return true;
        }
    }

    return false;
}

// ==================================================
// GET Endpoints
// ==================================================
if ($method === 'GET') {
    $action = (string) ($_GET['action'] ?? '');

    if ($action === 'depot_langganan') {
        $saved = pelanggan_saved_depot($conn, $userId);
        if ($saved === null) {
            json_response(['success' => true, 'depot' => null]);
        }

        $isRegistered = $saved['depot_id'] !== null && ($saved['status_verifikasi'] ?? '') === 'disetujui';
        json_response([
            'success' => true,
            'depot' => [
                'id' => (int) $saved['id'],
                'depot_id' => $saved['depot_id'] !== null ? (int) $saved['depot_id'] : null,
                'nama' => (string) $saved['nama_depot'],
                'nomor_whatsapp' => (string) $saved['nomor_whatsapp'],
                'alamat' => (string) ($saved['depot_alamat'] ?? ''),
                'status_operasional' => $isRegistered ? (string) ($saved['status_operasional'] ?? 'buka') : 'tidak_diketahui',
                'terdaftar' => $isRegistered,
            ],
        ]);
    }

    if ($action === 'depot_produk') {
        $depotId = isset($_GET['depot_id']) ? (int) $_GET['depot_id'] : 0;
        if ($depotId <= 0) {
            json_response(['success' => false, 'message' => 'Depot belum terdaftar. Gunakan pesanan manual.'], 404);
        }

        $dStmt = mysqli_prepare($conn, 'SELECT id FROM depots WHERE id = ? AND status_verifikasi = "disetujui" LIMIT 1');
        mysqli_stmt_bind_param($dStmt, 'i', $depotId);
        mysqli_stmt_execute($dStmt);
        $dRow = mysqli_fetch_assoc(mysqli_stmt_get_result($dStmt));
        mysqli_stmt_close($dStmt);

        if (!$dRow) {
            json_response(['success' => false, 'message' => 'Depot terdaftar tidak ditemukan.'], 404);
        }

        $pStmt = mysqli_prepare(
            $conn,
            'SELECT id, jenis, nama_produk, harga, is_available
             FROM products WHERE depot_id = ? ORDER BY jenis ASC, nama_produk ASC'
        );
        mysqli_stmt_bind_param($pStmt, 'i', $depotId);
        mysqli_stmt_execute($pStmt);
        $res = mysqli_stmt_get_result($pStmt);
        $products = [];
        while ($p = mysqli_fetch_assoc($res)) {
            $products[] = [
                'id' => (int) $p['id'],
                'jenis' => (string) $p['jenis'],
                'nama_produk' => (string) $p['nama_produk'],
                'harga' => (int) $p['harga'],
                'is_available' => (int) $p['is_available'] === 1,
            ];
        }
        mysqli_stmt_close($pStmt);

        json_response(['success' => true, 'products' => $products]);
    }

    if ($action === 'pesanan_detail') {
        $orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($orderId <= 0) {
            json_response(['success' => false, 'message' => 'ID pesanan tidak valid.'], 422);
        }

        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, kode_pesanan, pelanggan_id, depot_id, nama_depot, nomor_whatsapp_depot,
                    nama_penerima, nomor_whatsapp_pelanggan, alamat_pengiriman, catatan,
                    metode_pembayaran, total, status, created_at
             FROM pesanan
             WHERE id = ? AND pelanggan_id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'ii', $orderId, $userId);
        mysqli_stmt_execute($stmt);
        $order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$order) {
            json_response(['success' => false, 'message' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.'], 404);
        }

        $itemsMap = pelanggan_items_by_order($conn, [$orderId]);
        $items = $itemsMap[$orderId] ?? [];
        $ringkas = implode(', ', array_map(static fn(array $it): string => $it['varian'] . ' × ' . $it['jumlah'], $items));
        $statusLabels = order_status_labels();

        json_response([
            'success' => true,
            'order' => [
                'id' => pelanggan_order_code($order),
                'tanggal' => format_date_id($order['created_at'], true),
                'produk' => $ringkas !== '' ? $ringkas : '-',
                'penerima' => (string) $order['nama_penerima'],
                'depot' => (string) $order['nama_depot'],
                'alamat' => (string) $order['alamat_pengiriman'],
                'catatan' => (string) ($order['catatan'] ?: '-'),
                'total' => format_rupiah((int) $order['total']),
                'bayar' => $order['metode_pembayaran'],
                'status' => $statusLabels[$order['status']] ?? (string) $order['status'],
                'items' => $items,
            ],
        ]);
    }

    if ($action === 'pengingat') {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, jenis, nama_item, jumlah, liter, frekuensi_hari, pemakaian_harian,
                    sisa_stok, mode, saluran_whatsapp, saluran_aplikasi, waktu_pengingat, updated_at
             FROM pengingat WHERE pelanggan_id = ? ORDER BY id ASC'
        );
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $items = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $items[] = $r;
        }
        mysqli_stmt_close($stmt);

        json_response(['success' => true, 'pengingat' => $items]);
    }

    json_response(['success' => false, 'message' => 'Action GET tidak dikenali.'], 400);
}

// ==================================================
// POST / PUT / PATCH Endpoints (wajib CSRF)
// ==================================================
if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
    json_response(['success' => false, 'message' => 'Metode HTTP tidak diizinkan.'], 405);
}

$payload = request_payload();
$csrf = extract_csrf_token($payload);
if (!verify_csrf($csrf)) {
    json_response(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

$action = (string) ($payload['action'] ?? $_GET['action'] ?? '');

// 1. Simpan depot langganan
if ($action === 'depot_langganan') {
    $namaDepot = trim((string) ($payload['nama_depot'] ?? ''));
    $wa = normalize_whatsapp((string) ($payload['nomor_whatsapp'] ?? $payload['whatsapp_depot'] ?? ''));

    if (mb_strlen($namaDepot) < 2 || mb_strlen($namaDepot) > 120) {
        json_response(['success' => false, 'message' => 'Nama depot harus 2 sampai 120 karakter.'], 422);
    }
    if (!is_valid_whatsapp($wa)) {
        json_response(['success' => false, 'message' => 'Nomor WhatsApp depot tidak valid. Contoh: 081234567890.'], 422);
    }

    // Cari depot terdaftar berdasarkan nomor WA atau nama
    $dStmt = mysqli_prepare(
        $conn,
        'SELECT id, nama_depot, alamat, no_telepon, status_operasional
         FROM depots
         WHERE status_verifikasi = "disetujui" AND (no_telepon = ? OR LOWER(nama_depot) = LOWER(?))
         LIMIT 1'
    );
    mysqli_stmt_bind_param($dStmt, 'ss', $wa, $namaDepot);
    mysqli_stmt_execute($dStmt);
    $matchedDepot = mysqli_fetch_assoc(mysqli_stmt_get_result($dStmt)) ?: null;
    mysqli_stmt_close($dStmt);

    $matchedId = $matchedDepot !== null ? (int) $matchedDepot['id'] : null;

    // Update depot langganan jika sudah ada untuk pelanggan ini, atau insert baru
    $existing = pelanggan_saved_depot($conn, $userId);
    if ($existing !== null) {
        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE depot_langganan SET nama_depot = ?, nomor_whatsapp = ?, depot_id = ?, updated_at = NOW() WHERE id = ? AND pelanggan_id = ?'
        );
        $exId = (int) $existing['id'];
        mysqli_stmt_bind_param($uStmt, 'ssiii', $namaDepot, $wa, $matchedId, $exId, $userId);
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);
        $savedId = $exId;
    } else {
        $iStmt = mysqli_prepare(
            $conn,
            'INSERT INTO depot_langganan (pelanggan_id, nama_depot, nomor_whatsapp, depot_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(), NOW())'
        );
        mysqli_stmt_bind_param($iStmt, 'issi', $userId, $namaDepot, $wa, $matchedId);
        mysqli_stmt_execute($iStmt);
        $savedId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($iStmt);
    }

    $_SESSION['selected_depot'] = [
        'source' => $matchedId !== null ? 'database' : 'langganan',
        'depot_id' => $matchedId,
        'nama' => $matchedDepot !== null ? (string) $matchedDepot['nama_depot'] : $namaDepot,
        'nomor_whatsapp' => $wa,
        'alamat' => $matchedDepot !== null ? (string) $matchedDepot['alamat'] : '',
        'terdaftar' => $matchedId !== null,
    ];

    json_response([
        'success' => true,
        'message' => 'Depot langganan berhasil disimpan.',
        'depot' => [
            'id' => $savedId,
            'depot_id' => $matchedId,
            'nama' => $_SESSION['selected_depot']['nama'],
            'nomor_whatsapp' => $wa,
            'alamat' => $_SESSION['selected_depot']['alamat'],
            'status_operasional' => $matchedDepot !== null ? (string) $matchedDepot['status_operasional'] : 'tidak_diketahui',
            'terdaftar' => $matchedId !== null,
        ],
    ]);
}

// 2. Cari depot terdekat (Database + OpenStreetMap Overpass, radius maks 3 km)
if ($action === 'depot_terdekat') {
    $lat = isset($payload['latitude']) && is_numeric($payload['latitude']) ? (float) $payload['latitude'] : null;
    $lng = isset($payload['longitude']) && is_numeric($payload['longitude']) ? (float) $payload['longitude'] : null;
    $radius = isset($payload['radius_km']) && is_numeric($payload['radius_km']) ? (float) $payload['radius_km'] : 3.0;

    if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        json_response(['success' => false, 'message' => 'Koordinat lokasi tidak valid.'], 422);
    }
    if ($radius <= 0) {
        $radius = 1.0;
    }
    if ($radius > 3.0) {
        $radius = 3.0; // Batasi radius maksimum menjadi 3 km
    }

    // Ambil depot terverifikasi yang memiliki koordinat valid dari database
    $stmt = mysqli_prepare(
        $conn,
        'SELECT id, nama_depot, alamat, no_telepon, latitude, longitude, status_operasional
         FROM depots
         WHERE status_verifikasi = "disetujui" AND status_operasional <> "tidak_aktif"
           AND latitude IS NOT NULL AND longitude IS NOT NULL
           AND NOT (latitude = 0 AND longitude = 0)'
    );
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $dbResults = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $dLat = (float) $row['latitude'];
        $dLng = (float) $row['longitude'];
        $dist = haversine_km($lat, $lng, $dLat, $dLng);
        if ($dist <= $radius) {
            $dbResults[] = [
                'source' => 'database',
                'depot_id' => (int) $row['id'],
                'osm_id' => null,
                'nama' => (string) $row['nama_depot'],
                'alamat' => (string) $row['alamat'],
                'nomor_whatsapp' => normalize_whatsapp((string) $row['no_telepon']),
                'latitude' => $dLat,
                'longitude' => $dLng,
                'jarak_km' => round($dist, 2),
                'status_operasional' => (string) $row['status_operasional'],
                'terdaftar' => true,
            ];
        }
    }
    mysqli_stmt_close($stmt);

    // Panggil Overpass API dan gabungkan dengan deduplikasi
    $osmResults = fetch_overpass_depots($lat, $lng, $radius);
    $merged = $dbResults;

    foreach ($osmResults as $osm) {
        $matchedIndex = null;
        foreach ($merged as $idx => $existing) {
            if ($existing['terdaftar'] && is_duplicate_depot($existing, $osm)) {
                $matchedIndex = $idx;
                break;
            }
        }

        if ($matchedIndex !== null) {
            $merged[$matchedIndex]['source'] = 'database + openstreetmap';
            if (empty($merged[$matchedIndex]['nomor_whatsapp']) && !empty($osm['nomor_whatsapp'])) {
                $merged[$matchedIndex]['nomor_whatsapp'] = $osm['nomor_whatsapp'];
            }
        } else {
            $merged[] = $osm;
        }
    }

    usort($merged, static fn(array $a, array $b): int => $a['jarak_km'] <=> $b['jarak_km']);
    $merged = array_slice($merged, 0, 25);

    json_response([
        'success' => true,
        'radius_km' => $radius,
        'results' => $merged,
    ]);
}

// 3. Konfirmasi depot pilihan (database atau OSM yang sudah dikonfirmasi WA)
if ($action === 'depot_konfirmasi') {
    $source = strtolower(trim((string) ($payload['source'] ?? '')));

    if ($source === 'database' || $source === 'database + openstreetmap') {
        $depotId = isset($payload['depot_id']) ? (int) $payload['depot_id'] : 0;
        if ($depotId <= 0) {
            json_response(['success' => false, 'message' => 'ID depot tidak valid.'], 422);
        }

        $stmt = mysqli_prepare(
            $conn,
            'SELECT id, nama_depot, alamat, no_telepon, status_operasional
             FROM depots
             WHERE id = ? AND status_verifikasi = "disetujui"
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'i', $depotId);
        mysqli_stmt_execute($stmt);
        $depot = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$depot) {
            json_response(['success' => false, 'message' => 'Depot terdaftar tidak ditemukan atau belum disetujui.'], 404);
        }

        $wa = normalize_whatsapp((string) $depot['no_telepon']);
        if (!is_valid_whatsapp($wa)) {
            json_response(['success' => false, 'message' => 'Nomor WhatsApp depot ini tidak valid.'], 422);
        }

        $_SESSION['selected_depot'] = [
            'source' => 'database',
            'depot_id' => (int) $depot['id'],
            'nama' => (string) $depot['nama_depot'],
            'nomor_whatsapp' => $wa,
            'alamat' => (string) $depot['alamat'],
            'terdaftar' => true,
        ];

        json_response([
            'success' => true,
            'redirect' => 'pesan.php?depot=' . (int) $depot['id'],
            'depot' => $_SESSION['selected_depot'],
        ]);
    }

    if ($source === 'openstreetmap' || $source === 'langganan') {
        $nama = trim((string) ($payload['nama'] ?? ''));
        $wa = normalize_whatsapp((string) ($payload['nomor_whatsapp'] ?? ''));
        $alamat = trim((string) ($payload['alamat'] ?? ''));

        if (mb_strlen($nama) < 2) {
            json_response(['success' => false, 'message' => 'Nama depot wajib dikonfirmasi.'], 422);
        }
        if (!is_valid_whatsapp($wa)) {
            json_response([
                'success' => false,
                'message' => 'Nomor WhatsApp depot belum tersedia atau tidak valid. Masukkan nomor WhatsApp depot untuk melanjutkan.',
            ], 422);
        }

        // Depot OSM / manual TIDAK pernah ditandai sebagai terverifikasi!
        $_SESSION['selected_depot'] = [
            'source' => $source,
            'depot_id' => null,
            'nama' => $nama,
            'nomor_whatsapp' => $wa,
            'alamat' => $alamat,
            'terdaftar' => false,
        ];

        json_response([
            'success' => true,
            'redirect' => 'pesan.php?depot=selected',
            'depot' => $_SESSION['selected_depot'],
        ]);
    }

    json_response(['success' => false, 'message' => 'Sumber depot tidak valid.'], 422);
}

// 4. Siapkan pesanan & teks WhatsApp (harga selalu dihitung ulang di server)
if ($action === 'pesanan_siapkan') {
    $selected = $_SESSION['selected_depot'] ?? null;
    $depotId = isset($payload['depot_id']) && is_numeric($payload['depot_id']) && (int) $payload['depot_id'] > 0
        ? (int) $payload['depot_id']
        : (is_array($selected) && !empty($selected['depot_id']) ? (int) $selected['depot_id'] : null);

    $namaDepot = trim((string) ($payload['nama_depot'] ?? ($selected['nama'] ?? '')));
    $waDepot = normalize_whatsapp((string) ($payload['nomor_whatsapp_depot'] ?? ($selected['nomor_whatsapp'] ?? '')));
    $namaPenerima = trim((string) ($payload['nama_penerima'] ?? ''));
    $waPelanggan = normalize_whatsapp((string) ($payload['nomor_whatsapp_pelanggan'] ?? ''));
    $alamat = trim((string) ($payload['alamat_pengiriman'] ?? ''));
    $catatan = trim((string) ($payload['catatan'] ?? ''));
    $metode = trim((string) ($payload['metode_pembayaran'] ?? ''));
    $rawItems = is_array($payload['items'] ?? null) ? $payload['items'] : [];

    $allowedMethods = ['Tunai', 'COD', 'QRIS'];
    if ($namaPenerima === '' || mb_strlen($namaPenerima) > 120) {
        json_response(['success' => false, 'message' => 'Nama penerima wajib diisi.'], 422);
    }
    if (!is_valid_whatsapp($waPelanggan)) {
        json_response(['success' => false, 'message' => 'Nomor WhatsApp pelanggan tidak valid.'], 422);
    }
    if ($alamat === '') {
        json_response(['success' => false, 'message' => 'Alamat pengiriman wajib diisi.'], 422);
    }
    if (!in_array($metode, $allowedMethods, true)) {
        json_response(['success' => false, 'message' => 'Metode pembayaran tidak valid.'], 422);
    }
    if ($rawItems === []) {
        json_response(['success' => false, 'message' => 'Minimal harus ada satu item pesanan.'], 422);
    }

    // Validasi depot terdaftar di DB jika depot_id diberikan
    $dbProductsById = [];
    $dbProductsByName = [];
    if ($depotId !== null) {
        $dStmt = mysqli_prepare(
            $conn,
            'SELECT id, nama_depot, no_telepon, status_operasional
             FROM depots WHERE id = ? AND status_verifikasi = "disetujui" LIMIT 1'
        );
        mysqli_stmt_bind_param($dStmt, 'i', $depotId);
        mysqli_stmt_execute($dStmt);
        $depotRow = mysqli_fetch_assoc(mysqli_stmt_get_result($dStmt));
        mysqli_stmt_close($dStmt);

        if (!$depotRow) {
            json_response(['success' => false, 'message' => 'Depot terdaftar tidak ditemukan atau belum disetujui.'], 404);
        }

        $namaDepot = (string) $depotRow['nama_depot'];
        $waDepot = normalize_whatsapp((string) $depotRow['no_telepon']);

        $pStmt = mysqli_prepare($conn, 'SELECT id, jenis, nama_produk, harga, is_available FROM products WHERE depot_id = ?');
        mysqli_stmt_bind_param($pStmt, 'i', $depotId);
        mysqli_stmt_execute($pStmt);
        $pRes = mysqli_stmt_get_result($pStmt);
        while ($pr = mysqli_fetch_assoc($pRes)) {
            $dbProductsById[(int) $pr['id']] = $pr;
            $dbProductsByName[mb_strtolower(trim((string) $pr['nama_produk']))] = $pr;
        }
        mysqli_stmt_close($pStmt);
    }

    if ($namaDepot === '' || !is_valid_whatsapp($waDepot)) {
        json_response(['success' => false, 'message' => 'Data nama atau nomor WhatsApp depot tidak valid.'], 422);
    }

    // Katalog default untuk depot manual / OSM (server-side reference, bukan percaya angka buta dari frontend)
    $manualCatalog = [
        'aqua (19l)' => ['jenis' => 'galon', 'nama' => 'Aqua (19L)', 'harga' => 18000],
        'le minerale (19l)' => ['jenis' => 'galon', 'nama' => 'Le Minerale (19L)', 'harga' => 18000],
        'isi ulang air 19l' => ['jenis' => 'galon', 'nama' => 'Isi Ulang Air 19L', 'harga' => 6000],
        'gas melon 3 kg (subsidi)' => ['jenis' => 'gas', 'nama' => 'Gas Melon 3 kg (Subsidi)', 'harga' => 22000],
        'gas lpg 3 kg' => ['jenis' => 'gas', 'nama' => 'Gas LPG 3 kg', 'harga' => 22000],
        'bright gas 12 kg' => ['jenis' => 'gas', 'nama' => 'Bright Gas 12 kg', 'harga' => 200000],
    ];

    $verifiedItems = [];
    $total = 0;

    foreach ($rawItems as $it) {
        if (!is_array($it)) {
            continue;
        }
        $qty = isset($it['jumlah']) && is_numeric($it['jumlah']) ? (int) $it['jumlah'] : 0;
        if ($qty < 1 || $qty > 20) {
            json_response(['success' => false, 'message' => 'Jumlah setiap item harus antara 1 sampai 20.'], 422);
        }

        $productId = isset($it['product_id']) && is_numeric($it['product_id']) ? (int) $it['product_id'] : null;
        $productName = trim((string) ($it['produk'] ?? $it['nama_produk'] ?? ''));

        if ($depotId !== null && $dbProductsById !== []) {
            // Wajib ambil harga dari database, abaikan harga frontend!
            $matched = ($productId !== null && isset($dbProductsById[$productId]))
                ? $dbProductsById[$productId]
                : ($dbProductsByName[mb_strtolower($productName)] ?? null);

            if ($matched === null) {
                json_response(['success' => false, 'message' => 'Produk "' . $productName . '" tidak tersedia di depot ini.'], 422);
            }
            if ((int) $matched['is_available'] !== 1) {
                json_response(['success' => false, 'message' => 'Produk "' . $matched['nama_produk'] . '" sedang habis.'], 409);
            }

            $unitPrice = (int) $matched['harga'];
            $subtotal = $unitPrice * $qty;
            $verifiedItems[] = [
                'product_id' => (int) $matched['id'],
                'jenis_produk' => (string) $matched['jenis'],
                'nama_produk' => (string) $matched['nama_produk'],
                'jumlah' => $qty,
                'harga_satuan' => $unitPrice,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
        } else {
            if ($productName === '') {
                json_response(['success' => false, 'message' => 'Nama produk tidak boleh kosong.'], 422);
            }
            $lookup = $manualCatalog[mb_strtolower($productName)] ?? null;
            $jenis = $lookup !== null
                ? $lookup['jenis']
                : (str_contains(mb_strtolower($productName), 'gas') ? 'gas' : 'galon');
            $unitPrice = $lookup !== null ? (int) $lookup['harga'] : 0;
            $subtotal = $unitPrice * $qty;
            $verifiedItems[] = [
                'product_id' => null,
                'jenis_produk' => $jenis,
                'nama_produk' => $lookup !== null ? $lookup['nama'] : mb_substr($productName, 0, 120),
                'jumlah' => $qty,
                'harga_satuan' => $unitPrice,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
        }
    }

    if ($verifiedItems === []) {
        json_response(['success' => false, 'message' => 'Daftar item pesanan tidak valid.'], 422);
    }

    // Buat teks pesan WhatsApp sesuai docs/backend-flow.md
    $itemLines = [];
    foreach ($verifiedItems as $vi) {
        $priceText = $vi['subtotal'] > 0 ? ' — ' . format_rupiah($vi['subtotal']) : ' (konfirmasi harga)';
        $itemLines[] = '- ' . $vi['jumlah'] . ' x ' . $vi['nama_produk'] . $priceText;
    }

    $lines = [
        'Halo ' . $namaDepot . ',',
        '',
        'Saya ingin memesan melalui Hydro Flow.',
        '',
        'Nama pelanggan: ' . $namaPenerima,
        'WhatsApp pelanggan: ' . $waPelanggan,
        '',
        'Alamat pengiriman:',
        $alamat,
        '',
        'Pesanan:',
        ...$itemLines,
        '',
        'Total: ' . ($total > 0 ? format_rupiah($total) : 'Menunggu konfirmasi depot'),
        'Metode pembayaran: ' . $metode,
        'Catatan: ' . ($catatan !== '' ? $catatan : '-'),
        '',
        'Mohon konfirmasi ketersediaan dan estimasi pengiriman.',
        'Terima kasih.',
    ];
    $waMessage = implode("\n", $lines);
    $waUrl = 'https://wa.me/' . $waDepot . '?text=' . rawurlencode($waMessage);

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO pesanan
             (pelanggan_id, depot_id, nama_depot, nomor_whatsapp_depot, nama_penerima, nomor_whatsapp_pelanggan,
              alamat_pengiriman, catatan, metode_pembayaran, total, pesan_whatsapp, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "disiapkan", NOW(), NOW())'
        );
        mysqli_stmt_bind_param(
            $stmt,
            'iisssssssis',
            $userId,
            $depotId,
            $namaDepot,
            $waDepot,
            $namaPenerima,
            $waPelanggan,
            $alamat,
            $catatan,
            $metode,
            $total,
            $waMessage
        );
        mysqli_stmt_execute($stmt);
        $pesananId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $kodePesanan = 'WP-' . str_pad((string) $pesananId, 5, '0', STR_PAD_LEFT);
        $kStmt = mysqli_prepare($conn, 'UPDATE pesanan SET kode_pesanan = ? WHERE id = ?');
        mysqli_stmt_bind_param($kStmt, 'si', $kodePesanan, $pesananId);
        mysqli_stmt_execute($kStmt);
        mysqli_stmt_close($kStmt);

        $iStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pesanan_item (pesanan_id, product_id, jenis_produk, nama_produk, jumlah, harga_satuan, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($verifiedItems as $vi) {
            mysqli_stmt_bind_param(
                $iStmt,
                'iissiii',
                $pesananId,
                $vi['product_id'],
                $vi['jenis_produk'],
                $vi['nama_produk'],
                $vi['jumlah'],
                $vi['harga_satuan'],
                $vi['subtotal']
            );
            mysqli_stmt_execute($iStmt);
        }
        mysqli_stmt_close($iStmt);

        $hStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pesanan_riwayat_status (pesanan_id, status_lama, status_baru, diubah_oleh, peran_pengubah, catatan, created_at)
             VALUES (?, NULL, "disiapkan", ?, "pelanggan", "Pesanan disiapkan. Menunggu pelanggan mengirim melalui WhatsApp.", NOW())'
        );
        mysqli_stmt_bind_param($hStmt, 'ii', $pesananId, $userId);
        mysqli_stmt_execute($hStmt);
        mysqli_stmt_close($hStmt);

        mysqli_commit($conn);

        json_response([
            'success' => true,
            'pesanan_id' => $pesananId,
            'kode_pesanan' => $kodePesanan,
            'status' => 'disiapkan',
            'status_label' => 'Pesanan disiapkan — Menunggu pelanggan mengirim melalui WhatsApp',
            'total' => $total,
            'pesan_whatsapp' => $waMessage,
            'wa_url' => $waUrl,
        ]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('[pelanggan/api pesanan_siapkan] ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Gagal menyiapkan pesanan. Silakan coba lagi.'], 500);
    }
}

// 5. Simpan pengaturan pengingat stok (manual / otomatis)
if ($action === 'pengingat_simpan') {
    $mode = strtolower(trim((string) ($payload['mode'] ?? 'manual')));
    if (!in_array($mode, ['manual', 'auto'], true)) {
        json_response(['success' => false, 'message' => 'Mode pengingat tidak valid.'], 422);
    }

    $galonCount = isset($payload['galon_count']) && is_numeric($payload['galon_count']) ? (int) $payload['galon_count'] : 0;
    $frequency = isset($payload['frequency']) && is_numeric($payload['frequency']) ? (int) $payload['frequency'] : 0;
    $dailyUsage = isset($payload['daily_usage']) && is_numeric($payload['daily_usage']) ? (int) $payload['daily_usage'] : 1;
    $remainingStock = isset($payload['remaining_stock']) && is_numeric($payload['remaining_stock']) ? (int) $payload['remaining_stock'] : 0;
    $saluranWa = !empty($payload['saluran_whatsapp']) ? 1 : 0;
    $saluranApp = !empty($payload['saluran_aplikasi']) ? 1 : 0;
    $waktu = trim((string) ($payload['reminder_time'] ?? '1 Hari'));
    $allowedTimes = ['1 Hari', '2 Hari', '3 Hari'];

    if ($mode === 'manual' && ($galonCount < 1 || $galonCount > 20)) {
        json_response(['success' => false, 'message' => 'Jumlah galon harus antara 1 sampai 20.'], 422);
    }
    if ($mode === 'manual' && !in_array($frequency, [1, 2, 3, 5, 7, 14], true)) {
        json_response(['success' => false, 'message' => 'Frekuensi pengingat tidak valid.'], 422);
    }
    if ($mode === 'auto' && ($dailyUsage < 1 || $dailyUsage > 20 || $remainingStock < 0 || $remainingStock > 20)) {
        json_response(['success' => false, 'message' => 'Nilai pemakaian harian atau sisa stok tidak valid.'], 422);
    }
    if (!in_array($waktu, $allowedTimes, true)) {
        json_response(['success' => false, 'message' => 'Waktu pengingat tidak valid.'], 422);
    }

    $jumlah = $mode === 'manual' ? $galonCount : max(1, $remainingStock);
    $frek = $mode === 'manual' ? $frequency : max(1, (int) ceil($remainingStock / max(1, $dailyUsage)));

    // Upsert pengingat utama galon milik pelanggan ini
    $cStmt = mysqli_prepare($conn, 'SELECT id FROM pengingat WHERE pelanggan_id = ? AND jenis = "galon" LIMIT 1');
    mysqli_stmt_bind_param($cStmt, 'i', $userId);
    mysqli_stmt_execute($cStmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt)) ?: null;
    mysqli_stmt_close($cStmt);

    if ($existing !== null) {
        $pid = (int) $existing['id'];
        $uStmt = mysqli_prepare(
            $conn,
            'UPDATE pengingat
             SET jumlah = ?, frekuensi_hari = ?, pemakaian_harian = ?, sisa_stok = ?, mode = ?,
                 saluran_whatsapp = ?, saluran_aplikasi = ?, waktu_pengingat = ?, updated_at = NOW()
             WHERE id = ? AND pelanggan_id = ?'
        );
        mysqli_stmt_bind_param(
            $uStmt,
            'iiiisiisii',
            $jumlah,
            $frek,
            $dailyUsage,
            $remainingStock,
            $mode,
            $saluranWa,
            $saluranApp,
            $waktu,
            $pid,
            $userId
        );
        mysqli_stmt_execute($uStmt);
        mysqli_stmt_close($uStmt);
    } else {
        $iStmt = mysqli_prepare(
            $conn,
            'INSERT INTO pengingat
             (pelanggan_id, jenis, nama_item, jumlah, frekuensi_hari, pemakaian_harian, sisa_stok,
              mode, saluran_whatsapp, saluran_aplikasi, waktu_pengingat, created_at, updated_at)
             VALUES (?, "galon", "Air Galon", ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        mysqli_stmt_bind_param(
            $iStmt,
            'iiiiisiis',
            $userId,
            $jumlah,
            $frek,
            $dailyUsage,
            $remainingStock,
            $mode,
            $saluranWa,
            $saluranApp,
            $waktu
        );
        mysqli_stmt_execute($iStmt);
        $pid = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($iStmt);
    }

    // Catat riwayat penjadwalan pengingat
    $saluranLabel = ($saluranWa && $saluranApp) ? 'WhatsApp & Aplikasi' : ($saluranWa ? 'WhatsApp' : ($saluranApp ? 'Aplikasi' : 'Nonaktif'));
    $rStmt = mysqli_prepare(
        $conn,
        'INSERT INTO pengingat_riwayat (pelanggan_id, pengingat_id, jenis, saluran, status, created_at)
         VALUES (?, ?, "Air Galon", ?, "Dijadwalkan", NOW())'
    );
    mysqli_stmt_bind_param($rStmt, 'iis', $userId, $pid, $saluranLabel);
    mysqli_stmt_execute($rStmt);
    mysqli_stmt_close($rStmt);

    json_response(['success' => true, 'message' => 'Pengaturan pengingat berhasil disimpan.']);
}

// 6. Tambah item pengingat custom (validasi duplikat & liter > 0)
if ($action === 'pengingat_tambah') {
    $namaItem = trim((string) ($payload['nama_item'] ?? ''));
    $liter = isset($payload['liter']) && is_numeric($payload['liter']) ? (int) $payload['liter'] : 0;

    if ($namaItem === '' || mb_strlen($namaItem) > 100) {
        json_response(['success' => false, 'message' => 'Nama pengingat wajib diisi (maks 100 karakter).'], 422);
    }
    if ($liter < 1 || $liter > 1000) {
        json_response(['success' => false, 'message' => 'Jumlah liter harus lebih dari 0 (1–1000 liter).'], 422);
    }

    // Cek duplikat untuk pelanggan yang sama
    $dupStmt = mysqli_prepare(
        $conn,
        'SELECT id FROM pengingat WHERE pelanggan_id = ? AND jenis = "custom" AND LOWER(nama_item) = LOWER(?) LIMIT 1'
    );
    mysqli_stmt_bind_param($dupStmt, 'is', $userId, $namaItem);
    mysqli_stmt_execute($dupStmt);
    $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($dupStmt));
    mysqli_stmt_close($dupStmt);

    if ($dup) {
        json_response(['success' => false, 'message' => 'Pengingat dengan nama "' . $namaItem . '" sudah ada.'], 409);
    }

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO pengingat (pelanggan_id, jenis, nama_item, jumlah, liter, frekuensi_hari, mode, created_at, updated_at)
         VALUES (?, "custom", ?, 1, ?, 3, "manual", NOW(), NOW())'
    );
    mysqli_stmt_bind_param($stmt, 'isi', $userId, $namaItem, $liter);
    mysqli_stmt_execute($stmt);
    $newId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    json_response([
        'success' => true,
        'message' => 'Pengingat tambahan berhasil disimpan.',
        'item' => ['id' => $newId, 'nama_item' => $namaItem, 'liter' => $liter],
    ]);
}

if ($action === 'pengingat_hapus') {
    $id = isset($payload['id']) ? (int) $payload['id'] : 0;
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'ID pengingat tidak valid.'], 422);
    }
    $stmt = mysqli_prepare($conn, 'DELETE FROM pengingat WHERE id = ? AND pelanggan_id = ? AND jenis = "custom"');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $userId);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected <= 0) {
        json_response(['success' => false, 'message' => 'Pengingat tidak ditemukan.'], 404);
    }
    json_response(['success' => true, 'message' => 'Pengingat berhasil dihapus.']);
}

// 7. Update profil pelanggan
if ($action === 'profil_update') {
    $nama = trim((string) ($payload['nama'] ?? ''));
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $noHp = normalize_whatsapp((string) ($payload['no_hp'] ?? ''));
    $alamat = trim((string) ($payload['alamat'] ?? ''));
    $jumlahGalonRaw = isset($payload['jumlah_galon']) ? trim((string) $payload['jumlah_galon']) : (string) ($user['jumlah_galon'] ?? 1);
    $password = (string) ($payload['password'] ?? '');
    $confirm = (string) ($payload['password_confirmation'] ?? '');

    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 120) {
        json_response(['success' => false, 'message' => 'Nama lengkap harus 3 sampai 120 karakter.'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['success' => false, 'message' => 'Format email tidak valid.'], 422);
    }
    if (!is_valid_whatsapp($noHp)) {
        json_response(['success' => false, 'message' => 'Nomor WhatsApp / HP tidak valid.'], 422);
    }
    if (!ctype_digit($jumlahGalonRaw) || (int) $jumlahGalonRaw < 0 || (int) $jumlahGalonRaw > 100) {
        json_response(['success' => false, 'message' => 'Jumlah galon yang dimiliki harus antara 0 sampai 100.'], 422);
    }
    $jumlahGalon = (int) $jumlahGalonRaw;
    if ($password !== '') {
        if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
            json_response(['success' => false, 'message' => 'Password baru minimal 8 karakter dan memuat huruf serta angka.'], 422);
        }
        if ($password !== $confirm) {
            json_response(['success' => false, 'message' => 'Konfirmasi password baru tidak sama.'], 422);
        }
    }

    try {
        if ($password !== '') {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(
                $conn,
                'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, jumlah_galon = ?, password = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
            );
            mysqli_stmt_bind_param($stmt, 'ssssisi', $nama, $email, $noHp, $alamat, $jumlahGalon, $hashed, $userId);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                'UPDATE users SET nama = ?, email = ?, no_hp = ?, alamat = ?, jumlah_galon = ?, updated_at = NOW() WHERE id = ? AND role = "pelanggan"'
            );
            mysqli_stmt_bind_param($stmt, 'ssssii', $nama, $email, $noHp, $alamat, $jumlahGalon, $userId);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['name'] = $nama;
        $_SESSION['email'] = $email;

        json_response([
            'success' => true,
            'message' => 'Perubahan profil berhasil disimpan.',
            'user' => ['nama' => $nama, 'email' => $email, 'no_hp' => $noHp, 'alamat' => $alamat, 'jumlah_galon' => $jumlahGalon],
        ]);
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            json_response(['success' => false, 'message' => 'Email tersebut sudah digunakan oleh akun lain.'], 409);
        }
        error_log('[pelanggan/api profil_update] ' . $e->getMessage());
        json_response(['success' => false, 'message' => 'Gagal menyimpan perubahan profil.'], 500);
    }
}

json_response(['success' => false, 'message' => 'Action tidak dikenali.'], 400);
