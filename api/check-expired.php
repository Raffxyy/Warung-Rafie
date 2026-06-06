<?php
// api/check-expired.php
require_once '../config/database.php';

// Ini adalah script yang idealnya dijalankan via Cron Job setiap 5-10 menit.
// Tapi karena keterbatasan environment, kita sediakan sebagai endpoint atau di-include sesekali.

// Cari order yang pending dan sudah melewati expired_at
$stmt = $pdo->prepare("SELECT id FROM orders WHERE status_pembayaran = 'pending' AND expired_at < NOW()");
$stmt->execute();
$expiredOrders = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (count($expiredOrders) > 0) {
    try {
        $pdo->beginTransaction();
        
        foreach ($expiredOrders as $orderId) {
            // Update status
            $stmtUpdate = $pdo->prepare("UPDATE orders SET status_pembayaran = 'expired', status_order = 'selesai' WHERE id = ?");
            $stmtUpdate->execute([$orderId]);
            
            // Return stock
            $stmtDetails = $pdo->prepare("SELECT product_id, jumlah FROM order_details WHERE order_id = ?");
            $stmtDetails->execute([$orderId]);
            $details = $stmtDetails->fetchAll();
            
            foreach ($details as $detail) {
                $stmtStock = $pdo->prepare("UPDATE products SET stok = stok + ? WHERE id = ?");
                $stmtStock->execute([$detail['jumlah'], $detail['product_id']]);
            }
        }
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => count($expiredOrders) . ' pesanan expired.']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'success', 'message' => 'Tidak ada pesanan expired.']);
}
?>
