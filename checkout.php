<?php
// checkout.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/middleware.php';

requireUser();

$userId = getCurrentUserId();
$user = getCurrentUser();

// Fetch user data
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$userDB = $stmtUser->fetch();

// Fetch Cart Items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.jumlah, p.id as product_id, p.nama, p.harga, p.stok,
           d.nilai as diskon_nilai, d.tipe as diskon_tipe
    FROM cart c
    JOIN products p ON c.product_id = p.id
    LEFT JOIN discounts d ON p.diskon_id = d.id AND d.is_active = 1 AND CURDATE() BETWEEN d.tanggal_mulai AND d.tanggal_selesai
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    header("Location: /cart.php");
    exit;
}

$totalHarga = 0;
foreach ($cartItems as $item) {
    $hargaFinal = $item['harga'];
    if ($item['diskon_nilai']) {
        if ($item['diskon_tipe'] == 'persen') {
            $hargaFinal = $item['harga'] - ($item['harga'] * ($item['diskon_nilai'] / 100));
        } else {
            $hargaFinal = $item['harga'] - $item['diskon_nilai'];
        }
    }
    $totalHarga += $hargaFinal * $item['jumlah'];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $metodePengiriman = sanitize($_POST['metode_pengiriman']);
    $alamatPilihan = isset($_POST['alamat_pilihan']) ? $_POST['alamat_pilihan'] : 'alamat_lain';
    $alamatInput = isset($_POST['alamat']) ? sanitize($_POST['alamat']) : '';
    $patokanInput = isset($_POST['patokan']) ? sanitize($_POST['patokan']) : '';
    
    $latUser = isset($_POST['latitude_user']) ? (float)$_POST['latitude_user'] : 0;
    $lonUser = isset($_POST['longitude_user']) ? (float)$_POST['longitude_user'] : 0;
    
    if ($metodePengiriman == 'diantar') {
        $alamat = ($alamatPilihan == 'alamat_rumah') ? $userDB['alamat'] : $alamatInput;
        $patokan = ($alamatPilihan == 'alamat_rumah') ? $userDB['patokan'] : $patokanInput;
        
        $jarak  = hitungJarakORS($pdo, $latUser, $lonUser);
        $ongkir = hitungOngkir($pdo, $jarak);
    } else {
        $alamat = '';
        $patokan = '';
        $jarak = 0;
        $ongkir = 0;
    }
    
    $catatan = isset($_POST['catatan']) ? sanitize($_POST['catatan']) : '';
    $metodePembayaran = sanitize($_POST['metode_pembayaran']);
    
    // Get Settings
    $jamBuka    = getSetting($pdo, 'jam_buka', '05:30');
    $jamTutup   = getSetting($pdo, 'jam_tutup', '21:00');
    $minBelanja = (float)getSetting($pdo, 'min_belanja_antar', '20000');
    $maxJarak   = (float)getSetting($pdo, 'max_jarak_antar', '5');
    
    $currentTime = date('H:i');
    // Tutup tepat di jam_tutup (pakai < bukan <=)
    $isTokoBuka = ($currentTime >= $jamBuka && $currentTime < $jamTutup);
    
    if (!$isTokoBuka) {
        $error = "Maaf, warung saat ini sedang tutup. Jam operasional kami adalah $jamBuka - $jamTutup WIB.";
    } elseif ($metodePengiriman == 'diantar' && empty($alamat)) {
        $error = "Alamat pengiriman wajib diisi.";
    } elseif ($metodePengiriman == 'diantar' && ($latUser == 0 || $lonUser == 0)) {
        $error = "Harap klik 'Ambil Lokasi Saya' terlebih dahulu untuk menghitung ongkos kirim.";
    } elseif ($metodePengiriman == 'diantar' && $ongkir === -1) {
        $error = "Maaf, lokasi pengiriman di luar jangkauan (maks. {$maxJarak} km).";
    } elseif ($metodePengiriman == 'diantar' && $totalHarga < $minBelanja) {
        $error = "Maaf, minimal belanja untuk pesanan diantar adalah Rp " . number_format($minBelanja, 0, ',', '.') . ".";
    } elseif (!in_array($metodePembayaran, ['transfer_bank', 'qris'])) {
        $error = "Pilih metode pembayaran yang valid.";
    } else {
        // Generate Nominal Unik
        $kodeUnik = generateKodeUnik();
        $totalBayar = $totalHarga + $ongkir + $kodeUnik;
        $expiredAt = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        
        // Kolom-kolom baru sudah dikelola oleh includes/migrations.php (auto-migration)

        try {
            $pdo->beginTransaction();
            
            // 1. Insert Order
            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (user_id, total_harga, kode_unik, total_bayar, metode_pengiriman, ongkir, metode_pembayaran, status_pembayaran, status_order, expired_at, catatan, latitude_user, longitude_user, jarak, alamat_user, patokan)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', 'pending', ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtOrder->execute([
                $userId, $totalHarga, $kodeUnik, $totalBayar, $metodePengiriman, $ongkir, $metodePembayaran, $expiredAt, $catatan, $latUser, $lonUser, $jarak, $alamat, $patokan
            ]);
            
            $orderId = $pdo->lastInsertId();
            
            // 2. Insert Order Details & Reduce Stock
            foreach ($cartItems as $item) {
                $hargaFinal = $item['harga'];
                if ($item['diskon_nilai']) {
                    if ($item['diskon_tipe'] == 'persen') {
                        $hargaFinal = $item['harga'] - ($item['harga'] * ($item['diskon_nilai'] / 100));
                    } else {
                        $hargaFinal = $item['harga'] - $item['diskon_nilai'];
                    }
                }
                
                $stmtDetail = $pdo->prepare("INSERT INTO order_details (order_id, product_id, jumlah, harga) VALUES (?, ?, ?, ?)");
                $stmtDetail->execute([$orderId, $item['product_id'], $item['jumlah'], $hargaFinal]);
                
                // Reduce Stock
                $newStock = $item['stok'] - $item['jumlah'];
                $stmtStock = $pdo->prepare("UPDATE products SET stok = ? WHERE id = ?");
                $stmtStock->execute([$newStock, $item['product_id']]);
            }
            
            // 3. Clear Cart
            $stmtClearCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmtClearCart->execute([$userId]);
            
            $pdo->commit();

            // ──── Notifikasi Telegram (Dipindahkan ke payment.php saat user upload bukti) ────
            /*
            try {
                require_once __DIR__ . '/includes/telegram.php';

                // Ambil data user & item untuk pesan notif
                $notifUser  = $pdo->prepare("SELECT nama, phone FROM users WHERE id = ?");
                $notifUser->execute([$userId]);
                $userData   = $notifUser->fetch(PDO::FETCH_ASSOC) ?: ['nama' => 'Tamu', 'phone' => '-'];

                $notifItems = $pdo->prepare("
                    SELECT p.nama, od.jumlah
                    FROM order_details od
                    JOIN products p ON od.product_id = p.id
                    WHERE od.order_id = ?
                ");
                $notifItems->execute([$orderId]);
                $itemData = $notifItems->fetchAll(PDO::FETCH_ASSOC);

                $orderData = [
                    'id'                => $orderId,
                    'total_bayar'       => $totalBayar,
                    'metode_pengiriman' => $metodePengiriman,
                    'metode_pembayaran' => $metodePembayaran,
                    'ongkir'            => $ongkir,
                    'jarak'             => $jarak ?? null,
                    'alamat_user'       => $alamat ?? '',
                    'patokan'           => $patokan ?? '',
                    'created_at'        => date('Y-m-d H:i:s'),
                ];

                $message = buildOrderNotifMessage($orderData, $userData, $itemData);
                sendTelegramNotification($message, $pdo);
            } catch (Exception $tgEx) {
                // Log saja, jangan ganggu user
                error_log('[Telegram Checkout] ' . $tgEx->getMessage());
            }
            */
            // ─────────────────────────────────────────────────────────────────

            setFlashMessage('order_success', 'Pesanan berhasil dibuat. Segera lakukan pembayaran.');
            header("Location: /payment.php?id=" . $orderId);
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 py-8 bg-gray-50 min-h-screen">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">Checkout</h1>

    <?php if ($error): ?>
        <div class="alert alert-error shadow-lg mb-6">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span><?= $error ?></span>
            </div>
        </div>
    <?php endif; ?>

    <form action="" method="POST" id="checkout-form">
        <div class="flex flex-col lg:flex-row gap-8">
            <div class="flex-grow space-y-6">
                <!-- Delivery Details -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        Metode Pengiriman
                    </h2>
                    
                    <div class="form-control mb-4">
                        <label class="label cursor-pointer justify-start gap-4 p-4 border border-gray-200 rounded-xl hover:bg-gray-50 transition">
                            <input type="radio" name="metode_pengiriman" value="ambil_ditempat" class="radio radio-primary" onchange="toggleAlamat()" checked />
                            <div>
                                <span class="label-text font-bold text-lg block">Ambil di Tempat (Toko)</span>
                                <span class="text-gray-500 text-sm">Gratis ongkir. Anda datang langsung ke Warung Rafie.</span>
                            </div>
                        </label>
                    </div>
                    <div class="form-control mb-4">
                        <label class="label cursor-pointer justify-start gap-4 p-4 border border-gray-200 rounded-xl hover:bg-gray-50 transition">
                            <input type="radio" name="metode_pengiriman" value="diantar" class="radio radio-primary" onchange="toggleAlamat()" />
                            <div>
                                <span class="label-text font-bold text-lg block">Diantar ke Rumah</span>
                                <span class="text-gray-500 text-sm">Ongkir menyesuaikan jarak lokasi pengiriman.</span>
                            </div>
                        </label>
                    </div>

                    <div id="alamat-container" class="hidden mt-4 bg-gray-50 p-4 rounded-xl border border-gray-100">
                        <h3 class="font-bold text-gray-900 mb-4">Informasi Alamat & Lokasi</h3>
                        
                        <?php if(!empty($userDB['alamat'])): ?>
                        <div class="form-control mb-2">
                            <label class="label cursor-pointer justify-start gap-3 items-start">
                                <input type="radio" name="alamat_pilihan" value="alamat_rumah" class="radio radio-primary radio-sm mt-1" onchange="toggleAlamatInput()" checked />
                                <div>
                                    <span class="label-text font-bold text-gray-900">Gunakan Alamat Profil</span>
                                    <span class="block text-sm text-gray-600 mt-1"><?= nl2br(htmlspecialchars($userDB['alamat'])) ?></span>
                                    <?php if(!empty($userDB['patokan'])): ?>
                                        <span class="block text-xs text-primary font-medium mt-1">Patokan: <?= htmlspecialchars($userDB['patokan']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </label>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-control mb-4">
                            <label class="label cursor-pointer justify-start gap-3">
                                <input type="radio" name="alamat_pilihan" value="alamat_lain" class="radio radio-primary radio-sm" onchange="toggleAlamatInput()" <?= empty($userDB['alamat']) ? 'checked' : '' ?> />
                                <span class="label-text font-bold text-gray-900">Kirim ke Alamat Lain</span>
                            </label>
                        </div>

                        <div class="form-control w-full mb-6 p-4 border border-gray-200 rounded-xl bg-white <?= empty($userDB['alamat']) ? '' : 'hidden' ?>" id="alamat-input-container">
                            <label class="label pt-0"><span class="label-text font-semibold">Alamat Lengkap</span></label>
                            <textarea name="alamat" class="textarea textarea-bordered h-24 focus:textarea-primary w-full" placeholder="Jalan, No. Rumah, RT/RW, Kelurahan, Kota..."></textarea>
                            
                            <label class="label mt-2"><span class="label-text font-semibold">Patokan (Opsional)</span></label>
                            <input type="text" name="patokan" class="input input-bordered focus:input-primary w-full" placeholder="Cth: Rumah cat hijau depan poskamling" />
                        </div>

                        <!-- Geolocation -->
                        <div class="p-4 border border-blue-100 bg-blue-50/50 rounded-xl">
                            <h4 class="font-semibold text-gray-900 mb-2">Lokasi Pengiriman</h4>
                            <p class="text-sm text-gray-600 mb-3">Kami membutuhkan lokasi Anda untuk menghitung jarak dan ongkos kirim. Pastikan Anda berada di lokasi pengiriman saat ini.</p>
                            
                            <input type="hidden" name="latitude_user" id="latitude_user" value="">
                            <input type="hidden" name="longitude_user" id="longitude_user" value="">
                            
                            <button type="button" id="btn-lokasi" onclick="getLocation()" class="btn btn-primary btn-sm rounded-full flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Ambil Lokasi Saya
                            </button>
                            
                            <div id="lokasi-status" class="mt-3 text-sm font-medium hidden"></div>
                        </div>
                    </div>
                    
                    <!-- Catatan -->
                    <div class="mt-6 border-t border-gray-100 pt-6">
                        <h3 class="font-bold text-lg text-gray-900 mb-4">Catatan Pesanan (Opsional)</h3>
                        <div class="form-control">
                            <textarea name="catatan" placeholder="Cth: Titip di pos satpam, atau tolong dibungkus plastik double..." class="textarea textarea-bordered focus:textarea-primary h-20 w-full"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>
                        Metode Pembayaran
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-control">
                            <label class="label cursor-pointer justify-start gap-4 p-4 border border-gray-200 rounded-xl hover:bg-gray-50 transition">
                                <input type="radio" name="metode_pembayaran" value="transfer_bank" class="radio radio-primary" checked />
                                <div>
                                    <span class="label-text font-bold block">Transfer Bank</span>
                                    <span class="text-gray-500 text-xs">BCA / Mandiri / BNI</span>
                                </div>
                            </label>
                        </div>
                        <div class="form-control">
                            <label class="label cursor-pointer justify-start gap-4 p-4 border border-gray-200 rounded-xl hover:bg-gray-50 transition">
                                <input type="radio" name="metode_pembayaran" value="qris" class="radio radio-primary" />
                                <div>
                                    <span class="label-text font-bold block">QRIS</span>
                                    <span class="text-gray-500 text-xs">Gopay / OVO / Dana / LinkAja</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="w-full lg:w-96 flex-shrink-0">
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sticky top-24">
                    <h3 class="font-bold text-xl text-gray-900 mb-4">Ringkasan Pesanan</h3>
                    
                    <div class="space-y-3 mb-4 max-h-64 overflow-y-auto pr-2">
                        <?php foreach($cartItems as $item): ?>
                            <?php 
                                $hargaFinal = $item['harga'];
                                if ($item['diskon_nilai']) {
                                    if ($item['diskon_tipe'] == 'persen') {
                                        $hargaFinal = $item['harga'] - ($item['harga'] * ($item['diskon_nilai'] / 100));
                                    } else {
                                        $hargaFinal = $item['harga'] - $item['diskon_nilai'];
                                    }
                                }
                            ?>
                            <div class="flex justify-between items-start text-sm">
                                <div class="flex gap-2 w-2/3">
                                    <span class="font-medium text-gray-800"><?= $item['jumlah'] ?>x</span>
                                    <span class="text-gray-600 truncate"><?= htmlspecialchars($item['nama']) ?></span>
                                </div>
                                <div class="font-medium text-gray-900 w-1/3 text-right">
                                    <?= formatRupiah($hargaFinal * $item['jumlah']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="divider my-4"></div>
                    
                    <div class="space-y-2 text-sm text-gray-600 mb-4">
                        <div class="flex justify-between">
                            <span>Total Harga (<?= count($cartItems) ?> Barang)</span>
                            <span class="font-medium text-gray-900"><?= formatRupiah($totalHarga) ?></span>
                        </div>
                        <div class="flex justify-between" id="summary-jarak" style="display:none;">
                            <span>Jarak Lokasi</span>
                            <span class="font-medium text-gray-900" id="text-jarak">-</span>
                        </div>
                        <div class="flex justify-between" id="summary-ongkir" style="display:none;">
                            <span>Ongkos Kirim</span>
                            <span class="font-medium text-gray-900" id="text-ongkir">Menunggu lokasi...</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Kode Unik (Ditambahkan)</span>
                            <span class="font-medium text-primary">...</span>
                        </div>
                    </div>
                    
                    <div class="divider my-4"></div>
                    
                    <div class="flex justify-between items-end mb-6">
                        <span class="font-bold text-lg text-gray-900">Total Bayar</span>
                        <div class="text-right">
                            <div class="text-xs text-gray-500 mb-1">Estimasi</div>
                            <span class="font-extrabold text-2xl text-primary" id="total-estimasi"><?= formatRupiah($totalHarga) ?></span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-full text-white btn-lg shadow-lg shadow-primary/30 rounded-xl">Buat Pesanan</button>
                    <p class="text-xs text-center text-gray-500 mt-4">
                        Dengan membuat pesanan, Anda menyetujui syarat & ketentuan Warung Rafie.
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const baseTotal = <?= $totalHarga ?>;
let currentOngkir = 0;

function toggleAlamat() {
    const radioDiantar = document.querySelector('input[name="metode_pengiriman"][value="diantar"]');
    const alamatContainer = document.getElementById('alamat-container');
    const summaryOngkir = document.getElementById('summary-ongkir');
    const summaryJarak = document.getElementById('summary-jarak');
    const totalEstimasi = document.getElementById('total-estimasi');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    if (radioDiantar.checked) {
        alamatContainer.classList.remove('hidden');
        summaryOngkir.style.display = 'flex';
        summaryJarak.style.display = 'flex';
        totalEstimasi.innerText = formatRupiahJS(baseTotal + currentOngkir);
        toggleAlamatInput();
        
        // Disable submit until location is gathered
        if(currentOngkir === 0 && !document.getElementById('latitude_user').value) {
            submitBtn.disabled = true;
        }
    } else {
        alamatContainer.classList.add('hidden');
        summaryOngkir.style.display = 'none';
        summaryJarak.style.display = 'none';
        totalEstimasi.innerText = formatRupiahJS(baseTotal);
        document.querySelector('textarea[name="alamat"]').removeAttribute('required');
        submitBtn.disabled = false;
    }
}

function toggleAlamatInput() {
    const radioLain = document.querySelector('input[name="alamat_pilihan"][value="alamat_lain"]');
    const inputContainer = document.getElementById('alamat-input-container');
    const textarea = document.querySelector('textarea[name="alamat"]');
    const radioDiantar = document.querySelector('input[name="metode_pengiriman"][value="diantar"]');
    
    if (radioDiantar && !radioDiantar.checked) {
        textarea.removeAttribute('required');
        return;
    }
    
    if (radioLain && radioLain.checked) {
        inputContainer.classList.remove('hidden');
        textarea.setAttribute('required', 'required');
    } else {
        inputContainer.classList.add('hidden');
        textarea.removeAttribute('required');
    }
}

function getLocation() {
    const status = document.getElementById('lokasi-status');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    status.classList.remove('hidden');
    status.innerHTML = '<span class="loading loading-spinner loading-xs text-primary"></span> <span class="text-primary">📡 Mengambil lokasi...</span>';
    submitBtn.disabled = true;

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(showPosition, showError, {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        });
    } else {
        status.innerHTML = '<span class="text-error">❌ Geolocation tidak didukung oleh browser ini.</span>';
    }
}

function showPosition(position) {
    const lat = position.coords.latitude;
    const lon = position.coords.longitude;
    
    document.getElementById('latitude_user').value = lat;
    document.getElementById('longitude_user').value = lon;
    
    fetch('/api/hitung-ongkir.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lat: lat, lon: lon })
    })
    .then(response => response.json())
    .then(data => {
        const status = document.getElementById('lokasi-status');
        const submitBtn = document.querySelector('button[type="submit"]');
        
        if (data.status === 'success') {
            status.innerHTML = '<span class="text-success">✅ Lokasi berhasil didapat (' + data.jarak + ' km)</span>';
            document.getElementById('text-jarak').innerText = data.jarak + ' km';
            document.getElementById('text-ongkir').innerText = data.ongkir_formatted;
            
            currentOngkir = data.ongkir;
            document.getElementById('total-estimasi').innerText = formatRupiahJS(baseTotal + currentOngkir);
            submitBtn.disabled = false;
        } else {
            status.innerHTML = '<span class="text-error">❌ ' + data.message + '</span>';
            document.getElementById('text-jarak').innerText = data.jarak ? data.jarak + ' km' : '-';
            document.getElementById('text-ongkir').innerText = 'Tidak tersedia';
            
            currentOngkir = 0;
            document.getElementById('total-estimasi').innerText = formatRupiahJS(baseTotal);
            submitBtn.disabled = true;
        }
    })
    .catch(error => {
        document.getElementById('lokasi-status').innerHTML = '<span class="text-error">❌ Gagal menghitung ongkir. Coba lagi.</span>';
    });
}

function showError(error) {
    const status = document.getElementById('lokasi-status');
    let msg = "Terjadi kesalahan.";
    switch(error.code) {
        case error.PERMISSION_DENIED: msg = "Mohon izinkan akses lokasi untuk menghitung ongkir."; break;
        case error.POSITION_UNAVAILABLE: msg = "Informasi lokasi tidak tersedia."; break;
        case error.TIMEOUT: msg = "Waktu permintaan lokasi habis."; break;
    }
    status.innerHTML = '<span class="text-error">❌ ' + msg + '</span>';
}

function formatRupiahJS(angka) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(angka).replace('Rp', 'Rp ');
}

// Initialize on load
document.addEventListener('DOMContentLoaded', toggleAlamat);
</script>

<?php require_once 'includes/footer.php'; ?>
