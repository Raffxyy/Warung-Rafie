<?php
// order-detail.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/middleware.php';

requireUser();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = getCurrentUserId();

if ($orderId <= 0) {
    header("Location: /orders.php");
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: /orders.php");
    exit;
}

// Fetch Order Details
$stmtDetail = $pdo->prepare("
    SELECT od.*, p.nama, p.gambar 
    FROM order_details od 
    JOIN products p ON od.product_id = p.id 
    WHERE od.order_id = ?
");
$stmtDetail->execute([$orderId]);
$details = $stmtDetail->fetchAll();

function getStatusColor($status) {
    switch ($status) {
        case 'pending': return 'badge-warning';
        case 'menunggu_verifikasi': return 'badge-info';
        case 'lunas': return 'badge-success text-white';
        case 'ditolak': return 'badge-error text-white';
        case 'expired': return 'badge-error text-white';
        case 'diproses': return 'badge-info';
        case 'dikirim': return 'badge-primary text-white';
        case 'selesai': return 'badge-success text-white';
        default: return 'badge-ghost';
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="text-sm breadcrumbs mb-6">
        <ul>
            <li><a href="/">Beranda</a></li>
            <li><a href="/orders.php">Pesanan Saya</a></li>
            <li class="font-semibold text-primary">Detail Pesanan</li>
        </ul>
    </div>
    
    <?= getFlashMessage('payment_success') ?>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <div class="flex items-center gap-4 mb-1">
                    <h1 class="text-2xl font-bold text-gray-900">Order #ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></h1>
                    <a href="/invoice.php?id=<?= $orderId ?>" target="_blank" class="btn btn-xs btn-outline btn-primary rounded-full px-3">
                        Lihat Invoice
                    </a>
                </div>
                <p class="text-sm text-gray-500"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?></p>
            </div>
            <div class="flex flex-col gap-2 items-end">
                <span class="badge <?= getStatusColor($order['status_pembayaran']) ?>">
                    Pembayaran: <?= ucwords(str_replace('_', ' ', $order['status_pembayaran'])) ?>
                </span>
                <?php if($order['status_pembayaran'] == 'lunas'): ?>
                    <span class="badge <?= getStatusColor($order['status_order']) ?>">
                        Pesanan: <?= ucwords($order['status_order']) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Progress Bar Status Pesanan -->
        <?php if($order['status_pembayaran'] == 'lunas'): ?>
        <div class="p-6 border-b border-gray-100 bg-gray-50 flex justify-center">
            <ul class="steps steps-vertical lg:steps-horizontal w-full max-w-2xl">
                <?php
                $statusOrder = $order['status_order'];
                $isDiproses = in_array($statusOrder, ['diproses', 'dikirim', 'selesai']);
                $isDikirim = in_array($statusOrder, ['dikirim', 'selesai']);
                $isSelesai = $statusOrder == 'selesai';
                $teksKirim = ($order['metode_pengiriman'] == 'diantar') ? 'Diantar' : 'Siap Diambil';
                ?>
                <li class="step step-primary">Pending</li>
                <li class="step <?= $isDiproses ? 'step-primary' : '' ?>">Diproses</li>
                <li class="step <?= $isDikirim ? 'step-primary' : '' ?>"><?= $teksKirim ?></li>
                <li class="step <?= $isSelesai ? 'step-primary' : '' ?>">Selesai</li>
            </ul>
        </div>
        <?php endif; ?>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Informasi Pengiriman -->
            <div>
                <h3 class="font-bold text-lg mb-4 text-gray-900 border-b pb-2">Informasi Pengiriman</h3>
                <table class="table table-sm text-sm">
                    <tr>
                        <td class="text-gray-500 w-1/3">Metode</td>
                        <td class="font-medium"><?= ucwords(str_replace('_', ' ', $order['metode_pengiriman'])) ?></td>
                    </tr>
                    <?php if($order['metode_pengiriman'] == 'diantar'): ?>
                    <tr>
                        <td class="text-gray-500 align-top">Alamat Pengiriman</td>
                        <td class="font-medium text-gray-900">
                            <?= nl2br(htmlspecialchars($order['alamat_user'] ?? '')) ?>
                            <?php if(!empty($order['patokan'])): ?>
                                <br><span class="text-primary text-xs mt-1 block">Patokan: <?= htmlspecialchars($order['patokan']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                    <?php if(!empty($order['catatan'])): ?>
                    <tr>
                        <td class="text-gray-500 align-top pt-2">Catatan</td>
                        <td class="font-medium pt-2 text-warning"><?= nl2br(htmlspecialchars($order['catatan'])) ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </div>
            
            <!-- Informasi Pembayaran -->
            <div>
                <h3 class="font-bold text-lg mb-4 text-gray-900 border-b pb-2">Informasi Pembayaran</h3>
                <table class="table table-sm text-sm">
                    <tr>
                        <td class="text-gray-500 w-1/3">Metode</td>
                        <td class="font-medium"><?= ucwords(str_replace('_', ' ', $order['metode_pembayaran'])) ?></td>
                    </tr>
                    <tr>
                        <td class="text-gray-500">Total Belanja</td>
                        <td class="font-medium"><?= formatRupiah($order['total_harga']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-gray-500">Ongkos Kirim</td>
                        <td class="font-medium"><?= formatRupiah($order['ongkir']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-gray-500">Kode Unik</td>
                        <td class="font-medium text-warning"><?= sprintf("%03d", $order['kode_unik']) ?></td>
                    </tr>
                    <tr class="text-base">
                        <td class="font-bold text-gray-900">Total Bayar</td>
                        <td class="font-extrabold text-primary"><?= formatRupiah($order['total_bayar']) ?></td>
                    </tr>
                </table>
                
                <?php if ($order['status_pembayaran'] === 'pending'): ?>
                    <a href="/payment.php?id=<?= $order['id'] ?>" class="btn btn-warning w-full mt-4 text-gray-900">Lanjutkan Pembayaran</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="p-6 bg-gray-50 border-t border-gray-100">
            <h3 class="font-bold text-lg mb-4 text-gray-900">Daftar Produk</h3>
            <div class="space-y-4">
                <?php foreach($details as $item): ?>
                    <?php $imagePath = $item['gambar'] ? '/uploads/products/' . $item['gambar'] : 'https://placehold.co/100x100?text=No+Image'; ?>
                    <div class="flex gap-4 items-center bg-white p-3 rounded-xl border border-gray-100">
                        <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($item['nama']) ?>" class="w-16 h-16 rounded-lg object-cover">
                        <div class="flex-grow">
                            <h4 class="font-medium text-gray-900"><?= htmlspecialchars($item['nama']) ?></h4>
                            <p class="text-sm text-gray-500"><?= $item['jumlah'] ?> x <?= formatRupiah($item['harga']) ?></p>
                        </div>
                        <div class="font-bold text-gray-900">
                            <?= formatRupiah($item['jumlah'] * $item['harga']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
