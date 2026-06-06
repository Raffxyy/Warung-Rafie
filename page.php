<?php
// page.php
require_once 'includes/header.php';

$slug = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

$pages = [
    'tentang-kami' => [
        'title' => 'Tentang Kami',
        'content' => '
            <p class="mb-4"><strong>Warung Rafie</strong> adalah toko kelontong modern yang menyediakan berbagai macam kebutuhan pokok sehari-hari dengan harga terjangkau dan kualitas terbaik.</p>
            <p class="mb-4">Kami berkomitmen untuk memberikan pelayanan yang cepat, mudah, dan terpercaya bagi seluruh pelanggan kami, baik untuk pembelian langsung maupun melalui pemesanan online.</p>
            <p><strong>Lokasi:</strong> Perumahan puri cendana Blok F 18 No 30 Rt 001 Rw 048</p>
        '
    ],
    'cara-belanja' => [
        'title' => 'Cara Belanja',
        'content' => '
            <ol class="list-decimal pl-5 space-y-3">
                <li>Silakan daftar akun terlebih dahulu atau login jika sudah memiliki akun.</li>
                <li>Cari produk yang Anda butuhkan di halaman <strong>Produk</strong>.</li>
                <li>Klik tombol <strong>Tambah ke Keranjang</strong> pada produk yang diinginkan.</li>
                <li>Buka halaman keranjang Anda dan klik <strong>Lanjut ke Pembayaran</strong>.</li>
                <li>Pilih metode pengiriman dan metode pembayaran, lalu selesaikan pesanan.</li>
                <li>Lakukan pembayaran sesuai instruksi dan unggah bukti transfer.</li>
            </ol>
        '
    ],
    'pengiriman' => [
        'title' => 'Pengiriman',
        'content' => '
            <p class="mb-4">Kami menyediakan dua metode pengiriman:</p>
            <ul class="list-disc pl-5 space-y-2">
                <li><strong>Diantar ke Rumah:</strong> Kurir kami akan mengantarkan pesanan langsung ke alamat Anda. Dikenakan ongkos kirim flat Rp 1.000 untuk area lokal.</li>
                <li><strong>Ambil di Tempat:</strong> Anda dapat mengambil pesanan Anda langsung di toko kami tanpa biaya tambahan (Gratis).</li>
            </ul>
        '
    ],
    'faq' => [
        'title' => 'FAQ (Pertanyaan yang Sering Diajukan)',
        'content' => '
            <div class="space-y-4">
                <div>
                    <h4 class="font-bold">Apakah produk yang dijual selalu segar?</h4>
                    <p class="text-gray-600">Ya, kami selalu menjaga kualitas dan tanggal kedaluwarsa setiap produk kami.</p>
                </div>
                <div>
                    <h4 class="font-bold">Berapa lama batas waktu pembayaran?</h4>
                    <p class="text-gray-600">Batas waktu pembayaran adalah 30 menit setelah pesanan dibuat. Jika melewati waktu tersebut, pesanan otomatis dibatalkan.</p>
                </div>
            </div>
        '
    ],
    'syarat-ketentuan' => [
        'title' => 'Syarat & Ketentuan',
        'content' => '
            <p class="mb-4">Dengan menggunakan layanan Warung Rafie, Anda menyetujui syarat dan ketentuan berikut:</p>
            <ul class="list-disc pl-5 space-y-2">
                <li>Harga produk dapat berubah sewaktu-waktu tanpa pemberitahuan sebelumnya.</li>
                <li>Pesanan yang sudah dibayar tidak dapat dibatalkan sepihak oleh pembeli.</li>
                <li>Kami berhak menolak atau membatalkan pesanan jika terindikasi adanya kecurangan.</li>
            </ul>
        '
    ],
    'kebijakan-privasi' => [
        'title' => 'Kebijakan Privasi',
        'content' => '
            <p class="mb-4">Kami sangat menghargai privasi Anda. Data pribadi yang Anda masukkan saat mendaftar atau memesan hanya akan digunakan untuk keperluan pemrosesan pesanan dan tidak akan dibagikan kepada pihak ketiga tanpa izin Anda.</p>
        '
    ]
];

if (!isset($pages[$slug])) {
    echo "<div class='max-w-4xl mx-auto px-4 py-16 text-center'><h1 class='text-3xl font-bold'>Halaman Tidak Ditemukan</h1><a href='/' class='btn btn-primary mt-4'>Kembali ke Beranda</a></div>";
    require_once 'includes/footer.php';
    exit;
}

$page = $pages[$slug];
?>

<div class="max-w-4xl mx-auto px-4 py-12 min-h-[60vh]">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 md:p-12">
        <h1 class="text-3xl font-bold text-gray-900 mb-8 border-b pb-4"><?= $page['title'] ?></h1>
        <div class="prose prose-blue max-w-none text-gray-700 leading-relaxed">
            <?= $page['content'] ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
