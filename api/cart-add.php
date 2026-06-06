<?php
// api/cart-add.php
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid method']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu', 'redirect' => '/login.php']);
    exit;
}

$userId = getCurrentUserId();
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$jumlah = isset($_POST['jumlah']) ? (float)$_POST['jumlah'] : 1;

if ($productId <= 0 || $jumlah <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Data tidak valid']);
    exit;
}

// Check if product exists and is active
$stmt = $pdo->prepare("SELECT stok, is_active FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || !$product['is_active']) {
    echo json_encode(['status' => 'error', 'message' => 'Produk tidak tersedia']);
    exit;
}

// Check stock
if ($product['stok'] < $jumlah) {
    echo json_encode(['status' => 'error', 'message' => 'Stok tidak mencukupi']);
    exit;
}

// Check if already in cart
$stmt = $pdo->prepare("SELECT id, jumlah FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->execute([$userId, $productId]);
$cartItem = $stmt->fetch();

if ($cartItem) {
    $newJumlah = $cartItem['jumlah'] + $jumlah;
    if ($product['stok'] < $newJumlah) {
        echo json_encode(['status' => 'error', 'message' => 'Stok tidak mencukupi untuk jumlah ini']);
        exit;
    }
    
    $updateStmt = $pdo->prepare("UPDATE cart SET jumlah = ? WHERE id = ?");
    $updateStmt->execute([$newJumlah, $cartItem['id']]);
} else {
    $insertStmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, jumlah) VALUES (?, ?, ?)");
    $insertStmt->execute([$userId, $productId, $jumlah]);
}

// Get total cart count
$countStmt = $pdo->prepare("SELECT COUNT(id) as total FROM cart WHERE user_id = ?");
$countStmt->execute([$userId]);
$total = $countStmt->fetch()['total'];

echo json_encode([
    'status' => 'success', 
    'message' => 'Berhasil ditambahkan ke keranjang',
    'cart_count' => $total
]);
?>
