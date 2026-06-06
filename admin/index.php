<?php
// admin/index.php
require_once 'includes/admin-header.php';

// Fetch Statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM orders");
$totalOrders = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT SUM(total_bayar) FROM orders WHERE status_pembayaran = 'lunas'");
$totalRevenue = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->query("SELECT COUNT(*) FROM products");
$totalProducts = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
$totalUsers = $stmt->fetchColumn();

// Fetch Recent Orders
$stmt = $pdo->query("
    SELECT o.*, u.nama as user_nama 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");
$recentOrders = $stmt->fetchAll();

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

<div class="mb-8">
    <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
    <p class="text-gray-500 text-sm mt-1">Ringkasan aktivitas Warung Rafie hari ini.</p>
</div>

<!-- Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
        <div class="w-14 h-14 rounded-xl bg-blue-50 flex items-center justify-center text-blue-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
        </div>
        <div>
            <p class="text-sm text-gray-500 font-medium">Total Pesanan</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($totalOrders, 0, ',', '.') ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
        <div class="w-14 h-14 rounded-xl bg-emerald-50 flex items-center justify-center text-emerald-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </div>
        <div>
            <p class="text-sm text-gray-500 font-medium">Pendapatan (Lunas)</p>
            <p class="text-2xl font-bold text-gray-900"><?= formatRupiah($totalRevenue) ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
        <div class="w-14 h-14 rounded-xl bg-amber-50 flex items-center justify-center text-amber-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" /></svg>
        </div>
        <div>
            <p class="text-sm text-gray-500 font-medium">Total Produk</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($totalProducts, 0, ',', '.') ?></p>
        </div>
    </div>
    
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-4">
        <div class="w-14 h-14 rounded-xl bg-purple-50 flex items-center justify-center text-purple-500">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
        </div>
        <div>
            <p class="text-sm text-gray-500 font-medium">Total Pelanggan</p>
            <p class="text-2xl font-bold text-gray-900"><?= number_format($totalUsers, 0, ',', '.') ?></p>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-6 border-b border-gray-100 flex justify-between items-center">
        <h2 class="text-lg font-bold text-gray-900">Pesanan Terbaru</h2>
        <a href="/admin/orders.php" class="btn btn-sm btn-ghost text-primary">Lihat Semua</a>
    </div>
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="rounded-tl-none font-medium">Order ID</th>
                    <th class="font-medium">Pelanggan</th>
                    <th class="font-medium">Tanggal</th>
                    <th class="font-medium">Total</th>
                    <th class="font-medium">Status Pembayaran</th>
                    <th class="font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($recentOrders)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 text-gray-500">Belum ada pesanan masuk.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($recentOrders as $order): ?>
                        <tr class="hover:bg-gray-50/50">
                            <td class="font-medium text-gray-900">#ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($order['user_nama']) ?></td>
                            <td class="text-gray-500"><?= date('d M Y H:i', strtotime($order['created_at'])) ?></td>
                            <td class="font-bold text-gray-900"><?= formatRupiah($order['total_bayar']) ?></td>
                            <td>
                                <span class="badge badge-sm <?= getStatusColor($order['status_pembayaran']) ?>">
                                    <?= ucwords(str_replace('_', ' ', $order['status_pembayaran'])) ?>
                                </span>
                            </td>
                            <td>
                                <a href="/admin/order-detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline btn-primary text-xs">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

    </main>
</div>
</body>
</html>
