<?php
// admin/order-update.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($orderId <= 0 || empty($action)) {
        setFlashMessage('order_error', 'Permintaan tidak valid.', 'error');
        header("Location: /admin/orders.php");
        exit;
    }

    try {
        if ($action === 'verifikasi_terima') {
            $stmt = $pdo->prepare("UPDATE orders SET status_pembayaran = 'lunas', status_order = 'diproses' WHERE id = ?");
            $stmt->execute([$orderId]);
            setFlashMessage('order_success', 'Pembayaran berhasil diverifikasi.');
            
        } elseif ($action === 'verifikasi_tolak') {
            $stmt = $pdo->prepare("UPDATE orders SET status_pembayaran = 'ditolak' WHERE id = ?");
            $stmt->execute([$orderId]);
            setFlashMessage('order_success', 'Pembayaran ditolak.');
            
        } elseif ($action === 'mark_lunas') {
            $stmt = $pdo->prepare("UPDATE orders SET status_pembayaran = 'lunas', status_order = 'diproses' WHERE id = ?");
            $stmt->execute([$orderId]);
            setFlashMessage('order_success', 'Pembayaran berhasil ditandai sebagai Lunas secara manual.');
            
        } elseif ($action === 'update_status') {
            $statusOrder = isset($_POST['status_order']) ? sanitize($_POST['status_order']) : '';
            if (in_array($statusOrder, ['pending', 'diproses', 'dikirim', 'selesai'])) {
                $stmt = $pdo->prepare("UPDATE orders SET status_order = ? WHERE id = ?");
                $stmt->execute([$statusOrder, $orderId]);
                setFlashMessage('order_success', 'Status pesanan berhasil diperbarui.');
            }
        }
    } catch (Exception $e) {
        setFlashMessage('order_error', 'Gagal memperbarui data: ' . $e->getMessage(), 'error');
    }
    
    header("Location: /admin/order-detail.php?id=" . $orderId);
    exit;
} else {
    header("Location: /admin/orders.php");
    exit;
}
?>
