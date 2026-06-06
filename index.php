<?php
// index.php
require_once 'includes/header.php';

// Fetch Banner Content
$stmt = $pdo->prepare("SELECT * FROM contents WHERE tipe = 'banner' AND is_active = 1 LIMIT 1");
$stmt->execute();
$banner = $stmt->fetch();

// Fetch Categories
$stmt = $pdo->prepare("SELECT * FROM categories ORDER BY nama ASC LIMIT 4");
$stmt->execute();
$categories = $stmt->fetchAll();

// Fetch Latest Products
$stmt = $pdo->prepare("
    SELECT p.*, c.nama as kategori_nama, d.nilai as diskon_nilai, d.tipe as diskon_tipe 
    FROM products p 
    LEFT JOIN categories c ON p.kategori_id = c.id
    LEFT JOIN discounts d ON p.diskon_id = d.id AND d.is_active = 1 AND CURDATE() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
    WHERE p.is_active = 1 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
$stmt->execute();
$products = $stmt->fetchAll();
?>

<!-- Hero Section -->
<?php
$jamBukaIdx  = getSetting($pdo, 'jam_buka', '05:30');
$jamTutupIdx = getSetting($pdo, 'jam_tutup', '21:00');
$isTokoOpen  = (date('H:i') >= $jamBukaIdx && date('H:i') <= $jamTutupIdx);
?>
<div class="bg-primary text-white py-16 md:py-24 px-4 relative overflow-hidden">
    <div class="absolute inset-0 opacity-10">
        <svg class="h-full w-full" viewBox="0 0 100 100" preserveAspectRatio="none">
            <polygon fill="currentColor" points="0,100 100,0 100,100"/>
        </svg>
    </div>
    <div class="max-w-7xl mx-auto relative z-10 flex flex-col md:flex-row items-center gap-10">
        <div class="md:w-1/2 text-center md:text-left">
            <h1 class="text-4xl md:text-5xl font-bold mb-4 leading-tight">
                <?= $banner ? htmlspecialchars($banner['judul']) : 'Belanja Kebutuhan Harian Lebih Mudah' ?>
            </h1>
            <p class="text-lg md:text-xl mb-6 opacity-90 text-balance">
                <?= $banner ? htmlspecialchars($banner['isi']) : 'Dapatkan produk segar dan berkualitas dengan harga terbaik. Pengiriman cepat langsung ke rumah Anda.' ?>
            </p>
            <!-- Jam Real-time & Status Toko -->
            <div class="flex flex-wrap items-center gap-3 mb-6 justify-center md:justify-start">
                <div class="bg-white/20 backdrop-blur-sm rounded-xl px-4 py-2 flex items-center gap-2">
                    <span class="text-lg">🕒</span>
                    <span id="heroClockIdx" class="font-mono font-bold text-lg tracking-wider">--:--:--</span>
                    <span class="text-blue-100 text-sm">WIB</span>
                </div>
                <span class="badge text-sm font-bold px-4 py-3 <?= $isTokoOpen ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900' ?>" id="heroStatusIdx">
                    <?= $isTokoOpen ? '🟢 BUKA' : '🔴 TUTUP' ?>
                </span>
            </div>
            <div class="flex gap-3 justify-center md:justify-start flex-wrap">
                <a href="/products.php" class="btn btn-warning text-gray-900 border-none btn-lg shadow-lg">Belanja Sekarang</a>
                <a href="/toko.php" class="btn btn-outline border-white/50 text-white btn-lg hover:bg-white/20">Info Toko</a>
            </div>
        </div>
        <div class="md:w-1/2 hidden md:block">
            <?php $heroImage = ($banner && $banner['gambar']) ? '/uploads/contents/' . $banner['gambar'] : 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=800&q=80'; ?>
            <img src="<?= $heroImage ?>" alt="Grocery" class="rounded-2xl shadow-2xl transform rotate-3 hover:rotate-0 transition duration-500 w-full h-auto object-cover max-h-96" />
        </div>
    </div>
</div>
<script>
(function(){
    const jamBuka  = '<?= $jamBukaIdx ?>';
    const jamTutup = '<?= $jamTutupIdx ?>';
    function tick() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2,'0');
        const m = String(now.getMinutes()).padStart(2,'0');
        const s = String(now.getSeconds()).padStart(2,'0');
        const el = document.getElementById('heroClockIdx');
        if (el) el.textContent = `${h}:${m}:${s}`;
        const curr = `${h}:${m}`;
        const open = curr >= jamBuka && curr <= jamTutup;
        const badge = document.getElementById('heroStatusIdx');
        if (badge) {
            badge.textContent = open ? '🟢 BUKA' : '🔴 TUTUP';
            badge.className = `badge text-sm font-bold px-4 py-3 ${open ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900'}`;
        }
    }
    tick(); setInterval(tick, 1000);
})();
</script>

<!-- Category Section -->
<div class="max-w-7xl mx-auto px-4 py-12">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
        Kategori Pilihan
    </h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php foreach($categories as $cat): ?>
        <a href="/products.php?kategori=<?= $cat['slug'] ?>" class="card bg-white shadow-sm border border-gray-100 hover:shadow-md transition product-card">
            <div class="card-body p-6 text-center">
                <h3 class="font-semibold text-lg text-gray-700"><?= htmlspecialchars($cat['nama']) ?></h3>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Latest Products -->
<div class="bg-white">
    <div class="max-w-7xl mx-auto px-4 py-12">
        <div class="flex justify-between items-end mb-8">
            <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
                <svg class="w-6 h-6 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                Produk Terbaru
            </h2>
            <a href="/products.php" class="text-primary font-medium hover:underline">Lihat Semua →</a>
        </div>
        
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
                                    <button onclick="addToCart(<?= $product['id'] ?>)" class="btn btn-primary btn-sm btn-circle text-white shadow" title="Tambah ke keranjang">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                    </button>
                                <?php else: ?>
                                    <a href="/login.php" class="btn btn-primary btn-sm btn-circle text-white shadow" title="Login untuk beli">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-error badge-sm">Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
