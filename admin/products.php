<?php
// admin/products.php
require_once 'includes/admin-header.php';


// Handle Search
$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';

// Fetch Products
$query = "
    SELECT p.*, c.nama as kategori_nama 
    FROM products p 
    LEFT JOIN categories c ON p.kategori_id = c.id
";
$params = [];

if ($search) {
    $query .= " WHERE p.nama LIKE ?";
    $params[] = "%$search%";
}

$query .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();
?>

<div class="mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Kelola Produk</h1>
        <p class="text-gray-500 text-sm mt-1">Daftar semua produk yang dijual di warung.</p>
    </div>
    <a href="/admin/product-form.php" class="btn btn-primary text-white">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
        Tambah Produk
    </a>
</div>

<?= getFlashMessage('product_success') ?>
<?= getFlashMessage('product_error') ?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 border-b border-gray-100">
        <form action="" method="GET" class="flex gap-2 w-full max-w-sm">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama produk..." class="input input-sm input-bordered focus:input-primary w-full" />
            <button type="submit" class="btn btn-sm btn-primary text-white">Cari</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead class="bg-gray-50 text-gray-500">
                <tr>
                    <th class="w-16">ID</th>
                    <th>Info Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-8 text-gray-500">Tidak ada produk ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach($products as $product): ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="text-gray-500"><?= $product['id'] ?></td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="avatar">
                                        <div class="mask mask-squircle w-12 h-12 bg-gray-100 border border-gray-200">
                                            <?php $imagePath = $product['gambar'] ? '/uploads/products/' . $product['gambar'] : 'https://placehold.co/100x100?text=No+Image'; ?>
                                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($product['nama']) ?>" />
                                        </div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-900"><?= htmlspecialchars($product['nama']) ?></div>
                                        <div class="text-xs text-gray-500">Slug: <?= htmlspecialchars($product['slug']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($product['kategori_nama'] ?: '-') ?></td>
                            <td class="font-medium text-gray-900"><?= formatRupiah($product['harga']) ?></td>
                            <td>
                                <div class="badge <?= $product['stok'] > 10 ? 'badge-ghost' : ($product['stok'] > 0 ? 'badge-warning' : 'badge-error text-white') ?>">
                                    <?= $product['stok'] ?>
                                </div>
                            </td>
                            <td>
                                <?php if($product['is_active']): ?>
                                    <span class="badge badge-success text-white badge-sm">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-error text-white badge-sm">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <a href="/admin/product-form.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-ghost btn-square text-info" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                </a>
                                <form action="/admin/product-delete.php" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-ghost btn-square text-error" title="Hapus">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </form>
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
