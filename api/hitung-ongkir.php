<?php
// api/hitung-ongkir.php
// Backend endpoint untuk kalkulasi ongkir via ORS API
// Flow: Frontend JS → api ini → ORS API → hasil JSON kembali ke frontend
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Support GET (dari toko.php) DAN POST JSON (dari checkout.php)
$userLat = null;
$userLon = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Baca JSON body dari checkout.php
    $body = json_decode(file_get_contents('php://input'), true);
    $userLat = isset($body['lat']) ? (float)$body['lat'] : null;
    $userLon = isset($body['lon']) ? (float)$body['lon'] : null;
} else {
    // Baca GET parameter dari toko.php
    $userLat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $userLon = isset($_GET['lon']) ? (float)$_GET['lon'] : null;
}

if (!$userLat || !$userLon) {
    echo json_encode([
        'success' => false,
        'status'  => 'error',
        'message' => 'Koordinat tidak valid.',
        'pesan'   => 'Koordinat tidak valid.',
    ]);
    exit;
}

$maxJarak   = (float)getSetting($pdo, 'max_jarak_antar', '5');
$minBelanja = (int)getSetting($pdo, 'min_belanja_antar', '20000');

// Hitung jarak via ORS (dengan fallback Haversine)
$jarak           = hitungJarakORS($pdo, $userLat, $userLon);
$jarakFormatted  = round($jarak, 2);

// Hitung ongkir dari DB
$ongkir         = hitungOngkir($pdo, $jarak);
$status         = 'success';
$pesan          = '';
$ongkirFormatted = '';

if ($ongkir === -1) {
    $ongkirFormatted = 'Tidak tersedia';
    $status          = 'diluar_jangkauan';
    $pesan           = "Maaf, lokasi Anda berada di luar jangkauan pengantaran (maks. {$maxJarak} km).";
} else {
    $ongkirFormatted = $ongkir > 0 ? 'Rp ' . number_format($ongkir, 0, ',', '.') : 'Gratis';
    $pesan           = "Jarak {$jarakFormatted} km - Ongkir {$ongkirFormatted}";
}

echo json_encode([
    'success'         => ($status === 'success'),
    'jarak'           => $jarakFormatted,
    'ongkir'          => $ongkir,
    'ongkir_formatted'=> $ongkirFormatted,
    'status'          => $status,
    'message'         => $pesan,
    'pesan'           => $pesan,
    'min_belanja'     => $minBelanja,
    'max_jarak'       => $maxJarak,
]);
