<?php
// orders.php
require_once 'includes/header.php';
require_once 'includes/middleware.php';

requireUser();

$userId = getCurrentUserId();

// Filter logic
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'semua';

$query = "SELECT * FROM orders WHERE user_id = ?";
$params = [$userId];

if ($filter == 'menunggu') {
    $query .= " AND status_pembayaran = 'pending'";
} elseif ($filter == 'diproses') {
    $query .= " AND status_order = 'diproses' AND status_pembayaran = 'lunas'";
} elseif ($filter == 'dikirim') {
    $query .= " AND status_order = 'dikirim'";
} elseif ($filter == 'selesai') {
    $query .= " AND status_order = 'selesai' AND status_pembayaran = 'lunas'";
} elseif ($filter == 'expired') {
    $query .= " AND status_pembayaran IN ('expired', 'ditolak')";
}

$query .= " ORDER BY created_at DESC";

// Fetch Orders
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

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
?>

<div class="max-w-7xl mx-auto px-4 py-8 min-h-[70vh]">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Pesanan Saya</h1>

    <!-- Tabs Filter -->
    <div class="tabs tabs-boxed mb-6 bg-white shadow-sm border border-gray-100 p-1 font-medium overflow-x-auto flex-nowrap hide-scrollbar">
        <a class="tab <?= $filter=='semua'?'tab-active bg-primary text-white':'' ?>" href="?filter=semua">Semua</a>
        <a class="tab <?= $filter=='menunggu'?'tab-active bg-primary text-white':'' ?>" href="?filter=menunggu">Menunggu</a>
        <a class="tab <?= $filter=='diproses'?'tab-active bg-primary text-white':'' ?>" href="?filter=diproses">Diproses</a>
        <a class="tab <?= $filter=='dikirim'?'tab-active bg-primary text-white':'' ?>" href="?filter=dikirim">Dikirim</a>
        <a class="tab <?= $filter=='selesai'?'tab-active bg-primary text-white':'' ?>" href="?filter=selesai">Selesai</a>
        <a class="tab <?= $filter=='expired'?'tab-active bg-primary text-white':'' ?>" href="?filter=expired">Dibatalkan</a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-20 bg-white rounded-2xl shadow-sm border border-gray-100">
            <div class="text-6xl mb-4">📦</div>
            <h3 class="text-xl font-bold text-gray-700">Belum ada pesanan</h3>
            <p class="text-gray-500 mt-2">Anda belum pernah melakukan pemesanan.</p>
            <a href="/products.php" class="btn btn-primary mt-6 text-white px-8">Mulai Belanja</a>
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach($orders as $order): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4 pb-4 border-b border-gray-100">
                        <div>
                            <div class="flex items-center gap-3 mb-1">
                                <span class="font-bold text-lg">#ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                <span class="badge badge-sm <?= getStatusColor($order['status_pembayaran']) ?>">
                                    Pembayaran: <?= ucwords(str_replace('_', ' ', $order['status_pembayaran'])) ?>
                                </span>
                                <?php if($order['status_pembayaran'] == 'lunas'): ?>
                                    <span class="badge badge-sm <?= getStatusColor($order['status_order']) ?>">
                                        Pesanan: <?= ucwords($order['status_order']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="text-sm text-gray-500">
                                <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                            </div>
                        </div>
                        <div class="text-right w-full md:w-auto">
                            <div class="text-sm text-gray-500">Total Belanja</div>
                            <div class="font-bold text-lg text-primary"><?= formatRupiah($order['total_bayar']) ?></div>
                        </div>
                    </div>
                    
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                        <div class="text-sm text-gray-600 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                            Metode: <?= ucwords(str_replace('_', ' ', $order['metode_pengiriman'])) ?>
                        </div>
                        
                        <div class="flex gap-2 w-full md:w-auto">
                            <?php if ($order['status_pembayaran'] === 'pending'): ?>
                                <a href="/payment.php?id=<?= $order['id'] ?>" class="btn btn-warning flex-1 md:flex-none">Bayar Sekarang</a>
                            <?php endif; ?>
                            <a href="/order-detail.php?id=<?= $order['id'] ?>" class="btn btn-outline btn-primary flex-1 md:flex-none">Detail Pesanan</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
