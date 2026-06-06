<?php
// kasir/riwayat.php
require_once 'includes/header.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmtTotal = $pdo->query("SELECT COUNT(id) FROM orders WHERE tipe_order = 'offline'");
$totalRows = $stmtTotal->fetchColumn();
$totalPages = ceil($totalRows / $limit);

$stmt = $pdo->prepare("
    SELECT o.*, u.nama as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.tipe_order = 'offline' 
    ORDER BY o.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Riwayat Penjualan Offline</h1>
    <p class="text-gray-500">Daftar semua transaksi yang diproses melalui POS.</p>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead>
                <tr class="bg-gray-50 text-gray-500">
                    <th class="font-medium text-sm">ID Order</th>
                    <th class="font-medium text-sm">Tanggal & Waktu</th>
                    <th class="font-medium text-sm">Pelanggan</th>
                    <th class="font-medium text-sm">Metode</th>
                    <th class="font-medium text-sm text-right">Total Bayar</th>
                    <th class="font-medium text-sm text-center">Status</th>
                    <th class="font-medium text-sm text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center py-8 text-gray-500">Tidak ada data riwayat penjualan.</td></tr>
                <?php else: ?>
                    <?php foreach($orders as $row): ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="font-semibold text-gray-900 whitespace-nowrap">ORD-<?= str_pad($row['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td class="text-gray-500 whitespace-nowrap"><?= date('d M Y, H:i', strtotime($row['created_at'])) ?></td>
                            <td><?= htmlspecialchars($row['customer_name'] ?? 'Guest / Umum') ?></td>
                            <td class="uppercase text-xs font-bold text-gray-600"><?= $row['metode_pembayaran'] ?></td>
                            <td class="text-right font-medium text-gray-900 whitespace-nowrap"><?= formatRupiah($row['total_bayar']) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $row['status_pembayaran'] == 'lunas' ? 'badge-success text-white' : 'badge-ghost' ?> badge-sm">
                                    <?= ucwords($row['status_pembayaran']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="/invoice.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-ghost btn-xs text-primary">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                    Cetak
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($totalPages > 1): ?>
<div class="flex justify-center mt-6">
    <div class="join">
        <?php for($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>" class="join-item btn <?= $i == $page ? 'btn-active btn-secondary text-white' : 'bg-white border-gray-200' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
