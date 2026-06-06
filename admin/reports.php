<?php
// admin/reports.php
require_once 'includes/admin-header.php';


// Filter
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // default: awal bulan ini
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t'); // default: akhir bulan ini
$tipeOrder = isset($_GET['tipe_order']) ? $_GET['tipe_order'] : 'all';

// Build Query
$whereClause = "WHERE o.status_pembayaran = 'lunas' AND DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?";
$params = [$startDate, $endDate];

if ($tipeOrder !== 'all') {
    $whereClause .= " AND o.tipe_order = ?";
    $params[] = $tipeOrder;
}

// 1. Total Pendapatan
$stmtTotal = $pdo->prepare("SELECT SUM(total_bayar) as total_revenue, COUNT(id) as total_orders FROM orders o $whereClause");
$stmtTotal->execute($params);
$summary = $stmtTotal->fetch();
$totalRevenue = $summary['total_revenue'] ?? 0;
$totalOrders = $summary['total_orders'] ?? 0;

// 2. Data Penjualan per Hari (untuk chart/tabel)
$stmtDaily = $pdo->prepare("
    SELECT DATE(o.created_at) as tgl, SUM(o.total_bayar) as pendapatan, COUNT(o.id) as jml_order 
    FROM orders o 
    $whereClause 
    GROUP BY DATE(o.created_at) 
    ORDER BY tgl ASC
");
$stmtDaily->execute($params);
$dailyData = $stmtDaily->fetchAll();

// 3. Produk Terlaris (Top 5)
$stmtTop = $pdo->prepare("
    SELECT p.nama, SUM(od.jumlah) as terjual, p.satuan 
    FROM order_details od
    JOIN orders o ON od.order_id = o.id
    JOIN products p ON od.product_id = p.id
    $whereClause
    GROUP BY p.id
    ORDER BY terjual DESC
    LIMIT 5
");
$stmtTop->execute($params);
$topProducts = $stmtTop->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Laporan Penjualan</h1>
    <p class="text-gray-500">Pantau performa penjualan warung Anda.</p>
</div>

<!-- Filter Form -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
    <form action="" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
        <div class="form-control w-full md:w-auto">
            <label class="label pt-0"><span class="label-text font-semibold">Dari Tanggal</span></label>
            <input type="date" name="start_date" value="<?= $startDate ?>" class="input input-bordered focus:input-primary w-full" />
        </div>
        <div class="form-control w-full md:w-auto">
            <label class="label pt-0"><span class="label-text font-semibold">Sampai Tanggal</span></label>
            <input type="date" name="end_date" value="<?= $endDate ?>" class="input input-bordered focus:input-primary w-full" />
        </div>
        <div class="form-control w-full md:w-auto flex-grow">
            <label class="label pt-0"><span class="label-text font-semibold">Tipe Order</span></label>
            <select name="tipe_order" class="select select-bordered focus:select-primary w-full">
                <option value="all" <?= $tipeOrder == 'all' ? 'selected' : '' ?>>Semua (Online & Offline)</option>
                <option value="online" <?= $tipeOrder == 'online' ? 'selected' : '' ?>>Online Saja</option>
                <option value="offline" <?= $tipeOrder == 'offline' ? 'selected' : '' ?>>Offline (POS Kasir)</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary text-white w-full md:w-auto px-8">Filter</button>
        <button type="button" onclick="window.print()" class="btn btn-outline btn-primary w-full md:w-auto px-4 gap-2 hidden md:flex">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
            Cetak
        </button>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <div class="bg-gradient-to-br from-primary to-blue-600 rounded-2xl shadow-md p-6 text-white relative overflow-hidden">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-24 w-24 absolute right-[-10px] bottom-[-10px] opacity-10" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        <h3 class="text-white/80 font-medium mb-1">Total Pendapatan</h3>
        <p class="text-3xl lg:text-4xl font-extrabold"><?= formatRupiah($totalRevenue) ?></p>
        <p class="text-xs text-white/70 mt-2">Dari pesanan berstatus Lunas</p>
    </div>
    
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-6">
        <div class="w-16 h-16 rounded-full bg-blue-50 flex items-center justify-center text-primary shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
        </div>
        <div>
            <h3 class="text-gray-500 font-medium mb-1">Total Pesanan Sukses</h3>
            <p class="text-3xl font-bold text-gray-900"><?= $totalOrders ?> <span class="text-sm font-normal text-gray-500">transaksi</span></p>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Tabel Penjualan Harian -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-bold text-gray-900">Rincian Pendapatan Harian</h3>
        </div>
        <div class="overflow-x-auto max-h-[400px]">
            <table class="table table-zebra w-full">
                <thead class="sticky top-0 bg-white">
                    <tr>
                        <th class="font-medium">Tanggal</th>
                        <th class="font-medium text-center">Jml Transaksi</th>
                        <th class="font-medium text-right">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dailyData)): ?>
                        <tr><td colspan="3" class="text-center py-6 text-gray-400">Belum ada data penjualan di periode ini.</td></tr>
                    <?php else: ?>
                        <?php foreach($dailyData as $row): ?>
                            <tr>
                                <td class="font-medium text-gray-700"><?= date('d M Y', strtotime($row['tgl'])) ?></td>
                                <td class="text-center"><?= $row['jml_order'] ?></td>
                                <td class="text-right font-bold text-gray-900"><?= formatRupiah($row['pendapatan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Produk Terlaris -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 bg-gray-50">
            <h3 class="font-bold text-gray-900">Top 5 Produk Terlaris</h3>
        </div>
        <div class="p-4 space-y-4">
            <?php if (empty($topProducts)): ?>
                <p class="text-center py-6 text-gray-400 text-sm">Belum ada data produk terjual.</p>
            <?php else: ?>
                <?php foreach($topProducts as $idx => $tp): ?>
                    <div class="flex items-center gap-4">
                        <div class="w-8 h-8 rounded-full <?= $idx == 0 ? 'bg-yellow-100 text-yellow-600' : 'bg-gray-100 text-gray-500' ?> flex items-center justify-center font-bold text-sm shrink-0">
                            <?= $idx + 1 ?>
                        </div>
                        <div class="flex-grow">
                            <h4 class="text-sm font-bold text-gray-900 leading-tight"><?= htmlspecialchars($tp['nama']) ?></h4>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-primary"><?= (float)$tp['terjual'] ?> <span class="text-xs font-normal text-gray-500"><?= $tp['satuan'] ?></span></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, form { display: none !important; }
    #sidebar { display: none !important; }
    .drawer-content { margin-left: 0 !important; padding: 0 !important; }
    body { background-color: white; }
    .shadow-sm, .shadow-md { box-shadow: none !important; border: 1px solid #e5e7eb; }
}
</style>

    </main>
</div>
</body>
</html>
