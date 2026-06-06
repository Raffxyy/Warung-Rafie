<?php
// admin/order-detail.php
require_once 'includes/admin-header.php';


$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($orderId <= 0) {
    header("Location: /admin/orders.php");
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("
    SELECT o.*, 
           COALESCE(u.nama, 'Pelanggan Offline') as user_nama, 
           COALESCE(u.email, '-') as user_email, 
           COALESCE(u.phone, '-') as user_phone 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: /admin/orders.php");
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
?>

<div class="mb-6 flex items-center justify-between">
    <div class="flex items-center gap-4">
        <a href="/admin/orders.php" class="btn btn-sm btn-ghost btn-circle">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
        </a>
        <h1 class="text-2xl font-bold text-gray-900">Detail Pesanan #ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></h1>
    </div>
    <a href="/invoice.php?id=<?= $orderId ?>" target="_blank" class="btn btn-sm btn-outline btn-primary shadow-sm">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
        Cetak Invoice
    </a>
</div>

<?= getFlashMessage('order_success') ?>
<?= getFlashMessage('order_error') ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Content -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Order Info -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <h3 class="font-bold text-lg text-gray-900">Informasi Pelanggan</h3>
                    <p class="text-gray-500 text-sm"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?></p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-gray-500 mb-1">Nama</p>
                    <p class="font-medium text-gray-900"><?= htmlspecialchars($order['user_nama']) ?></p>
                </div>
                <div>
                    <p class="text-gray-500 mb-1">Email</p>
                    <p class="font-medium text-gray-900"><?= htmlspecialchars($order['user_email']) ?></p>
                </div>
                <div>
                    <p class="text-gray-500 mb-1">No. HP</p>
                    <p class="font-medium text-gray-900"><?= htmlspecialchars($order['user_phone'] ?? '-') ?></p>
                </div>
                <div>
                    <p class="text-gray-500 mb-1">Metode Pengiriman</p>
                    <p class="font-medium text-gray-900"><?= ucwords(str_replace('_', ' ', $order['metode_pengiriman'])) ?></p>
                </div>
            </div>
            
            <?php if($order['metode_pengiriman'] == 'diantar'): ?>
            <div class="mt-4 pt-4 border-t border-gray-100 text-sm">
                <p class="text-gray-500 mb-1">Alamat Pengiriman</p>
                <p class="font-medium text-gray-900"><?= nl2br(htmlspecialchars($order['alamat_user'] ?? '')) ?></p>
                <?php if(!empty($order['patokan'])): ?>
                    <p class="text-primary font-medium text-xs mt-2">Patokan: <?= htmlspecialchars($order['patokan']) ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if(!empty($order['catatan'])): ?>
            <div class="mt-4 pt-4 border-t border-gray-100 text-sm bg-warning/10 p-3 rounded-xl">
                <p class="text-warning-content font-bold mb-1">Catatan dari Pembeli:</p>
                <p class="font-medium text-gray-900"><?= nl2br(htmlspecialchars($order['catatan'])) ?></p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Items -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-lg text-gray-900 mb-4">Daftar Produk</h3>
            <div class="space-y-4">
                <?php foreach($details as $item): ?>
                    <?php $imagePath = $item['gambar'] ? '/uploads/products/' . $item['gambar'] : 'https://placehold.co/100x100?text=No+Image'; ?>
                    <div class="flex gap-4 items-center bg-gray-50 p-3 rounded-xl border border-gray-200">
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

    <!-- Sidebar Info -->
    <div class="space-y-6">
        <!-- Status & Action -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-lg text-gray-900 mb-4">Status Pesanan</h3>
            
            <div class="space-y-4">
                <div>
                    <p class="text-sm text-gray-500 mb-1">Status Pembayaran</p>
                    <span class="badge <?= getStatusColor($order['status_pembayaran']) ?> w-full py-3">
                        <?= ucwords(str_replace('_', ' ', $order['status_pembayaran'])) ?>
                    </span>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500 mb-1">Status Order</p>
                    <span class="badge <?= getStatusColor($order['status_order']) ?> w-full py-3">
                        <?= ucwords($order['status_order']) ?>
                    </span>
                </div>
            </div>

            <div class="divider my-4"></div>

            <!-- Action Verifikasi Pembayaran -->
            <?php if ($order['status_pembayaran'] === 'menunggu_verifikasi'): ?>
                <h4 class="font-bold text-sm text-gray-900 mb-2">Verifikasi Pembayaran</h4>
                <div class="flex gap-2">
                    <form action="/admin/order-update.php" method="POST" class="flex-1">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="action" value="verifikasi_terima">
                        <button type="submit" class="btn btn-success w-full text-white btn-sm" onclick="return confirm('Verifikasi pembayaran ini valid dan ubah status jadi Lunas?')">Terima</button>
                    </form>
                    <form action="/admin/order-update.php" method="POST" class="flex-1">
                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                        <input type="hidden" name="action" value="verifikasi_tolak">
                        <button type="submit" class="btn btn-error w-full text-white btn-sm" onclick="return confirm('Tolak bukti pembayaran ini?')">Tolak</button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Action Manual Mark as Lunas -->
            <?php if (in_array($order['status_pembayaran'], ['pending', 'ditolak'])): ?>
                <h4 class="font-bold text-sm text-gray-900 mb-2 mt-4">Ubah Pembayaran Manual</h4>
                <form action="/admin/order-update.php" method="POST">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="hidden" name="action" value="mark_lunas">
                    <button type="submit" class="btn btn-outline btn-success w-full btn-sm" onclick="return confirm('Tandai pesanan ini sebagai Lunas? (Gunakan ini jika pembeli bayar langsung/di luar sistem)')">
                        Tandai Lunas
                    </button>
                </form>
            <?php endif; ?>

            <!-- Action Update Status Order -->
            <?php if ($order['status_pembayaran'] === 'lunas' && $order['status_order'] !== 'selesai'): ?>
                <h4 class="font-bold text-sm text-gray-900 mb-2 mt-4">Update Status Pesanan</h4>
                <form action="/admin/order-update.php" method="POST">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="hidden" name="action" value="update_status">
                    <div class="flex gap-2">
                        <select name="status_order" class="select select-bordered select-sm w-full focus:select-primary">
                            <option value="pending" <?= $order['status_order'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="diproses" <?= $order['status_order'] == 'diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="dikirim" <?= $order['status_order'] == 'dikirim' ? 'selected' : '' ?>>Dikirim / Siap Diambil</option>
                            <option value="selesai" <?= $order['status_order'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm text-white">Simpan</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <!-- Payment Info -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-lg text-gray-900 mb-4 border-b pb-2">Informasi Pembayaran</h3>
            <table class="table table-sm text-sm mb-4">
                <tr>
                    <td class="text-gray-500 w-1/3 px-0">Metode</td>
                    <td class="font-medium text-right px-0"><?= ucwords(str_replace('_', ' ', $order['metode_pembayaran'])) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 px-0">Total Belanja</td>
                    <td class="font-medium text-right px-0"><?= formatRupiah($order['total_harga']) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 px-0">Ongkos Kirim</td>
                    <td class="font-medium text-right px-0"><?= formatRupiah($order['ongkir']) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 px-0">Kode Unik</td>
                    <td class="font-medium text-warning text-right px-0"><?= sprintf("%03d", $order['kode_unik']) ?></td>
                </tr>
                <tr class="text-base border-t border-gray-200">
                    <td class="font-bold text-gray-900 px-0 pt-2">Total Bayar</td>
                    <td class="font-extrabold text-primary text-right px-0 pt-2"><?= formatRupiah($order['total_bayar']) ?></td>
                </tr>
            </table>

            <?php if($order['bukti_pembayaran']): ?>
                <div class="mt-4 pt-4 border-t border-gray-100 text-center">
                    <p class="text-sm font-semibold mb-2">Bukti Pembayaran</p>
                    <a href="/uploads/bukti/<?= $order['bukti_pembayaran'] ?>" target="_blank" class="block rounded-lg overflow-hidden border border-gray-200 hover:opacity-80 transition cursor-zoom-in">
                        <img src="/uploads/bukti/<?= $order['bukti_pembayaran'] ?>" alt="Bukti Transfer" class="w-full h-auto">
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

    </main>
</div>
</body>
</html>
