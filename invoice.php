<?php
// invoice.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Cek autentikasi
if (!isLoggedIn()) {
    header("Location: /login.php");
    exit;
}

// Load settings toko
$namaToko   = getSetting($pdo, 'nama_toko', 'Warung Rafie');
$alamatToko = getSetting($pdo, 'alamat_toko', 'Perumahan puri cendana Blok F 18 No 30 Rt 001 Rw 048');

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil Order
$stmt = $pdo->prepare("SELECT o.*, u.nama as customer_name, u.email as customer_email, u.phone as customer_phone 
                       FROM orders o 
                       LEFT JOIN users u ON o.user_id = u.id 
                       WHERE o.id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die("Pesanan tidak ditemukan.");
}

// Pastikan hanya pemilik pesanan atau admin/kasir yang bisa melihat
if (!isAdmin() && !isKasir() && $order['user_id'] != getCurrentUserId()) {
    die("Akses ditolak.");
}

// Ambil Detail Order
$stmtDetail = $pdo->prepare("
    SELECT od.*, p.nama, p.satuan
    FROM order_details od 
    JOIN products p ON od.product_id = p.id 
    WHERE od.order_id = ?
");
$stmtDetail->execute([$orderId]);
$details = $stmtDetail->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></title>
    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
        .invoice-box {
            max-width: 800px;
            margin: 40px auto;
            padding: 40px;
            background: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-radius: 8px;
        }
        @media print {
            body { background-color: white; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .invoice-box { margin: 0; padding: 0; box-shadow: none; max-width: 100%; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="text-gray-800">

<div class="no-print text-center pt-8">
    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-6 rounded-lg shadow-md transition">
        🖨️ Cetak / Simpan PDF
    </button>
    <button onclick="window.history.back()" class="ml-4 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-6 rounded-lg transition">
        Kembali
    </button>
</div>

<div class="invoice-box">
    <!-- Header -->
    <div class="flex justify-between items-start border-b border-gray-200 pb-8 mb-8">
        <div>
            <h1 class="text-3xl font-extrabold text-blue-600 tracking-tight">INVOICE</h1>
            <p class="text-sm text-gray-500 mt-1">#ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></p>
            <span class="inline-block px-3 py-1 mt-2 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                LUNAS
            </span>
        </div>
        <div class="text-right">
            <h2 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($namaToko) ?></h2>
            <p class="text-sm text-gray-500 mt-1">Belanja Kebutuhan Harian Mudah & Cepat</p>
            <p class="text-sm text-gray-500"><?= htmlspecialchars($alamatToko) ?></p>
        </div>
    </div>
    
    <!-- Info -->
    <div class="grid grid-cols-2 gap-8 mb-8">
        <div>
            <p class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-2">Ditagihkan Kepada:</p>
            <h3 class="font-bold text-gray-900"><?= htmlspecialchars($order['customer_name'] ?? 'Pelanggan (Guest)') ?></h3>
            <?php if($order['customer_email']): ?>
                <p class="text-sm text-gray-600"><?= htmlspecialchars($order['customer_email']) ?></p>
            <?php endif; ?>
            <?php if($order['customer_phone']): ?>
                <p class="text-sm text-gray-600"><?= htmlspecialchars($order['customer_phone']) ?></p>
            <?php endif; ?>
            
            <?php if($order['metode_pengiriman'] == 'diantar' && !empty($order['alamat_user'])): ?>
                <p class="text-sm text-gray-600 mt-2"><strong>Alamat Pengiriman:</strong><br/>
                <?= nl2br(htmlspecialchars($order['alamat_user'])) ?></p>
                <?php if(!empty($order['patokan'])): ?>
                    <p class="text-xs text-gray-500">Patokan: <?= htmlspecialchars($order['patokan']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="text-right">
            <p class="text-sm font-semibold text-gray-400 uppercase tracking-wider mb-2">Detail Transaksi:</p>
            <table class="w-full text-sm">
                <tr>
                    <td class="text-gray-500 py-1 text-right pr-4">Tanggal</td>
                    <td class="font-medium text-gray-900"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 py-1 text-right pr-4">Tipe Pesanan</td>
                    <td class="font-medium text-gray-900"><?= ucwords($order['tipe_order']) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 py-1 text-right pr-4">Metode Bayar</td>
                    <td class="font-medium text-gray-900 uppercase"><?= str_replace('_', ' ', $order['metode_pembayaran']) ?></td>
                </tr>
                <tr>
                    <td class="text-gray-500 py-1 text-right pr-4">Pengiriman</td>
                    <td class="font-medium text-gray-900 capitalize"><?= str_replace('_', ' ', $order['metode_pengiriman']) ?></td>
                </tr>
            </table>
        </div>
    </div>
    
    <!-- Table -->
    <table class="w-full mb-8">
        <thead>
            <tr class="border-b-2 border-gray-200">
                <th class="text-left py-3 text-sm font-bold text-gray-700">Deskripsi Barang</th>
                <th class="text-center py-3 text-sm font-bold text-gray-700">Jumlah</th>
                <th class="text-right py-3 text-sm font-bold text-gray-700">Harga Satuan</th>
                <th class="text-right py-3 text-sm font-bold text-gray-700">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($details as $item): ?>
            <tr class="border-b border-gray-100">
                <td class="py-4 text-sm text-gray-900 font-medium"><?= htmlspecialchars($item['nama']) ?></td>
                <td class="py-4 text-sm text-gray-600 text-center"><?= (float)$item['jumlah'] ?> <?= $item['satuan'] ?></td>
                <td class="py-4 text-sm text-gray-600 text-right"><?= formatRupiah($item['harga']) ?></td>
                <td class="py-4 text-sm text-gray-900 font-semibold text-right"><?= formatRupiah($item['harga'] * $item['jumlah']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Summary -->
    <div class="flex justify-end">
        <div class="w-72">
            <div class="flex justify-between py-2 text-sm text-gray-600">
                <span>Total Barang</span>
                <span class="font-medium text-gray-900"><?= formatRupiah($order['total_harga']) ?></span>
            </div>
            
            <?php if($order['ongkir'] > 0): ?>
            <div class="flex justify-between py-2 text-sm text-gray-600">
                <span>Ongkos Kirim (<?= (float)$order['jarak'] ?> km)</span>
                <span class="font-medium text-gray-900"><?= formatRupiah($order['ongkir']) ?></span>
            </div>
            <?php endif; ?>
            
            <?php if($order['kode_unik'] > 0): ?>
            <div class="flex justify-between py-2 text-sm text-gray-600">
                <span>Kode Unik</span>
                <span class="font-medium text-gray-900"><?= $order['kode_unik'] ?></span>
            </div>
            <?php endif; ?>
            
            <?php if($order['potongan_poin'] > 0): ?>
            <div class="flex justify-between py-2 text-sm text-red-600">
                <span>Diskon Poin (<?= $order['poin_digunakan'] ?> Poin)</span>
                <span class="font-medium">- <?= formatRupiah($order['potongan_poin']) ?></span>
            </div>
            <?php endif; ?>
            
            <div class="flex justify-between py-3 border-t-2 border-gray-200 mt-2">
                <span class="font-bold text-gray-900">Total Pembayaran</span>
                <span class="font-extrabold text-blue-600 text-xl"><?= formatRupiah($order['total_bayar']) ?></span>
            </div>
        </div>
    </div>
    
    <!-- Footer -->
    <div class="border-t border-gray-200 mt-12 pt-8 text-center text-sm text-gray-500">
        <p class="font-medium text-gray-900 mb-1">Terima kasih telah berbelanja di Warung Rafie!</p>
        <p>Invoice ini sah dan diproses oleh komputer, tidak memerlukan tanda tangan basah.</p>
    </div>
</div>

</body>
</html>
