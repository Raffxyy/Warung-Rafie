<?php
// kasir/pos.php
require_once 'includes/header.php';

// Fetch Active Products
$stmt = $pdo->query("SELECT p.*, c.nama as kategori_nama FROM products p LEFT JOIN categories c ON p.kategori_id = c.id WHERE p.is_active = 1 ORDER BY p.nama ASC");
$products = $stmt->fetchAll();

$loyaltyPointsRate = getSetting($pdo, 'loyalty_per_rupiah', '30000');
$loyaltyDiscount = getSetting($pdo, 'loyalty_potongan_per_10', '5000');
?>

<div class="h-[calc(100vh-theme(spacing.16)-theme(spacing.8))] flex flex-col lg:flex-row gap-6">
    
    <!-- Kiri: Produk List -->
    <div class="flex-1 bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col overflow-hidden">
        <div class="p-4 border-b border-gray-100 bg-gray-50 flex gap-4">
            <input type="text" id="pos-search" placeholder="Cari produk (Nama atau SKU)..." class="input input-bordered w-full focus:input-secondary" />
            <select id="pos-category" class="select select-bordered focus:select-secondary hidden sm:block">
                <option value="">Semua Kategori</option>
                <?php
                $cats = [];
                foreach($products as $p) {
                    if($p['kategori_nama'] && !in_array($p['kategori_nama'], $cats)) $cats[] = $p['kategori_nama'];
                }
                foreach($cats as $c) echo "<option value='".htmlspecialchars($c)."'>".htmlspecialchars($c)."</option>";
                ?>
            </select>
        </div>
        
        <div class="flex-1 p-4 overflow-y-auto" id="pos-products-container">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4" id="pos-products">
                <?php foreach($products as $p): ?>
                    <?php 
                        $img = $p['gambar'] ? '/uploads/products/'.$p['gambar'] : 'https://placehold.co/150x150?text=No+Img'; 
                        $outOfStock = $p['stok'] <= 0;
                    ?>
                    <div class="product-card card bg-base-100 border border-gray-100 cursor-pointer <?= $outOfStock ? 'opacity-50 grayscale' : 'hover:shadow-md hover:border-secondary transition' ?>" 
                         data-id="<?= $p['id'] ?>" 
                         data-nama="<?= htmlspecialchars($p['nama']) ?>" 
                         data-harga="<?= $p['harga'] ?>" 
                         data-stok="<?= $p['stok'] ?>" 
                         data-satuan="<?= $p['satuan'] ?>"
                         data-kategori="<?= htmlspecialchars($p['kategori_nama']) ?>"
                         onclick="<?= $outOfStock ? '' : 'addToPosCart(this)' ?>">
                        <figure class="px-3 pt-3 relative">
                            <img src="<?= $img ?>" alt="<?= htmlspecialchars($p['nama']) ?>" class="rounded-xl h-24 w-full object-cover" />
                            <?php if($outOfStock): ?>
                                <div class="absolute inset-0 flex items-center justify-center bg-white/60">
                                    <span class="badge badge-error">Habis</span>
                                </div>
                            <?php endif; ?>
                        </figure>
                        <div class="p-3 text-center">
                            <h2 class="text-sm font-bold text-gray-800 line-clamp-2 h-10 leading-tight"><?= htmlspecialchars($p['nama']) ?></h2>
                            <p class="text-secondary font-bold mt-1 text-sm"><?= formatRupiah($p['harga']) ?>/<?= $p['satuan'] ?></p>
                            <p class="text-xs text-gray-400 mt-1">Stok: <span id="stock-display-<?= $p['id'] ?>"><?= (float)$p['stok'] ?></span></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Kanan: Keranjang & Pembayaran -->
    <div class="w-full lg:w-[400px] bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col overflow-hidden shrink-0">
        <div class="p-4 border-b border-gray-100 bg-slate-900 text-white">
            <h3 class="font-bold text-lg">Keranjang Pembelian</h3>
        </div>
        
        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto p-4 bg-gray-50/50">
            <div class="text-center text-gray-400 py-10" id="empty-cart-msg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto mb-2 opacity-20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                Belum ada produk dipilih
            </div>
            <div id="pos-cart-items"></div>
        </div>
        
        <!-- Member & Loyalty (Optional) -->
        <div class="p-4 border-t border-gray-100 bg-white">
            <div class="form-control mb-2">
                <div class="input-group flex w-full">
                    <input type="text" id="member-email" placeholder="Email Member (Opsional)" class="input input-bordered input-sm flex-1 focus:input-secondary" />
                    <button type="button" class="btn btn-sm btn-secondary text-white" onclick="checkMember()">Cek</button>
                </div>
            </div>
            <div id="member-info" class="text-xs text-gray-500 hidden mb-2">
                Member: <strong id="member-name" class="text-gray-900"></strong> | Poin: <strong id="member-points" class="text-secondary"></strong>
                <label class="cursor-pointer label justify-start gap-2 mt-1 py-0 hidden" id="use-points-container">
                    <input type="checkbox" id="use-points" class="checkbox checkbox-xs checkbox-secondary" onchange="calculateTotal()" />
                    <span class="label-text text-xs">Gunakan <span id="points-to-use">0</span> Poin (Potongan <span id="points-discount">0</span>)</span>
                </label>
            </div>
        </div>
        
        <!-- Summary -->
        <div class="p-4 border-t border-gray-100 bg-slate-50">
            <div class="flex justify-between text-sm mb-1 text-gray-600">
                <span>Subtotal</span>
                <span id="pos-subtotal" class="font-medium">Rp 0</span>
            </div>
            <div class="flex justify-between text-sm mb-3 text-error hidden" id="discount-row">
                <span>Potongan Member</span>
                <span id="pos-discount" class="font-medium">- Rp 0</span>
            </div>
            <div class="flex justify-between items-end mb-4">
                <span class="font-bold text-gray-900">Total</span>
                <span id="pos-total" class="font-extrabold text-2xl text-secondary">Rp 0</span>
            </div>
            
            <div class="form-control mb-4">
                <label class="label py-1"><span class="label-text text-xs font-bold">Metode Pembayaran</span></label>
                <div class="join w-full">
                    <input class="join-item btn flex-1 bg-white hover:bg-gray-100 border-gray-300" type="radio" name="payment_method" value="tunai" aria-label="Tunai" checked />
                    <input class="join-item btn flex-1 bg-white hover:bg-gray-100 border-gray-300" type="radio" name="payment_method" value="qris" aria-label="QRIS" />
                </div>
            </div>
            
            <button class="btn btn-secondary w-full text-white shadow-lg shadow-secondary/30 text-lg" id="btn-checkout" onclick="processCheckout()" disabled>
                Bayar Sekarang
            </button>
        </div>
    </div>
</div>

<script>
let cart = [];
let memberData = null;
const DISCOUNT_PER_10_POINTS = <?= $loyaltyDiscount ?>;

// Search Logic
document.getElementById('pos-search').addEventListener('input', filterProducts);
document.getElementById('pos-category').addEventListener('change', filterProducts);

function filterProducts() {
    const q = document.getElementById('pos-search').value.toLowerCase();
    const cat = document.getElementById('pos-category').value.toLowerCase();
    
    document.querySelectorAll('.product-card').forEach(card => {
        const nama = card.dataset.nama.toLowerCase();
        const k = card.dataset.kategori.toLowerCase();
        
        const matchQ = nama.includes(q);
        const matchCat = cat === '' || k === cat;
        
        if (matchQ && matchCat) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function addToPosCart(element) {
    const id = element.dataset.id;
    const nama = element.dataset.nama;
    const harga = parseFloat(element.dataset.harga);
    const stok = parseFloat(element.dataset.stok);
    const satuan = element.dataset.satuan;
    
    // Check if exists
    const existing = cart.find(i => i.id === id);
    if (existing) {
        const step = satuan === 'kg' ? 0.25 : 1;
        if (existing.qty + step > stok) {
            showToast('Stok tidak mencukupi!', 'error');
            return;
        }
        existing.qty += step;
    } else {
        const qty = satuan === 'kg' ? 0.25 : 1;
        if (qty > stok) {
            showToast('Stok tidak mencukupi!', 'error');
            return;
        }
        cart.push({ id, nama, harga, qty, stok, satuan });
    }
    
    renderCart();
}

function updatePosCartQty(id, action) {
    const item = cart.find(i => i.id === id);
    if (!item) return;
    
    const step = item.satuan === 'kg' ? 0.25 : 1;
    
    if (action === 'plus') {
        if (item.qty + step > item.stok) {
            showToast('Stok tidak mencukupi!', 'error');
            return;
        }
        item.qty += step;
    } else if (action === 'minus') {
        item.qty -= step;
        if (item.qty <= 0) {
            cart = cart.filter(i => i.id !== id);
        }
    }
    renderCart();
}

function renderCart() {
    const container = document.getElementById('pos-cart-items');
    const emptyMsg = document.getElementById('empty-cart-msg');
    
    if (cart.length === 0) {
        container.innerHTML = '';
        emptyMsg.style.display = 'block';
        document.getElementById('btn-checkout').disabled = true;
    } else {
        emptyMsg.style.display = 'none';
        let html = '';
        cart.forEach(item => {
            const subtotal = item.harga * item.qty;
            html += `
            <div class="bg-white p-3 rounded-xl shadow-sm border border-gray-100 mb-2 flex justify-between items-center">
                <div class="flex-1">
                    <h4 class="font-bold text-sm text-gray-800 leading-tight">${item.nama}</h4>
                    <div class="text-xs text-secondary font-medium mt-1">${formatRupiahJS(item.harga)}</div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="join border border-gray-200 rounded-lg">
                        <button onclick="updatePosCartQty('${item.id}', 'minus')" class="btn btn-xs btn-ghost join-item px-2">-</button>
                        <div class="join-item px-2 flex items-center justify-center text-xs font-bold min-w-[3rem]">${item.qty}</div>
                        <button onclick="updatePosCartQty('${item.id}', 'plus')" class="btn btn-xs btn-ghost join-item px-2">+</button>
                    </div>
                    <div class="font-bold text-gray-900 w-20 text-right text-sm">${formatRupiahJS(subtotal)}</div>
                </div>
            </div>
            `;
        });
        container.innerHTML = html;
        document.getElementById('btn-checkout').disabled = false;
    }
    
    calculateTotal();
    updateDisplayedStock();
}

function updateDisplayedStock() {
    document.querySelectorAll('.product-card').forEach(card => {
        const id = card.dataset.id;
        const totalStok = parseFloat(card.dataset.stok);
        const inCart = cart.find(i => i.id === id);
        const qtyInCart = inCart ? inCart.qty : 0;
        
        const remaining = totalStok - qtyInCart;
        
        const display = document.getElementById('stock-display-' + id);
        if (display) {
            display.innerText = remaining;
        }
        
        if (remaining <= 0) {
            card.classList.add('opacity-50', 'grayscale');
            card.classList.remove('hover:shadow-md', 'hover:border-secondary');
        } else {
            card.classList.remove('opacity-50', 'grayscale');
            card.classList.add('hover:shadow-md', 'hover:border-secondary');
        }
    });
}

function calculateTotal() {
    let subtotal = 0;
    cart.forEach(item => subtotal += (item.harga * item.qty));
    
    document.getElementById('pos-subtotal').innerText = formatRupiahJS(subtotal);
    
    let discount = 0;
    if (memberData && document.getElementById('use-points').checked) {
        const points = parseInt(memberData.loyalty_points);
        if (points >= 10) {
            const multiples = Math.floor(points / 10);
            discount = multiples * DISCOUNT_PER_10_POINTS;
            
            // Limit discount to subtotal
            if (discount > subtotal) discount = subtotal;
            
            document.getElementById('pos-discount').innerText = '- ' + formatRupiahJS(discount);
            document.getElementById('discount-row').classList.remove('hidden');
        }
    } else {
        document.getElementById('discount-row').classList.add('hidden');
    }
    
    const total = subtotal - discount;
    document.getElementById('pos-total').innerText = formatRupiahJS(total);
}

function formatRupiahJS(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(angka);
}

function checkMember() {
    const email = document.getElementById('member-email').value;
    if (!email) {
        showToast('Masukkan email member', 'error');
        return;
    }
    
    fetch('/api/check-member.php?email=' + encodeURIComponent(email))
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            memberData = data.user;
            document.getElementById('member-info').classList.remove('hidden');
            document.getElementById('member-name').innerText = data.user.nama;
            document.getElementById('member-points').innerText = data.user.loyalty_points;
            
            if (data.user.loyalty_points >= 10) {
                const multiples = Math.floor(data.user.loyalty_points / 10);
                const maxDiscount = multiples * DISCOUNT_PER_10_POINTS;
                document.getElementById('use-points-container').classList.remove('hidden');
                document.getElementById('points-to-use').innerText = multiples * 10;
                document.getElementById('points-discount').innerText = formatRupiahJS(maxDiscount);
            } else {
                document.getElementById('use-points-container').classList.add('hidden');
                document.getElementById('use-points').checked = false;
            }
            showToast('Member ditemukan!', 'success');
        } else {
            memberData = null;
            document.getElementById('member-info').classList.add('hidden');
            document.getElementById('use-points').checked = false;
            showToast('Member tidak ditemukan', 'error');
        }
        calculateTotal();
    });
}

function processCheckout() {
    if (cart.length === 0) return;
    
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    const usePoints = memberData ? document.getElementById('use-points').checked : false;
    
    const payload = {
        cart: cart,
        payment_method: paymentMethod,
        user_id: memberData ? memberData.id : null,
        use_points: usePoints
    };
    
    document.getElementById('btn-checkout').disabled = true;
    document.getElementById('btn-checkout').innerHTML = '<span class="loading loading-spinner"></span> Memproses...';
    
    fetch('/api/pos-checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('Transaksi Berhasil!', 'success');
            setTimeout(() => {
                window.location.href = '/kasir/riwayat.php';
            }, 1500);
        } else {
            showToast(data.message || 'Gagal memproses transaksi', 'error');
            document.getElementById('btn-checkout').disabled = false;
            document.getElementById('btn-checkout').innerText = 'Bayar Sekarang';
        }
    })
    .catch(err => {
        showToast('Terjadi kesalahan jaringan', 'error');
        document.getElementById('btn-checkout').disabled = false;
        document.getElementById('btn-checkout').innerText = 'Bayar Sekarang';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
