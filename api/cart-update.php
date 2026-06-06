<?php
// api/cart-update.php
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isLoggedIn()) {
    echo json_encode(['status' => 'error']);
    exit;
}

$cartId = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : ''; // 'increase' or 'decrease'

if ($cartId <= 0 || !in_array($action, ['increase', 'decrease'])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit;
}

$userId = getCurrentUserId();

// Get cart item
$stmt = $pdo->prepare("
    SELECT c.*, p.stok 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.id = ? AND c.user_id = ?
");
$stmt->execute([$cartId, $userId]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['status' => 'error', 'message' => 'Item tidak ditemukan']);
    exit;
}

$step = isset($_POST['step']) ? (float)$_POST['step'] : 1;

$newJumlah = $item['jumlah'];
if ($action === 'increase') {
    $newJumlah += $step;
} else {
    $newJumlah -= $step;
}

if ($newJumlah <= 0) {
    // Delete item
    $delStmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
    $delStmt->execute([$cartId]);
} elseif ($newJumlah > $item['stok']) {
    echo json_encode(['status' => 'error', 'message' => 'Stok maksimal tercapai']);
    exit;
} else {
    // Update item
    $updStmt = $pdo->prepare("UPDATE cart SET jumlah = ? WHERE id = ?");
    $updStmt->execute([$newJumlah, $cartId]);
}

echo json_encode(['status' => 'success']);
?>
