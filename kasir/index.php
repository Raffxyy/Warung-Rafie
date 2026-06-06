<?php
// kasir/index.php
require_once 'includes/header.php';

// Stats for today (only offline orders handled by kasir)
$today = date('Y-m-d');
$kasirId = getCurrentUserId(); // might want to filter by this kasir

// 1. Total Transaksi Hari Ini (Offline)
$stmt1 = $pdo->prepare("SELECT COUNT(id) FROM orders WHERE DATE(created_at) = ? AND tipe_order = 'offline'");
$stmt1->execute([$today]);
$totalTransaksi = $stmt1->fetchColumn();

// 2. Pendapatan Offline Hari Ini
$stmt2 = $pdo->prepare("SELECT SUM(total_bayar) FROM orders WHERE DATE(created_at) = ? AND tipe_order = 'offline' AND status_pembayaran = 'lunas'");
$stmt2->execute([$today]);
$pendapatan = $stmt2->fetchColumn() ?: 0;

// 3. Transaksi Terakhir (Offline)
$stmt3 = $pdo->query("
    SELECT o.*, u.nama as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.tipe_order = 'offline' 
    ORDER BY o.created_at DESC LIMIT 5
");
$recentOrders = $stmt3->fetchAll();
?>

<div class="mb-8">
    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Dashboard Kasir</h1>
    <p class="text-gray-500">Ringkasan aktivitas penjualan offline Anda hari ini.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
    <!-- Card 1 -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center gap-6">
        <div class="w-16 h-16 rounded-2xl bg-secondary/10 flex items-center justify-center text-secondary">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Transaksi Hari Ini</p>
            <h3 class="text-3xl font-bold text-gray-900"><?= number_format($totalTransaksi) ?></h3>
        </div>
    </div>
    
    <!-- Card 2 -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center gap-6">
        <div class="w-16 h-16 rounded-2xl bg-primary/10 flex items-center justify-center text-primary">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        </div>
        <div>
            <p class="text-sm font-medium text-gray-500 mb-1">Pendapatan Hari Ini</p>
            <h3 class="text-3xl font-bold text-gray-900"><?= formatRupiah($pendapatan) ?></h3>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="mb-8">
    <a href="/kasir/pos.php" class="btn btn-secondary text-white btn-lg shadow-lg shadow-secondary/30 rounded-xl w-full sm:w-auto">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
        Mulai Transaksi Baru (POS)
    </a>
</div>

<!-- Transaksi Terakhir -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-6 border-b border-gray-100">
        <h3 class="font-bold text-lg text-gray-900">5 Transaksi Offline Terakhir</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead>
                <tr class="bg-gray-50 text-gray-500">
                    <th class="font-medium text-sm rounded-none">ID Order</th>
                    <th class="font-medium text-sm">Waktu</th>
                    <th class="font-medium text-sm">Pelanggan</th>
                    <th class="font-medium text-sm text-right">Total</th>
                    <th class="font-medium text-sm text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($recentOrders)): ?>
                <tr>
                    <td colspan="5" class="text-center py-8 text-gray-500">Belum ada transaksi hari ini.</td>
                </tr>
                <?php else: ?>
                    <?php foreach($recentOrders as $order): ?>
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="font-semibold text-gray-900 whitespace-nowrap">ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></td>
                        <td class="text-gray-500 whitespace-nowrap"><?= date('H:i', strtotime($order['created_at'])) ?></td>
                        <td><?= htmlspecialchars($order['customer_name'] ?? 'Guest / Umum') ?></td>
                        <td class="text-right font-medium text-gray-900 whitespace-nowrap"><?= formatRupiah($order['total_bayar']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $order['status_pembayaran'] == 'lunas' ? 'badge-success text-white' : 'badge-ghost' ?> badge-sm">
                                <?= ucwords($order['status_pembayaran']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
