<?php
// toko.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/middleware.php';

$namaToko    = getSetting($pdo, 'nama_toko', 'Warung Rafie');
$deskripsi   = getSetting($pdo, 'deskripsi_toko', '');
$alamat      = getSetting($pdo, 'alamat_toko', '');
$whatsapp    = getSetting($pdo, 'whatsapp_toko', '');
$instagram   = getSetting($pdo, 'instagram_toko', '');
$facebook    = getSetting($pdo, 'facebook_toko', '');
$jamBuka     = getSetting($pdo, 'jam_buka', '05:30');
$jamTutup    = getSetting($pdo, 'jam_tutup', '21:00');
$minBelanja  = (int)getSetting($pdo, 'min_belanja_antar', '20000');
$maxJarak    = (float)getSetting($pdo, 'max_jarak_antar', '5');

$currentTime = date('H:i');
$isBuka      = ($currentTime >= $jamBuka && $currentTime <= $jamTutup);

require_once 'includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 py-10">

    <!-- Page Title -->
    <div class="mb-8">
        <h1 class="text-3xl font-extrabold text-gray-900">Informasi Toko</h1>
        <p class="text-gray-500 mt-1">Semua yang perlu Anda ketahui tentang <?= htmlspecialchars($namaToko) ?></p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Kolom Kiri: Info Toko + Jam Real-time -->
        <div class="lg:col-span-2 space-y-6">

            <!-- Card Info Toko -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="bg-gradient-to-r from-primary to-blue-700 p-6 text-white">
                    <div class="flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h2 class="text-2xl font-bold"><?= htmlspecialchars($namaToko) ?></h2>
                            <p class="text-blue-100 text-sm mt-1"><?= htmlspecialchars($deskripsi) ?></p>
                        </div>
                        <span class="badge text-sm font-bold px-4 py-3 <?= $isBuka ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900' ?>">
                            <?= $isBuka ? '🟢 BUKA' : '🔴 TUTUP' ?>
                        </span>
                    </div>
                </div>
                <div class="p-6 space-y-4 text-sm">
                    <!-- Alamat -->
                    <?php if ($alamat): ?>
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">📍</span>
                        <div>
                            <p class="font-semibold text-gray-700">Alamat</p>
                            <p class="text-gray-500"><?= htmlspecialchars($alamat) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- WhatsApp -->
                    <?php if ($whatsapp): ?>
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">📱</span>
                        <div>
                            <p class="font-semibold text-gray-700">WhatsApp</p>
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>"
                               target="_blank"
                               class="text-green-600 font-medium hover:underline">
                                +<?= htmlspecialchars($whatsapp) ?>
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- Jam Operasional -->
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">🕐</span>
                        <div>
                            <p class="font-semibold text-gray-700">Jam Operasional</p>
                            <p class="text-gray-500"><?= $jamBuka ?> – <?= $jamTutup ?> WIB (Setiap Hari)</p>
                        </div>
                    </div>
                    <!-- Sosial Media -->
                    <?php if ($instagram || $facebook): ?>
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">🌐</span>
                        <div>
                            <p class="font-semibold text-gray-700">Media Sosial</p>
                            <div class="flex gap-3 mt-1 flex-wrap">
                                <?php if ($instagram): ?>
                                <a href="https://instagram.com/<?= htmlspecialchars($instagram) ?>" target="_blank"
                                   class="btn btn-xs btn-outline gap-1 rounded-full">
                                    📸 @<?= htmlspecialchars($instagram) ?>
                                </a>
                                <?php endif; ?>
                                <?php if ($facebook): ?>
                                <a href="https://facebook.com/<?= htmlspecialchars($facebook) ?>" target="_blank"
                                   class="btn btn-xs btn-outline gap-1 rounded-full">
                                    👍 <?= htmlspecialchars($facebook) ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card Kalkulator Ongkir -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-lg text-gray-900 mb-1">🚚 Kalkulator Ongkos Kirim</h3>
                <p class="text-sm text-gray-500 mb-4">Cek estimasi ongkir dari lokasi Anda ke toko kami secara otomatis.</p>

                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800 mb-5 space-y-1">
                    <p>📦 Minimal belanja: <strong><?= formatRupiah($minBelanja) ?></strong></p>
                    <p>📍 Jangkauan pengantaran: <strong><?= $maxJarak ?> km</strong></p>
                    <p class="pt-1 text-xs text-blue-600">Tarif: 0–2 km = Rp 1.000 &nbsp;|&nbsp; 2–3 km = Rp 2.000 &nbsp;|&nbsp; 3–5 km = Rp 3.000</p>
                </div>

                <button id="btnDeteksi" onclick="deteksiLokasi()"
                        class="btn btn-primary text-white w-full gap-2 mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Deteksi Lokasi Saya
                </button>

                <!-- Loading -->
                <div id="loadingOngkir" class="hidden text-center py-4 text-gray-500">
                    <span class="loading loading-spinner loading-md"></span>
                    <p class="text-sm mt-2">Mengambil lokasi & menghitung ongkir...</p>
                </div>

                <!-- Hasil -->
                <div id="hasilOngkir" class="hidden"></div>
            </div>

        </div>

        <!-- Kolom Kanan: Jam Real-time + Shortcut -->
        <div class="space-y-6">

            <!-- Jam Real-time -->
            <div class="bg-gradient-to-br from-gray-900 to-gray-800 text-white rounded-2xl shadow-md p-6 text-center">
                <p class="text-xs text-gray-400 uppercase tracking-widest mb-2">Waktu Sekarang</p>
                <div id="realtimeClock" class="text-4xl font-mono font-bold tracking-wide text-white mb-1">--:--:--</div>
                <div class="text-sm text-gray-400">WIB (GMT+7)</div>
                <div class="mt-4 pt-4 border-t border-gray-700">
                    <p class="text-xs text-gray-400">Status Toko</p>
                    <span id="statusToko" class="badge mt-1 text-sm font-bold px-4 py-2 <?= $isBuka ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900' ?>">
                        <?= $isBuka ? '🟢 BUKA' : '🔴 TUTUP' ?>
                    </span>
                    <p class="text-xs text-gray-500 mt-2"><?= $jamBuka ?> – <?= $jamTutup ?> WIB</p>
                </div>
            </div>

            <!-- Shortcut Navigasi -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h3 class="font-bold text-gray-700 mb-3 text-sm uppercase tracking-wider">Menu Cepat</h3>
                <div class="space-y-2">
                    <a href="/products.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-blue-50 hover:text-primary transition group">
                        <span class="text-2xl">🛒</span>
                        <div>
                            <p class="font-semibold text-sm">Belanja Produk</p>
                            <p class="text-xs text-gray-400">Lihat semua produk kami</p>
                        </div>
                    </a>
                    <a href="/cart.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-blue-50 hover:text-primary transition group">
                        <span class="text-2xl">🧺</span>
                        <div>
                            <p class="font-semibold text-sm">Keranjang</p>
                            <p class="text-xs text-gray-400">Lihat keranjang belanja</p>
                        </div>
                    </a>
                    <a href="/orders.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-blue-50 hover:text-primary transition group">
                        <span class="text-2xl">📦</span>
                        <div>
                            <p class="font-semibold text-sm">Pesanan Saya</p>
                            <p class="text-xs text-gray-400">Cek status pesanan</p>
                        </div>
                    </a>
                    <a href="/profile.php" class="flex items-center gap-3 p-3 rounded-xl hover:bg-blue-50 hover:text-primary transition group">
                        <span class="text-2xl">👤</span>
                        <div>
                            <p class="font-semibold text-sm">Profil Saya</p>
                            <p class="text-xs text-gray-400">Kelola akun & alamat</p>
                        </div>
                    </a>
                    <?php if ($whatsapp): ?>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>" target="_blank"
                       class="flex items-center gap-3 p-3 rounded-xl hover:bg-green-50 hover:text-green-700 transition group">
                        <span class="text-2xl">💬</span>
                        <div>
                            <p class="font-semibold text-sm">Hubungi Kami</p>
                            <p class="text-xs text-gray-400">Chat WhatsApp langsung</p>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Jam Real-time
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('realtimeClock').textContent = `${h}:${m}:${s}`;

    // Update status buka/tutup live
    const jamBuka  = '<?= $jamBuka ?>';
    const jamTutup = '<?= $jamTutup ?>';
    const current  = `${h}:${m}`;
    const isBuka   = current >= jamBuka && current <= jamTutup;
    const badge    = document.getElementById('statusToko');
    if (badge) {
        badge.textContent    = isBuka ? '🟢 BUKA' : '🔴 TUTUP';
        badge.className      = `badge mt-1 text-sm font-bold px-4 py-2 ${isBuka ? 'bg-green-400 text-green-900' : 'bg-red-400 text-red-900'}`;
    }
}
updateClock();
setInterval(updateClock, 1000);

// Kalkulator Ongkir
function deteksiLokasi() {
    const btn     = document.getElementById('btnDeteksi');
    const loading = document.getElementById('loadingOngkir');
    const hasil   = document.getElementById('hasilOngkir');

    // Cek HTTPS dulu (geolocation wajib HTTPS di production)
    if (location.protocol !== 'https:' && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
        hasil.innerHTML = `
            <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                <p class="font-bold text-red-700">⚠️ Koneksi HTTP Terdeteksi</p>
                <p class="text-sm text-red-600 mt-1">Fitur deteksi lokasi hanya bekerja di koneksi <strong>HTTPS</strong>. Pastikan website Anda diakses via <code>https://</code>.</p>
            </div>`;
        hasil.classList.remove('hidden');
        return;
    }

    if (!navigator.geolocation) {
        hasil.innerHTML = `<div class="alert alert-error text-sm">Browser Anda tidak mendukung geolocation.</div>`;
        hasil.classList.remove('hidden');
        return;
    }

    loading.classList.remove('hidden');
    hasil.classList.add('hidden');
    btn.disabled = true;

    navigator.geolocation.getCurrentPosition(
        function(pos) {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            fetch(`/api/hitung-ongkir.php?lat=${lat}&lon=${lon}`)
                .then(r => r.json())
                .then(data => {
                    loading.classList.add('hidden');
                    btn.disabled = false;
                    hasil.classList.remove('hidden');

                    if (data.status === 'diluar_jangkauan') {
                        hasil.innerHTML = `
                            <div class="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
                                <div class="text-4xl mb-2">😔</div>
                                <p class="font-bold text-red-700">Di Luar Jangkauan</p>
                                <p class="text-sm text-red-600 mt-1">${data.pesan}</p>
                                <p class="text-xs text-gray-400 mt-2">Jarak Anda: <strong>${data.jarak} km</strong></p>
                            </div>`;
                    } else {
                        const ongkirText = data.ongkir > 0 ? 'Rp ' + data.ongkir.toLocaleString('id-ID') : 'Gratis';
                        hasil.innerHTML = `
                            <div class="bg-green-50 border border-green-200 rounded-xl p-4">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="font-bold text-green-800">✅ Dalam Jangkauan</span>
                                    <span class="badge badge-success text-white">${data.jarak} km</span>
                                </div>
                                <div class="flex justify-between text-sm py-2 border-b border-green-100">
                                    <span class="text-gray-600">Jarak ke Toko</span>
                                    <span class="font-semibold">${data.jarak} km</span>
                                </div>
                                <div class="flex justify-between text-sm py-2 border-b border-green-100">
                                    <span class="text-gray-600">Estimasi Ongkir</span>
                                    <span class="font-bold text-primary text-base">${ongkirText}</span>
                                </div>
                                <div class="flex justify-between text-sm py-2">
                                    <span class="text-gray-600">Min. Belanja</span>
                                    <span class="font-semibold">Rp ${data.min_belanja.toLocaleString('id-ID')}</span>
                                </div>
                                <a href="/products.php" class="btn btn-primary text-white btn-sm w-full mt-3">Belanja Sekarang</a>
                            </div>`;
                    }
                })
                .catch(() => {
                    loading.classList.add('hidden');
                    btn.disabled = false;
                    hasil.innerHTML = `<div class="alert alert-error text-sm">Gagal menghitung ongkir. Coba lagi.</div>`;
                    hasil.classList.remove('hidden');
                });
        },
        function(err) {
            loading.classList.add('hidden');
            btn.disabled = false;
            let msg = 'Akses lokasi ditolak. Izinkan akses lokasi di browser Anda.';
            if (err.code === 1) msg = '🔒 Izin lokasi ditolak. Klik ikon gembok/kunci di address bar browser, lalu izinkan akses lokasi.';
            if (err.code === 2) msg = '📡 Lokasi tidak tersedia. Pastikan GPS aktif.';
            if (err.code === 3) msg = '⏱️ Waktu habis. Coba lagi.';
            hasil.innerHTML = `<div class="alert alert-warning text-sm">${msg}</div>`;
            hasil.classList.remove('hidden');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
    );
}
</script>

<?php require_once 'includes/footer.php'; ?>
