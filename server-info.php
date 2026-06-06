<?php
// server-info.php — CEK KEMAMPUAN SERVER HOSTING
// HAPUS file ini setelah selesai!
if (session_status() === PHP_SESSION_NONE) session_start();
// Cek minimal auth
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    // Izinkan akses dengan secret key untuk kemudahan diagnosis
    if (($_GET['key'] ?? '') !== 'warungrafie2024') {
        die('<h3>Akses ditolak. Tambahkan ?key=warungrafie2024 di URL.</h3>');
    }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Server Diagnostic — Warung Rafie</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6 font-sans text-sm">
<div class="max-w-2xl mx-auto space-y-4">

<div class="bg-white rounded-2xl shadow p-5">
    <h1 class="text-lg font-bold mb-1">🔧 Server Diagnostic — Warung Rafie</h1>
    <p class="text-xs text-red-500">⚠️ Hapus file ini setelah diagnosis selesai!</p>
</div>

<?php
function row(string $label, bool $ok, string $detail = ''): void {
    $badge = $ok
        ? '<span class="bg-green-100 text-green-700 text-xs font-bold px-2 py-0.5 rounded-full">✅ OK</span>'
        : '<span class="bg-red-100 text-red-700 text-xs font-bold px-2 py-0.5 rounded-full">❌ MASALAH</span>';
    echo "<div class='flex items-center justify-between py-2 border-b border-gray-50'>";
    echo "<div><p class='font-medium text-gray-800'>{$label}</p>" . ($detail ? "<p class='text-xs text-gray-400'>{$detail}</p>" : "") . "</div>";
    echo $badge . "</div>";
}

function info(string $label, string $value): void {
    echo "<div class='flex items-center justify-between py-2 border-b border-gray-50'>";
    echo "<span class='text-gray-600'>{$label}</span>";
    echo "<span class='font-mono text-gray-900 text-xs'>{$value}</span></div>";
}
?>

<!-- PHP Info -->
<div class="bg-white rounded-2xl shadow p-5">
    <h2 class="font-bold text-gray-700 text-xs uppercase tracking-wide mb-3">PHP Environment</h2>
    <?php
    info('Versi PHP', PHP_VERSION);
    info('OS Server', PHP_OS);
    info('SAPI', PHP_SAPI);
    row('PHP 8.0+ (untuk match expression)', version_compare(PHP_VERSION, '8.0.0', '>='),
        'match() dibutuhkan oleh telegram.php & image compress');
    row('PHP GD Library', extension_loaded('gd'), 'Dibutuhkan untuk auto-kompres gambar');
    ?>
</div>

<!-- Koneksi Keluar -->
<div class="bg-white rounded-2xl shadow p-5">
    <h2 class="font-bold text-gray-700 text-xs uppercase tracking-wide mb-3">Koneksi Keluar (Outbound)</h2>
    <?php
    row('cURL Extension', function_exists('curl_init'), 'Wajib untuk kirim notif Telegram');
    row('allow_url_fopen', (bool)ini_get('allow_url_fopen'), 'Fallback jika cURL gagal');

    // Test koneksi ke Telegram API
    $telegramReachable = false;
    $telegramDetail    = '';
    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.telegram.org');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_NOBODY         => true,
        ]);
        curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        $telegramReachable = ($httpCode > 0 && $httpCode < 500);
        if ($curlErr) {
            $telegramDetail = 'cURL Error: ' . htmlspecialchars($curlErr);
        } else {
            $telegramDetail = 'HTTP Response: ' . $httpCode;
        }
    } else {
        $telegramDetail = 'cURL tidak tersedia';
    }
    row('Akses ke api.telegram.org', $telegramReachable,
        $telegramDetail ?: 'Hosting harus bisa konek ke api.telegram.org:443');

    // Test google.com sebagai referensi
    $googleReachable = false;
    if (function_exists('curl_init')) {
        $ch = curl_init('https://www.google.com');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_NOBODY => true, CURLOPT_SSL_VERIFYPEER => false]);
        curl_exec($ch);
        $googleReachable = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
    }
    row('Akses ke google.com (referensi)', $googleReachable,
        $googleReachable ? 'Internet tersedia' : 'Koneksi internet dari server bermasalah');
    ?>
</div>

<!-- Diagnosa & Solusi -->
<div class="bg-white rounded-2xl shadow p-5">
    <h2 class="font-bold text-gray-700 text-xs uppercase tracking-wide mb-3">Diagnosa Otomatis</h2>
    <?php
    $phpOk      = version_compare(PHP_VERSION, '8.0.0', '>=');
    $curlOk     = function_exists('curl_init');
    $tgOk       = $telegramReachable;

    if (!$phpOk): ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-3 mb-3 text-red-800 text-xs">
        <p class="font-bold">❌ PHP versi terlalu lama (<?= PHP_VERSION ?>)</p>
        <p class="mt-1">Solusi: Di cPanel/panel hosting → PHP Selector → pilih PHP 8.0 atau 8.1</p>
    </div>
    <?php endif; ?>

    <?php if (!$curlOk): ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-3 mb-3 text-red-800 text-xs">
        <p class="font-bold">❌ cURL tidak aktif</p>
        <p class="mt-1">Solusi: Hubungi support hosting untuk mengaktifkan extension cURL</p>
    </div>
    <?php endif; ?>

    <?php if ($curlOk && !$tgOk): ?>
    <div class="bg-orange-50 border border-orange-200 rounded-xl p-3 mb-3 text-orange-800 text-xs">
        <p class="font-bold">🚫 Hosting memblokir koneksi ke api.telegram.org</p>
        <p class="mt-1">Ini penyebab paling umum di hosting gratis (InfinityFree, 000webhost, dll).</p>
        <p class="mt-1 font-semibold">Solusi: Gunakan hosting berbayar, atau pakai Telegram via webhook proxy.</p>
    </div>
    <?php endif; ?>

    <?php if ($phpOk && $curlOk && $tgOk): ?>
    <div class="bg-green-50 border border-green-200 rounded-xl p-3 text-green-800 text-xs">
        <p class="font-bold">✅ Server mendukung notifikasi Telegram</p>
        <p class="mt-1">Jika masih gagal, cek token & chat ID di <a href="/admin/settings.php" class="underline">Pengaturan</a>.</p>
    </div>
    <?php endif; ?>
</div>

<p class="text-center text-xs text-gray-400">
    <a href="/admin/settings.php" class="underline">← Kembali ke Admin</a>
    &nbsp;·&nbsp;
    <a href="/telegram-debug.php" class="underline">→ Telegram Debug</a>
</p>

</div>
</body>
</html>
