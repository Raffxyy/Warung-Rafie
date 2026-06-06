<?php
// includes/telegram.php
// Fungsi notifikasi Telegram Bot — Token disimpan aman di backend saja

/**
 * Kirim pesan teks ke Telegram via Bot API.
 * Menggunakan parse_mode HTML agar bisa format tebal, garis, dll.
 * Jika gagal: TIDAK akan throw exception / crash — pesanan tetap masuk.
 *
 * @param  string $message   Pesan yang akan dikirim (bisa HTML)
 * @param  mixed  $pdo       PDO instance (opsional, untuk baca token dari DB)
 * @return bool              true jika berhasil, false jika gagal
 */
/**
 * Kirim pesan Telegram menggunakan token & chatId langsung (tanpa baca DB).
 * Digunakan untuk tes dari settings page / debug page.
 */
function sendTelegramNotificationDirect(string $botToken, string $chatId, string $message, string $imageUrl = ''): bool
{
    $botToken = trim($botToken);
    $chatId   = trim($chatId);

    if (empty($botToken) || empty($chatId)) {
        error_log('[Telegram Direct] Token atau Chat ID kosong.');
        return false;
    }

    return _telegramSendRaw($botToken, $chatId, $message, $imageUrl);
}

/**
 * Kirim pesan teks ke Telegram via Bot API.
 * Token & chatId dibaca dari DB (settings).
 * Jika gagal: TIDAK crash — pesanan tetap masuk.
 */
function sendTelegramNotification(string $message, $pdo = null, string $imageUrl = ''): bool
{
    $botToken = '';
    $chatId   = '';

    if ($pdo) {
        try {
            $botToken = getSetting($pdo, 'telegram_bot_token', '');
            $chatId   = getSetting($pdo, 'telegram_chat_id', '');
        } catch (Exception $e) {}
    }

    if (empty($botToken) || empty($chatId)) {
        return false;
    }

    return _telegramSendRaw($botToken, $chatId, $message, $imageUrl);
}

/**
 * Internal: Kirim HTTP request ke Telegram API.
 * Dipakai oleh kedua fungsi di atas.
 */
function _telegramSendRaw(string $botToken, string $chatId, string $message, string $imageUrl = ''): bool
{
    // ── Cek apakah pakai proxy (untuk hosting yang blokir api.telegram.org) ──
    // Set TELEGRAM_PROXY_URL di settings jika hosting blokir Telegram langsung
    $proxyUrl = '';
    if (function_exists('getSetting')) {
        try {
            // Coba ambil dari global $pdo jika ada
            global $pdo;
            if ($pdo) $proxyUrl = trim(getSetting($pdo, 'telegram_proxy_url', ''));
        } catch (\Throwable $e) {}
    }

    if (!empty($proxyUrl)) {
        // ── Mode Proxy (Pipedream / Make.com / dll) ──────────────────────────
        // Kirim data mentah ke proxy, proxy yang forward ke Telegram
        $proxyPayload = [
            'bot_token' => $botToken,
            'chat_id'   => $chatId,
            'message'   => $message,
            'image_url' => $imageUrl,
        ];

        $ch = curl_init($proxyUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($proxyPayload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr || $httpCode < 200 || $httpCode >= 300) {
            error_log("[Telegram Proxy] Gagal. HTTP: $httpCode | Error: $curlErr | Response: $response");
            return false;
        }

        return true;
    }

    // ── Mode Langsung (direct ke api.telegram.org) ───────────────────────────
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $payload = [
        'chat_id'                  => $chatId,
        'text'                     => $message,
        'parse_mode'               => 'HTML',
        'disable_web_page_preview' => true,
    ];

    if (!empty($imageUrl)) {
        $url = "https://api.telegram.org/bot{$botToken}/sendPhoto";
        $payload = [
            'chat_id'    => $chatId,
            'photo'      => $imageUrl,
            'caption'    => $message,
            'parse_mode' => 'HTML',
        ];
    }

    // Coba kirim via cURL terlebih dahulu
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $response  = curl_exec($ch);
        $httpCode  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrNo = curl_errno($ch);
        curl_close($ch);

        if ($curlError || $httpCode !== 200) {
            error_log("[Telegram] cURL gagal. HTTP: $httpCode | Errno: $curlErrNo | Error: $curlError | Response: $response");
            // Jangan return false dulu, coba fallback ke file_get_contents
        } else {
            $decoded = json_decode($response, true);
            if (!empty($decoded['ok'])) {
                return true;
            }
            error_log("[Telegram] API error: " . ($decoded['description'] ?? $response));
            return false;
        }
    }

    // Fallback: file_get_contents (jika cURL tidak tersedia / gagal)
    $context = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => json_encode($payload),
            'timeout'       => 10,
            'ignore_errors' => true,
        ],
        'ssl' => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);

    try {
        $response = @file_get_contents($url, false, $context);
        if ($response !== false) {
            $decoded = json_decode($response, true);
            if (!empty($decoded['ok'])) return true;
            error_log("[Telegram Fallback] API error: " . ($decoded['description'] ?? $response));
        } else {
            error_log("[Telegram Fallback] file_get_contents gagal mengirim ke Telegram.");
        }
    } catch (Exception $ex) {
        error_log("[Telegram Fallback] Exception: " . $ex->getMessage());
    }


    return false;
}

/**
 * Buat pesan notifikasi pesanan baru dengan format rapi + emoji.
 *
 * @param  array  $order   Data order (dari DB / array saat insert)
 * @param  array  $user    Data user pembeli
 * @param  array  $items   Daftar item dalam pesanan
 * @return string          Pesan HTML siap kirim ke Telegram
 */
function buildOrderNotifMessage(array $order, array $user, array $items = []): string
{
    $orderId  = str_pad($order['id'] ?? 0, 5, '0', STR_PAD_LEFT);
    $nama     = htmlspecialchars($user['nama'] ?? 'Tamu');
    $hp       = htmlspecialchars($user['phone'] ?? '-');
    $total    = 'Rp ' . number_format($order['total_bayar'] ?? 0, 0, ',', '.');
    $waktu    = date('d/m/Y H:i', strtotime($order['created_at'] ?? 'now'));

    // Metode pengiriman
    $metodeKirim = ($order['metode_pengiriman'] ?? '') === 'diantar'
        ? '🛵 Delivery'
        : '🏪 Ambil di Warung';

    // Metode pembayaran
    $metodeBayar = match ($order['metode_pembayaran'] ?? '') {
        'qris'          => '📱 QRIS',
        'transfer_bank' => '🏦 Transfer Bank',
        'tunai'         => '💵 Tunai',
        default         => ucfirst($order['metode_pembayaran'] ?? '-'),
    };

    // Daftar item (opsional)
    $itemList = '';
    if (!empty($items)) {
        $itemList = "\n\n🛒 <b>Item Pesanan:</b>";
        foreach ($items as $item) {
            $itemList .= "\n  • " . htmlspecialchars($item['nama']) 
                       . " × " . (int)$item['jumlah'];
        }
    }

    // Ongkir
    $ongkirText = '';
    if (($order['metode_pengiriman'] ?? '') === 'diantar') {
        $ongkir = (int)($order['ongkir'] ?? 0);
        $ongkirText = "\n🚚 <b>Ongkir:</b> Rp " . number_format($ongkir, 0, ',', '.');
        if (isset($order['jarak'])) {
            $ongkirText .= " (±" . round($order['jarak'], 1) . " km)";
        }
    }

    // Alamat pengiriman (jika diantar)
    $alamatText = '';
    if (($order['metode_pengiriman'] ?? '') === 'diantar') {
        $alamat = trim($order['alamat_user'] ?? $order['alamat'] ?? '');
        $patokan = trim($order['patokan'] ?? '');
        if ($alamat) {
            $alamatText = "\n📍 <b>Alamat Kirim:</b> " . htmlspecialchars($alamat);
            if ($patokan) {
                $alamatText .= "\n🏠 <b>Patokan:</b> " . htmlspecialchars($patokan);
            }
        }
    }

    $message = "📦 <b>PESANAN BARU</b> — #ORD-{$orderId}"
        . "\n⏰ " . $waktu
        . "\n"
        . "\n👤 <b>Nama:</b> {$nama}"
        . "\n📱 <b>No HP:</b> {$hp}"
        . "\n💰 <b>Total:</b> {$total}"
        . "\n📍 <b>Metode:</b> {$metodeKirim}"
        . $ongkirText
        . $alamatText
        . "\n💳 <b>Pembayaran:</b> {$metodeBayar}"
        . $itemList
        . "\n"
        . "\n🔗 <a href=\"https://warungrafie.infinityfreeapp.com/admin/orders.php\">Buka Panel Admin →</a>"
        . "\n<i>Segera verifikasi pesanan! 🔔</i>";

    return $message;
}
