<?php
// products.php
require_once 'includes/header.php';

$search = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$categorySlug = isset($_GET['kategori']) ? sanitize($_GET['kategori']) : '';

// Base Query
$query = "
    SELECT p.*, c.nama as kategori_nama, d.nilai as diskon_nilai, d.tipe as diskon_tipe 
    FROM products p 
    LEFT JOIN categories c ON p.kategori_id = c.id
    LEFT JOIN discounts d ON p.diskon_id = d.id AND d.is_active = 1 AND CURDATE() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
    WHERE p.is_active = 1
";
$params = [];

if ($search) {
    $query .= " AND p.nama LIKE ?";
    $params[] = "%$search%";
}

if ($categorySlug) {
    $query .= " AND c.slug = ?";
    $params[] = $categorySlug;
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Fetch Categories for Sidebar
$stmtCat = $pdo->query("SELECT * FROM categories ORDER BY nama ASC");
$categories = $stmtCat->fetchAll();
?>

<div class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-900">
            <?= $search ? 'Pencarian: "' . htmlspecialchars($search) . '"' : ($categorySlug ? 'Kategori: ' . ucwords(str_replace('-', ' ', $categorySlug)) : 'Semua Produk') ?>
        </h1>
        <div class="text-sm breadcrumbs mt-2">
            <ul>
                <li><a href="/">Beranda</a></li>
                <li class="font-semibold text-primary">Produk</li>
            </ul>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 py-8 flex flex-col md:flex-row gap-8">
    
    <!-- Sidebar Filters -->
    <aside class="w-full md:w-64 flex-shrink-0">
        <div class="card bg-white shadow-sm border border-gray-100 sticky top-24">
            <div class="card-body p-5">
                <h3 class="font-bold text-lg mb-4 pb-2 border-b">Kategori</h3>
                <ul class="space-y-2">
                    <li>
                        <a href="/products.php" class="block py-1 hover:text-primary <?= !$categorySlug ? 'text-primary font-semibold' : 'text-gray-600' ?>">Semua Kategori</a>
                    </li>
                    <?php foreach($categories as $cat): ?>
                        <li>
                            <a href="/products.php?kategori=<?= $cat['slug'] ?>" class="block py-1 hover:text-primary <?= $categorySlug === $cat['slug'] ? 'text-primary font-semibold' : 'text-gray-600' ?>">
                                <?= htmlspecialchars($cat['nama']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </aside>

    <!-- Product Grid -->
    <main class="flex-grow">
        <div class="mb-6 flex justify-between items-center">
            <p class="text-gray-500">Menampilkan <?= count($products) ?> produk</p>
            
            <form action="/products.php" method="GET" class="flex gap-2">
                <?php if($categorySlug): ?>
                    <input type="hidden" name="kategori" value="<?= htmlspecialchars($categorySlug) ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari..." class="input input-bordered input-sm w-full max-w-xs focus:input-primary" />
                <button type="submit" class="btn btn-primary btn-sm text-white">Cari</button>
            </form>
        </div>

        <?php if(empty($products)): ?>
            <div class="text-center py-20 bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="text-6xl mb-4">🛒</div>
                <h3 class="text-xl font-bold text-gray-700">Produk tidak ditemukan</h3>
                <p class="text-gray-500 mt-2">Coba cari dengan kata kunci lain atau pilih kategori yang berbeda.</p>
                <a href="/products.php" class="btn btn-outline btn-primary mt-6">Lihat Semua Produk</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                <?php foreach($products as $product): ?>
                    <?php 
                        // Calculate final price if discounted
                        $hargaFinal = $product['harga'];
                        if ($product['diskon_nilai']) {
                            if ($product['diskon_tipe'] == 'persen') {
                                $hargaFinal = $product['harga'] - ($product['harga'] * ($product['diskon_nilai'] / 100));
                            } else {
                                $hargaFinal = $product['harga'] - $product['diskon_nilai'];
                            }
                        }
                        $imagePath = $product['gambar'] ? '/uploads/products/' . $product['gambar'] : 'https://placehold.co/400x400?text=No+Image';
                    ?>
                    <div class="card bg-white shadow-sm border border-gray-100 product-card relative overflow-hidden group">
                        <?php if($product['diskon_nilai']): ?>
                            <div class="absolute top-2 right-2 z-10 bg-error text-white text-xs font-bold px-2 py-1 rounded">
                                Diskon <?= $product['diskon_tipe'] == 'persen' ? round($product['diskon_nilai']).'%' : formatRupiah($product['diskon_nilai']) ?>
                            </div>
                        <?php endif; ?>
                        
                        <figure class="px-4 pt-4 relative aspect-square">
                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($product['nama']) ?>" class="rounded-xl object-cover w-full h-full group-hover:scale-105 transition duration-500" />
                        </figure>
                        <div class="card-body p-4">
                            <div class="text-xs text-primary font-medium mb-1"><?= htmlspecialchars($product['kategori_nama']) ?></div>
                            <h3 class="card-title text-base line-clamp-2 leading-tight h-10">
                                <a href="/product-detail.php?slug=<?= $product['slug'] ?>" class="hover:text-primary transition"><?= htmlspecialchars($product['nama']) ?></a>
                            </h3>
                            
                            <div class="mt-2">
                                <?php if($product['diskon_nilai']): ?>
                                    <p class="text-xs text-gray-400 line-through"><?= formatRupiah($product['harga']) ?></p>
                                <?php endif; ?>
                                <p class="font-bold text-lg text-gray-900"><?= formatRupiah($hargaFinal) ?></p>
                            </div>
                            
                            <div class="card-actions justify-between items-center mt-3">
                                <span class="text-xs text-gray-500">Stok: <?= $product['stok'] ?></span>
                                <?php if($product['stok'] > 0): ?>
                                    <?php if(isLoggedIn()): ?>
                                        <button onclick="addToCart(<?= $product['id'] ?>)" class="btn btn-primary btn-sm w-full mt-2 text-white shadow">
                                            + Keranjang
                                        </button>
                                    <?php else: ?>
                                        <a href="/login.php" class="btn btn-primary btn-sm w-full mt-2 text-white shadow">
                                            Login
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <button disabled class="btn btn-disabled btn-sm w-full mt-2">Habis</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
