<?php
// includes/functions.php

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

function generateSlug($string) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return $slug;
}

function generateKodeUnik() {
    return rand(1, 300);
}

// Menghitung jarak menggunakan algoritma Haversine
function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Radius bumi dalam km
    
    $latFrom = deg2rad((float)$lat1);
    $lonFrom = deg2rad((float)$lon1);
    $latTo = deg2rad((float)$lat2);
    $lonTo = deg2rad((float)$lon2);
    
    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;
    
    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}

// Menghitung jarak menggunakan OpenRouteService API dengan fallback ke Haversine
function hitungJarakORS($pdo, $userLat, $userLon) {
    if (!function_exists('getSetting')) {
        return hitungJarak(-6.23068101993119, 107.06912066931423, $userLat, $userLon);
    }
    
    $warungLat = (float)getSetting($pdo, 'warung_lat', '-6.23068101993119');
    $warungLon = (float)getSetting($pdo, 'warung_lon', '107.06912066931423');
    $orsApiKey = getSetting($pdo, 'ors_api_key');
    
    $jarak = -1;
    
    if (!empty($orsApiKey)) {
        $url = "https://api.openrouteservice.org/v2/directions/driving-car?api_key={$orsApiKey}&start={$warungLon},{$warungLat}&end={$userLon},{$userLat}";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200 && $response) {
            $data = json_decode($response, true);
            if (isset($data['features'][0]['properties']['summary']['distance'])) {
                $jarak = $data['features'][0]['properties']['summary']['distance'] / 1000;
            }
        }
    }
    
    if ($jarak === -1) {
        $jarak = hitungJarak($warungLat, $warungLon, $userLat, $userLon);
    }
    
    return $jarak;
}

// Menghitung ongkir berdasarkan jarak (baca dari DB, fallback ke hardcoded)
function hitungOngkir($pdo, $jarak) {
    // Jika ada ongkir_per_km, gunakan itu
    try {
        $perKm = (float)getSetting($pdo, 'ongkir_per_km', '');
        if ($perKm > 0) {
            $maxJarak = (float)getSetting($pdo, 'max_jarak_antar', '5');
            if ($jarak > $maxJarak) return -1;
            return (int)ceil($jarak * $perKm);
        }

        // Baca aturan dari tabel shipping_rules
        $rules = $pdo->query(
            "SELECT * FROM shipping_rules WHERE is_active = 1 ORDER BY min_km ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($rules)) {
            foreach ($rules as $rule) {
                if ($jarak >= (float)$rule['min_km'] && $jarak <= (float)$rule['max_km']) {
                    return (int)$rule['ongkir'];
                }
            }
            return -1; // di luar semua range = di luar jangkauan
        }
    } catch (Exception $e) {}

    // Fallback hardcoded jika tabel belum ada
    if ($jarak <= 2.0)  return 1000;
    if ($jarak <= 3.1)  return 2000;
    if ($jarak <= 5.0)  return 3000;
    return -1;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Flash Message System
function setFlashMessage($key, $message, $type = 'success') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type' => $type // success, error, warning, info
    ];
}

function getFlashMessage($key) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'][$key])) {
        $flash = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        
        $typeClass = '';
        if ($flash['type'] == 'success') $typeClass = 'alert-success';
        elseif ($flash['type'] == 'error') $typeClass = 'alert-error';
        elseif ($flash['type'] == 'warning') $typeClass = 'alert-warning';
        else $typeClass = 'alert-info';

        return '<div class="alert ' . $typeClass . ' shadow-lg mb-4">
                  <div>
                    <span>' . $flash['message'] . '</span>
                  </div>
                </div>';
    }
    return '';
}

/**
 * Upload & auto-kompres gambar menggunakan PHP GD Library.
 *
 * Ketentuan:
 *  - Format: JPG, JPEG, PNG, WEBP
 *  - Maks upload: 2 MB
 *  - Jika ukuran > 500 KB → kompres & resize otomatis (maks 1200px lebar)
 *  - Jika ukuran ≤ 500 KB → simpan normal
 *  - Kualitas kompres: 72% (JPEG/WEBP), level 7 (PNG)
 *
 * @param  array  $file           Elemen dari $_FILES
 * @param  string $destinationDir Direktori tujuan (akan dibuat jika belum ada)
 * @return string|false           Nama file hasil upload, atau false jika gagal
 */
function uploadImage(array $file, string $destinationDir)
{
    // ── Validasi dasar ───────────────────────────────────────────────
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $maxBytes    = 2 * 1024 * 1024; // 2 MB
    $compressAt  = 500 * 1024;      // 500 KB
    $maxWidth    = 1200;
    $quality     = 60;              // 0-100 untuk JPEG/WEBP
    $pngLevel    = 7;               // 0-9 untuk PNG (9 = paling kecil)

    $allowedMime = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    $allowedExt  = ['jpg', 'jpeg', 'png', 'webp'];

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = strtolower($file['type']);

    // Validasi format
    if (!in_array($mime, $allowedMime) || !in_array($ext, $allowedExt)) {
        return false;
    }

    // Validasi ukuran maksimal
    if ($file['size'] > $maxBytes) {
        return false;
    }

    // Buat direktori jika belum ada
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0777, true);
    }

    // Nama file unik
    $newFilename = uniqid('img_', true) . '.' . $ext;
    $targetPath  = $destinationDir . '/' . $newFilename;

    // ── Kompres jika perlu ───────────────────────────────────────────
    if ($file['size'] > $compressAt && extension_loaded('gd')) {
        $compressed = _compressImage($file['tmp_name'], $targetPath, $mime, $maxWidth, $quality, $pngLevel);
        if ($compressed) {
            return $newFilename;
        }
        // Jika GD gagal, fall-through ke move_uploaded_file biasa
    }

    // Simpan normal (ukuran ≤ 500 KB atau GD tidak tersedia)
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $newFilename;
    }

    return false;
}

/**
 * Internal: Kompres & resize gambar menggunakan PHP GD.
 *
 * @param  string $srcPath   Path file sumber (tmp_name)
 * @param  string $dstPath   Path file tujuan
 * @param  string $mime      MIME type sumber
 * @param  int    $maxWidth  Lebar maksimal (px)
 * @param  int    $quality   Kualitas JPEG/WEBP (0-100)
 * @param  int    $pngLevel  Kompresi PNG (0-9)
 * @return bool
 */
function _compressImage(string $srcPath, string $dstPath, string $mime, int $maxWidth, int $quality, int $pngLevel): bool
{
    try {
        // Buat resource GD dari sumber
        $src = match ($mime) {
            'image/png'  => @imagecreatefrompng($srcPath),
            'image/webp' => @imagecreatefromwebp($srcPath),
            default      => @imagecreatefromjpeg($srcPath),
        };

        if (!$src) return false;

        $origW = imagesx($src);
        $origH = imagesy($src);

        // Hitung dimensi baru (proporsional)
        if ($origW > $maxWidth) {
            $newW = $maxWidth;
            $newH = (int)round($origH * $maxWidth / $origW);
        } else {
            $newW = $origW;
            $newH = $origH;
        }

        // Buat kanvas baru
        $dst = imagecreatetruecolor($newW, $newH);

        // Pertahankan transparansi untuk PNG & WEBP
        if (in_array($mime, ['image/png', 'image/webp'])) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        }

        // Resize dengan resampling berkualitas tinggi
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        // Simpan ke file tujuan
        $result = match ($mime) {
            'image/png'  => imagepng($dst, $dstPath, $pngLevel),
            'image/webp' => imagewebp($dst, $dstPath, $quality),
            default      => imagejpeg($dst, $dstPath, $quality),
        };

        imagedestroy($src);
        imagedestroy($dst);

        return $result;
    } catch (\Throwable $e) {
        error_log('[Image Compress] ' . $e->getMessage());
        return false;
    }
}

?>
