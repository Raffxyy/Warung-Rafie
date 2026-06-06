<?php
// api/pos-checkout.php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isKasir() && !isAdmin()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Temporary hotfix: Ensure user_id is nullable for POS Guest checkouts
try {
    $pdo->exec("ALTER TABLE orders MODIFY COLUMN user_id int(11) NULL DEFAULT NULL");
} catch (Exception $e) {}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['cart'])) {
    echo json_encode(['status' => 'error', 'message' => 'Keranjang kosong']);
    exit;
}

$cart = $input['cart'];
$paymentMethod = isset($input['payment_method']) ? $input['payment_method'] : 'tunai';
$memberId = !empty($input['user_id']) ? (int)$input['user_id'] : null;
$usePoints = isset($input['use_points']) ? (bool)$input['use_points'] : false;

$loyaltyDiscountRate = (float)getSetting($pdo, 'loyalty_potongan_per_10', '5000');
$loyaltyPerRupiah = (float)getSetting($pdo, 'loyalty_per_rupiah', '30000');

try {
    $pdo->beginTransaction();
    
    // 1. Calculate Total & Validate Stock
    $totalHarga = 0;
    foreach ($cart as $item) {
        $stmt = $pdo->prepare("SELECT stok, is_active FROM products WHERE id = ? FOR UPDATE");
        $stmt->execute([$item['id']]);
        $product = $stmt->fetch();
        
        if (!$product || !$product['is_active']) {
            throw new Exception("Produk {$item['nama']} tidak tersedia.");
        }
        if ($product['stok'] < $item['qty']) {
            throw new Exception("Stok {$item['nama']} tidak mencukupi (sisa: {$product['stok']}).");
        }
        
        $totalHarga += ($item['harga'] * $item['qty']);
    }
    
    // 2. Loyalty Points Calculation
    $potonganPoin = 0;
    $poinDigunakan = 0;
    
    if ($memberId && $usePoints) {
        $stmtMem = $pdo->prepare("SELECT loyalty_points FROM users WHERE id = ?");
        $stmtMem->execute([$memberId]);
        $member = $stmtMem->fetch();
        
        if ($member && $member['loyalty_points'] >= 10) {
            $multiples = floor($member['loyalty_points'] / 10);
            $poinDigunakan = $multiples * 10;
            $potonganPoin = $multiples * $loyaltyDiscountRate;
            
            if ($potonganPoin > $totalHarga) {
                $potonganPoin = $totalHarga;
                // adjust poin digunakan if discount is capped, though usually they just use all.
            }
            
            // Deduct points
            $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points - ? WHERE id = ?")->execute([$poinDigunakan, $memberId]);
            
            // Log usage
            $pdo->prepare("INSERT INTO loyalty_log (user_id, order_id, points, type, description) VALUES (?, NULL, ?, 'use', 'Penggunaan poin di kasir')")->execute([$memberId, $poinDigunakan]);
        }
    }
    
    $totalBayar = $totalHarga - $potonganPoin;
    $poinDidapat = 0;
    
    // Calculate new points
    if ($memberId) {
        $poinDidapat = floor($totalBayar / $loyaltyPerRupiah);
        if ($poinDidapat > 0) {
            $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?")->execute([$poinDidapat, $memberId]);
        }
    }

    // 3. Insert Order
    $stmtOrder = $pdo->prepare("
        INSERT INTO orders (user_id, total_harga, kode_unik, total_bayar, metode_pengiriman, ongkir, metode_pembayaran, status_pembayaran, status_order, tipe_order, expired_at, poin_didapat, poin_digunakan, potongan_poin)
        VALUES (?, ?, 0, ?, 'ambil_ditempat', 0, ?, 'lunas', 'selesai', 'offline', NOW(), ?, ?, ?)
    ");
    $stmtOrder->execute([
        $memberId, // can be NULL
        $totalHarga,
        $totalBayar,
        $paymentMethod,
        $poinDidapat,
        $poinDigunakan,
        $potonganPoin
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Update log with order_id if points used
    if ($poinDigunakan > 0) {
        $pdo->prepare("UPDATE loyalty_log SET order_id = ? WHERE order_id IS NULL AND user_id = ? AND type = 'use' ORDER BY id DESC LIMIT 1")->execute([$orderId, $memberId]);
    }
    // Log earn
    if ($poinDidapat > 0) {
        $pdo->prepare("INSERT INTO loyalty_log (user_id, order_id, points, type, description) VALUES (?, ?, ?, 'earn', 'Poin dari pembelian di kasir')")->execute([$memberId, $orderId, $poinDidapat]);
    }

    // 4. Insert Order Details & Reduce Stock
    foreach ($cart as $item) {
        $stmtDetail = $pdo->prepare("INSERT INTO order_details (order_id, product_id, jumlah, harga) VALUES (?, ?, ?, ?)");
        $stmtDetail->execute([$orderId, $item['id'], $item['qty'], $item['harga']]);
        
        $stmtStock = $pdo->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
        $stmtStock->execute([$item['qty'], $item['id']]);
    }
    
    $pdo->commit();
    
    echo json_encode(['status' => 'success', 'order_id' => $orderId]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
