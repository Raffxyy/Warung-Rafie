<?php
// admin/product-delete.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    
    if ($id > 0) {
        try {
            // Get image to delete
            $stmt = $pdo->prepare("SELECT gambar FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            
            // Delete record
            $delStmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $delStmt->execute([$id]);
            
            // Delete file
            if ($product && $product['gambar']) {
                $filePath = __DIR__ . '/../uploads/products/' . $product['gambar'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
            
            setFlashMessage('product_success', 'Produk berhasil dihapus.');
        } catch (PDOException $e) {
            // Cannot delete if there are orders, so we should just deactivate it instead of failing
            try {
                $updStmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?");
                $updStmt->execute([$id]);
                setFlashMessage('product_success', 'Produk tidak dapat dihapus karena terkait pesanan. Status diubah menjadi Nonaktif.');
            } catch(Exception $ex) {
                setFlashMessage('product_error', 'Gagal menghapus produk.', 'error');
            }
        }
    }
}

header("Location: /admin/products.php");
exit;
?>
