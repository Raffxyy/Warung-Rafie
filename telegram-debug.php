<?php
// telegram-debug.php — Halaman diagnostik Telegram Bot
// HAPUS file ini setelah selesai testing!
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Proteksi: hanya admin
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    die('<h3>Akses ditolak. Hanya admin yang boleh mengakses halaman ini.</h3>');
}

// Ambil settings
$botToken = getSetting($pdo, 'telegram_bot_token', '');
$chatId   = getSetting($pdo, 'telegram_chat_id', '');

// Handle test kirim
$testResult = null;
$rawResponse = '';
$curlErr = '';
$httpCode = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $testToken  = trim($_POST['token'] ?? $botToken);
    $testChatId = trim($_POST['chat_id'] ?? $chatId);
    $testMsg    = $_POST['pesan'] ?? "✅ <b>Tes dari Warung Rafie</b>\n\nJika pesan ini muncul, konfigurasi bot berhasil!\n⏰ " . date('d/m/Y H:i:s');

    if (empty($testToken) || empty($testChatId)) {
        $testResult  = 'error';
        $rawResponse = 'Token atau Chat ID kosong!';
    } elseif (!function_exists('curl_init') && !ini_get('allow_url_fopen')) {
        $testResult  = 'error';
        $rawResponse = 'cURL tidak tersedia dan allow_url_fopen dinonaktifkan di server ini!';
    } else {
        require_once __DIR__ . '/includes/telegram.php';
        // Kirim langsung pakai token dari form (bukan DB) — sama dengan behavior debug page
        $ok = sendTelegramNotificationDirect($testToken, $testChatId, $testMsg);
        $testResult  = $ok ? 'ok' : 'error';
        $rawResponse = $ok ? 'Berhasil terkirim!' : 'Gagal — cek error_log PHP server untuk detail.';
        $httpCode    = $ok ? 200 : 0;
    }
}

// Cek fitur server
$curlOk  = function_exists('curl_init');
$sslOk   = in_array('ssl', stream_get_transports());
$tokenMasked = $botToken ? substr($botToken, 0, 10) . '...' . substr($botToken, -6) : '(kosong)';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Telegram Bot Debug — Warung Rafie</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://cdn.jsdelivr.net/npm/daisyui@4.7.2/dist/full.min.css" rel="stylesheet">
</head>
<body class="bg-slate-100 min-h-screen p-4 font-sans">
<div class="max-w-2xl mx-auto space-y-4">

    <div class="bg-white rounded-2xl shadow p-5">
        <h1 class="text-xl font-bold text-gray-900 mb-1">🤖 Telegram Bot — Diagnostik</h1>
        <p class="text-xs text-red-500 font-medium">⚠️ Hapus file <code>telegram-debug.php</code> setelah selesai testing!</p>
    </div>

    <!-- Status Server -->
    <div class="bg-white rounded-2xl shadow p-5 space-y-3">
        <h2 class="font-bold text-gray-700 text-sm uppercase tracking-wide">Status Server</h2>
        <div class="grid grid-cols-1 gap-2 text-sm">
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <span>PHP cURL Extension</span>
                <span class="badge <?= $curlOk ? 'badge-success' : 'badge-error' ?> text-white">
                    <?= $curlOk ? '✅ Aktif' : '❌ Tidak Tersedia' ?>
                </span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <span>SSL / HTTPS Support</span>
                <span class="badge <?= $sslOk ? 'badge-success' : 'badge-warning' ?> text-white">
                    <?= $sslOk ? '✅ Tersedia' : '⚠️ Tidak Terdeteksi' ?>
                </span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <span>PHP Version</span>
                <span class="font-mono text-gray-600"><?= PHP_VERSION ?></span>
            </div>
        </div>
    </div>

    <!-- Konfigurasi dari DB -->
    <div class="bg-white rounded-2xl shadow p-5 space-y-3">
        <h2 class="font-bold text-gray-700 text-sm uppercase tracking-wide">Konfigurasi Tersimpan di DB</h2>
        <div class="grid grid-cols-1 gap-2 text-sm">
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <span>Bot Token</span>
                <span class="font-mono <?= $botToken ? 'text-green-700' : 'text-red-500 font-bold' ?>">
                    <?= $botToken ? htmlspecialchars($tokenMasked) : '❌ KOSONG' ?>
                </span>
            </div>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-xl">
                <span>Chat ID</span>
                <span class="font-mono <?= $chatId ? 'text-green-700' : 'text-red-500 font-bold' ?>">
                    <?= $chatId ? htmlspecialchars($chatId) : '❌ KOSONG' ?>
                </span>
            </div>
            <?php if (!$botToken || !$chatId): ?>
            <div class="bg-red-50 border border-red-200 rounded-xl p-3 text-red-700 text-xs">
                ❌ Token atau Chat ID belum tersimpan di database. Pastikan sudah simpan di halaman 
                <a href="/admin/settings.php" class="underline font-bold">Pengaturan Toko → Telegram</a>.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Test Kirim -->
    <div class="bg-white rounded-2xl shadow p-5">
        <h2 class="font-bold text-gray-700 text-sm uppercase tracking-wide mb-4">Uji Kirim Pesan</h2>

        <?php if ($testResult === 'ok'): ?>
        <div class="alert alert-success text-white mb-4">
            ✅ Pesan berhasil terkirim! HTTP <?= $httpCode ?>
        </div>
        <?php elseif ($testResult === 'error'): ?>
        <div class="alert alert-error mb-4">
            <div>
                <p class="font-bold">❌ Gagal mengirim pesan</p>
                <?php if ($curlErr): ?>
                <p class="text-xs mt-1">cURL Error (<?= $curlErrNo ?? '' ?>): <code><?= htmlspecialchars($curlErr) ?></code></p>
                <?php endif; ?>
                <?php if ($httpCode): ?>
                <p class="text-xs mt-1">HTTP Status: <code><?= $httpCode ?></code></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($testResult !== null && $rawResponse): ?>
        <div class="bg-gray-900 text-green-300 rounded-xl p-4 text-xs font-mono mb-4 overflow-x-auto">
            <p class="text-gray-500 mb-1">Raw Response dari Telegram:</p>
            <?php
                $decoded = json_decode($rawResponse, true);
                echo htmlspecialchars($decoded ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $rawResponse);
            ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-3">
            <div class="form-control">
                <label class="label pb-1"><span class="label-text font-semibold">Bot Token</span></label>
                <input type="text" name="token" value="<?= htmlspecialchars($botToken) ?>"
                       class="input input-bordered input-sm font-mono text-xs w-full"
                       placeholder="Paste token bot Anda...">
            </div>
            <div class="form-control">
                <label class="label pb-1"><span class="label-text font-semibold">Chat ID</span></label>
                <input type="text" name="chat_id" value="<?= htmlspecialchars($chatId) ?>"
                       class="input input-bordered input-sm font-mono w-full"
                       placeholder="-100xxxxxxxxxx atau 123456789">
            </div>
            <div class="form-control">
                <label class="label pb-1"><span class="label-text font-semibold">Pesan Test</span></label>
                <textarea name="pesan" rows="3"
                          class="textarea textarea-bordered font-mono text-xs w-full">✅ Test notifikasi dari Warung Rafie — <?= date('d/m/Y H:i:s') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary text-white w-full">
                📨 Kirim Test Sekarang
            </button>
        </form>
    </div>

    <!-- Panduan Troubleshoot -->
    <div class="bg-white rounded-2xl shadow p-5">
        <h2 class="font-bold text-gray-700 text-sm uppercase tracking-wide mb-3">Panduan Troubleshoot</h2>
        <div class="space-y-3 text-sm text-gray-600">
            <div class="p-3 bg-yellow-50 border border-yellow-100 rounded-xl">
                <p class="font-semibold text-yellow-800">📌 Cara dapatkan Chat ID yang benar:</p>
                <ol class="list-decimal list-inside mt-1 text-xs space-y-1">
                    <li>Kirim pesan apa saja ke bot Anda terlebih dahulu</li>
                    <li>Buka URL: <code class="bg-yellow-100 px-1 rounded">https://api.telegram.org/bot<strong>TOKEN</strong>/getUpdates</code></li>
                    <li>Cari nilai <code>message.chat.id</code> dari response JSON</li>
                    <li>Untuk <strong>grup</strong>: tambahkan bot ke grup → cek getUpdates → id biasanya <strong>negatif</strong> (misal -123456789)</li>
                </ol>
            </div>
            <div class="p-3 bg-blue-50 border border-blue-100 rounded-xl text-xs space-y-1">
                <p class="font-semibold text-blue-800">📌 Penyebab umum gagal:</p>
                <p>• Token salah / expired → buat ulang via @BotFather</p>
                <p>• Chat ID negatif untuk grup → pastikan bot sudah dijadikan member grup</p>
                <p>• Hosting blokir koneksi keluar ke api.telegram.org → hubungi hosting</p>
                <p>• cURL tidak aktif di server → hubungi hosting untuk aktifkan</p>
            </div>
        </div>
    </div>

    <p class="text-center text-xs text-gray-400 pb-4">
        <a href="/admin/settings.php" class="underline">← Kembali ke Pengaturan Admin</a>
    </p>
</div>
</body>
</html>
