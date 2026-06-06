<?php
// api/admin-new-orders.php — Polling endpoint untuk notifikasi pesanan baru
// Admin JS memanggil ini setiap 15 detik untuk cek pesanan pending baru

header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/middleware.php';

// Harus login sebagai admin
if (!isLoggedIn() || (!isAdmin() && !isKasir())) {
    echo json_encode(['count' => 0]);
    exit;
}

// Ambil last_seen dari parameter (timestamp Unix yang dikirim frontend)
$lastSeen = isset($_GET['since']) ? (int)$_GET['since'] : 0;

try {
    if ($lastSeen > 0) {
        // Hitung pesanan baru sejak last_seen
        $since = date('Y-m-d H:i:s', $lastSeen);
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM orders 
            WHERE created_at > ? 
              AND status_pembayaran = 'menunggu_verifikasi'
              AND tipe_order = 'online'
        ");
        $stmt->execute([$since]);
    } else {
        // Pertama load: ambil jumlah pesanan yang belum diproses (status pending)
        $stmt = $pdo->query("
            SELECT COUNT(*) FROM orders 
            WHERE status_pembayaran = 'menunggu_verifikasi'
              AND status_order = 'pending'
        ");
    }

    $count = (int)$stmt->fetchColumn();

    // Ambil juga daftar pesanan terbaru (maks 5) untuk preview notif
    $stmtPreview = $pdo->prepare("
        SELECT o.id, u.nama as nama_user, o.total_bayar, o.created_at
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.status_pembayaran = 'menunggu_verifikasi'
          AND o.status_order = 'pending'
        ORDER BY o.created_at DESC
        LIMIT 5
    ");
    $stmtPreview->execute();
    $preview = $stmtPreview->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'count'   => $count,
        'preview' => $preview,
        'time'    => time(),
    ]);
} catch (Exception $e) {
    echo json_encode(['count' => 0, 'preview' => [], 'time' => time()]);
}
