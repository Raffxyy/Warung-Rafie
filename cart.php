<?php
// cart.php
require_once 'includes/header.php';
require_once 'includes/middleware.php';

requireUser(); // Only regular users can access cart

$userId = getCurrentUserId();

// Fetch Cart Items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.jumlah, p.id as product_id, p.nama, p.slug, p.harga, p.gambar, p.stok, p.satuan,
           d.nilai as diskon_nilai, d.tipe as diskon_tipe
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN discounts d ON p.diskon_id = d.id AND d.is_active = 1 AND CURDATE() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$totalBelanja = 0;
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">Keranjang Belanja</h1>

    <?php if (empty($cartItems)): ?>
        <div class="text-center py-20 bg-white rounded-2xl shadow-sm border border-gray-100">
            <div class="text-6xl mb-4">🛒</div>
            <h3 class="text-xl font-bold text-gray-700">Keranjang Anda kosong</h3>
            <p class="text-gray-500 mt-2">Yuk, cari produk kebutuhan harian Anda!</p>
            <a href="/products.php" class="btn btn-primary mt-6 text-white px-8">Mulai Belanja</a>
        </div>
    <?php else: ?>
        <div class="flex flex-col lg:flex-row gap-8">
            <!-- Cart Items -->
            <div class="flex-grow">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <?php foreach($cartItems as $item): ?>
                        <?php 
                            // Calculate final price
                            $hargaFinal = $item['harga'];
                            if ($item['diskon_nilai']) {
                                if ($item['diskon_tipe'] == 'persen') {
                                    $hargaFinal = $item['harga'] - ($item['harga'] * ($item['diskon_nilai'] / 100));
                                } else {
                                    $hargaFinal = $item['harga'] - $item['diskon_nilai'];
                                }
                            }
                            $subtotal = $hargaFinal * $item['jumlah'];
                            $totalBelanja += $subtotal;
                            
                            $imagePath = $item['gambar'] ? '/uploads/products/' . $item['gambar'] : 'https://placehold.co/200x200?text=No+Image';
                        ?>
                        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row gap-6 items-center cart-item-<?= $item['cart_id'] ?>">
                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($item['nama']) ?>" class="w-24 h-24 rounded-xl object-cover border border-gray-100" />
                            
                            <div class="flex-grow text-center sm:text-left w-full sm:w-auto">
                                <h3 class="font-bold text-lg text-gray-900 leading-tight mb-1">
                                    <a href="/product-detail.php?slug=<?= $item['slug'] ?>" class="hover:text-primary"><?= htmlspecialchars($item['nama']) ?></a>
                                </h3>
                                <div class="text-primary font-bold"><?= formatRupiah($hargaFinal) ?></div>
                                <?php if($item['diskon_nilai']): ?>
                                    <div class="text-xs text-gray-400 line-through"><?= formatRupiah($item['harga']) ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="flex items-center gap-4">
                                <div class="join border border-gray-200 rounded-lg">
                                    <?php $step = ($item['satuan'] == 'kg') ? 0.25 : 1; ?>
                                    <button onclick="updateCart(<?= $item['cart_id'] ?>, 'decrease', <?= $step ?>)" class="btn btn-sm btn-ghost join-item" <?= $item['jumlah'] <= $step ? 'disabled' : '' ?>>-</button>
                                    <input type="text" value="<?= (float)$item['jumlah'] ?> <?= ucfirst($item['satuan']) ?>" class="input input-sm join-item w-20 text-center pointer-events-none font-bold" />
                                    <button onclick="updateCart(<?= $item['cart_id'] ?>, 'increase', <?= $step ?>)" class="btn btn-sm btn-ghost join-item" <?= $item['jumlah'] >= $item['stok'] ? 'disabled' : '' ?>>+</button>
                                </div>
                                <div class="font-bold text-lg min-w-[120px] text-right hidden md:block">
                                    <?= formatRupiah($subtotal) ?>
                                </div>
                                <button onclick="removeFromCart(<?= $item['cart_id'] ?>)" class="btn btn-sm btn-circle btn-ghost text-error" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Cart Summary -->
            <div class="w-full lg:w-96 flex-shrink-0">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h3 class="font-bold text-xl text-gray-900 mb-6">Ringkasan Belanja</h3>
                    
                    <div class="flex justify-between mb-4 text-gray-600">
                        <span>Total Harga (<?= count($cartItems) ?> Barang)</span>
                        <span class="font-medium"><?= formatRupiah($totalBelanja) ?></span>
                    </div>
                    
                    <div class="divider my-4"></div>
                    
                    <div class="flex justify-between mb-6">
                        <span class="font-bold text-lg text-gray-900">Total</span>
                        <span class="font-extrabold text-2xl text-primary"><?= formatRupiah($totalBelanja) ?></span>
                    </div>
                    
                    <a href="/checkout.php" class="btn btn-primary w-full text-white btn-lg shadow-lg shadow-primary/30 rounded-xl">Beli Sekarang (<?= count($cartItems) ?>)</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateCart(cartId, action, step = 1) {
    fetch('/api/cart-update.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `cart_id=${cartId}&action=${action}&step=${step}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            window.location.reload();
        } else {
            showToast(data.message || 'Gagal mengubah keranjang', 'error');
        }
    });
}

function removeFromCart(cartId) {
    showConfirmModal('Apakah Anda yakin ingin menghapus produk ini dari keranjang?', function() {
        fetch('/api/cart-remove.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `cart_id=${cartId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                window.location.reload();
            } else {
                showToast('Gagal menghapus produk', 'error');
            }
        });
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
