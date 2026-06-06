<?php
// admin/orders.php
require_once 'includes/admin-header.php';


// Fetch All Orders
$stmt = $pdo->query("
    SELECT o.*, u.nama as user_nama 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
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

<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Kelola Pesanan</h1>
        <p class="text-gray-500 text-sm mt-1">Daftar semua pesanan dari pelanggan.</p>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row justify-between gap-4">
        <div class="flex gap-2">
            <select class="select select-bordered select-sm w-full max-w-xs focus:select-primary">
                <option disabled selected>Filter Status</option>
                <option>Semua</option>
                <option>Menunggu Verifikasi</option>
                <option>Diproses</option>
                <option>Selesai</option>
            </select>
        </div>
        <div class="form-control w-full sm:w-64">
            <input type="text" placeholder="Cari Order ID atau Nama..." class="input input-sm input-bordered focus:input-primary w-full" />
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="font-medium">Order ID</th>
                    <th class="font-medium">Pelanggan</th>
                    <th class="font-medium">Tanggal</th>
                    <th class="font-medium">Total Bayar</th>
                    <th class="font-medium">Status Pembayaran</th>
                    <th class="font-medium">Status Pesanan</th>
                    <th class="font-medium text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($orders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Belum ada pesanan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($orders as $order): ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="font-bold text-gray-900">#ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td><?= htmlspecialchars($order['user_nama']) ?></td>
                            <td class="text-gray-500"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
                            <td class="font-bold text-primary"><?= formatRupiah($order['total_bayar']) ?></td>
                            <td>
                                <span class="badge badge-sm <?= getStatusColor($order['status_pembayaran']) ?>">
                                    <?= ucwords(str_replace('_', ' ', $order['status_pembayaran'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-sm <?= getStatusColor($order['status_order']) ?>">
                                    <?= ucwords($order['status_order']) ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="/admin/order-detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-primary text-white text-xs px-4">Detail</a>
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
