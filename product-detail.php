<?php
// product-detail.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

if (!$slug) {
    header("Location: /products.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.nama as kategori_nama, c.slug as kategori_slug, d.nilai as diskon_nilai, d.tipe as diskon_tipe 
    FROM products p 
    LEFT JOIN categories c ON p.kategori_id = c.id
    LEFT JOIN discounts d ON p.diskon_id = d.id AND d.is_active = 1 AND CURDATE() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
    WHERE p.slug = ? AND p.is_active = 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    // 404
    echo "<div class='min-h-screen flex items-center justify-center'><div class='text-center'>
          <h1 class='text-4xl font-bold mb-4'>Produk tidak ditemukan</h1>
          <a href='/products.php' class='btn btn-primary'>Kembali ke Produk</a>
          </div></div>";
    require_once 'includes/footer.php';
    exit;
}

// Calculate final price
$hargaFinal = $product['harga'];
if ($product['diskon_nilai']) {
    if ($product['diskon_tipe'] == 'persen') {
        $hargaFinal = $product['harga'] - ($product['harga'] * ($product['diskon_nilai'] / 100));
    } else {
        $hargaFinal = $product['harga'] - $product['diskon_nilai'];
    }
}
$imagePath = $product['gambar'] ? '/uploads/products/' . $product['gambar'] : 'https://placehold.co/800x800?text=No+Image';

// Fetch related products
$stmtRel = $pdo->prepare("SELECT slug, nama, harga, gambar, stok FROM products WHERE kategori_id = ? AND id != ? AND is_active = 1 LIMIT 4");
$stmtRel->execute([$product['kategori_id'], $product['id']]);
$related = $stmtRel->fetchAll();

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="text-sm breadcrumbs mb-6">
        <ul>
            <li><a href="/">Beranda</a></li>
            <li><a href="/products.php">Produk</a></li>
            <li><a href="/products.php?kategori=<?= $product['kategori_slug'] ?>"><?= htmlspecialchars($product['kategori_nama']) ?></a></li>
            <li class="font-semibold text-primary truncate max-w-[200px]"><?= htmlspecialchars($product['nama']) ?></li>
        </ul>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-12">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-6 lg:p-10">
            <!-- Product Image -->
            <div class="relative">
                <?php if($product['diskon_nilai']): ?>
                    <div class="absolute top-4 left-4 z-10 bg-error text-white text-sm font-bold px-3 py-1 rounded-lg shadow-lg">
                        Diskon <?= $product['diskon_tipe'] == 'persen' ? round($product['diskon_nilai']).'%' : formatRupiah($product['diskon_nilai']) ?>
                    </div>
                <?php endif; ?>
                <div class="aspect-square rounded-2xl overflow-hidden border border-gray-100">
                    <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($product['nama']) ?>" class="w-full h-full object-cover hover:scale-105 transition duration-500 cursor-zoom-in" />
                </div>
            </div>

            <!-- Product Info -->
            <div class="flex flex-col">
                <div class="mb-4">
                    <span class="badge badge-primary badge-outline mb-2"><?= htmlspecialchars($product['kategori_nama']) ?></span>
                    <h1 class="text-3xl md:text-4xl font-bold text-gray-900 leading-tight mb-2"><?= htmlspecialchars($product['nama']) ?></h1>
                </div>

                <div class="mb-6 pb-6 border-b border-gray-100">
                    <?php if($product['diskon_nilai']): ?>
                        <div class="text-lg text-gray-400 line-through mb-1"><?= formatRupiah($product['harga']) ?></div>
                    <?php endif; ?>
                    <div class="text-4xl font-extrabold text-primary"><?= formatRupiah($hargaFinal) ?></div>
                </div>

                <div class="mb-6 flex-grow">
                    <h3 class="font-semibold text-lg text-gray-900 mb-2">Deskripsi Produk</h3>
                    <div class="prose prose-sm md:prose-base text-gray-600 max-w-none">
                        <?= nl2br(htmlspecialchars($product['deskripsi'])) ?>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-xl p-5 border border-slate-100">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="text-sm">
                            <span class="text-gray-500">Stok Tersedia:</span>
                            <span class="font-bold text-gray-900 <?= $product['stok'] > 0 ? '' : 'text-error' ?>">
                                <?= $product['stok'] > 0 ? (float)$product['stok'] . ' ' . ucfirst($product['satuan']) : 'Habis' ?>
                            </span>
                        </div>
                    </div>

                    <?php if($product['stok'] > 0): ?>
                        <?php if(isLoggedIn()): ?>
                            <div class="flex flex-col sm:flex-row gap-4 items-end">
                                <?php if ($product['satuan'] == 'kg'): ?>
                                    <div class="form-control w-full sm:w-auto">
                                        <label class="label"><span class="label-text font-medium">Pilih Berat</span></label>
                                        <select id="qty" class="select select-bordered focus:select-primary font-bold">
                                            <option value="1">1 Kg</option>
                                            <option value="0.5">0.5 Kg</option>
                                            <option value="0.25">0.25 Kg</option>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <div class="form-control w-full sm:w-24">
                                        <label class="label"><span class="label-text font-medium">Jumlah</span></label>
                                        <input type="number" id="qty" min="1" max="<?= (int)$product['stok'] ?>" value="1" step="1" class="input input-bordered focus:input-primary text-center font-bold" />
                                    </div>
                                <?php endif; ?>
                                <button onclick="addToCart(<?= $product['id'] ?>, document.getElementById('qty').value)" class="btn btn-primary w-full sm:flex-grow text-white shadow-lg shadow-primary/30">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                    Masukkan Keranjang
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning shadow-sm">
                                <div>
                                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                                    <span>Silakan <a href="/login.php" class="font-bold underline">Login</a> untuk menambahkan produk ke keranjang.</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn btn-disabled w-full">Maaf, Stok Habis</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if(count($related) > 0): ?>
    <div class="mb-10">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Produk Terkait</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
            <?php foreach($related as $rel): ?>
                <?php $relImagePath = $rel['gambar'] ? '/uploads/products/' . $rel['gambar'] : 'https://placehold.co/400x400?text=No+Image'; ?>
                <div class="card bg-white shadow-sm border border-gray-100 product-card relative overflow-hidden group">
                    <figure class="px-4 pt-4 relative aspect-square">
                        <img src="<?= $relImagePath ?>" alt="<?= htmlspecialchars($rel['nama']) ?>" class="rounded-xl object-cover w-full h-full group-hover:scale-105 transition duration-500" />
                    </figure>
                    <div class="card-body p-4 text-center">
                        <h3 class="card-title text-base justify-center line-clamp-2 leading-tight h-10">
                            <a href="/product-detail.php?slug=<?= $rel['slug'] ?>" class="hover:text-primary transition"><?= htmlspecialchars($rel['nama']) ?></a>
                        </h3>
                        <p class="font-bold text-lg text-primary mt-2"><?= formatRupiah($rel['harga']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php require_once 'includes/footer.php'; ?>
