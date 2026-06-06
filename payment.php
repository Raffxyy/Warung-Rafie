<?php
// payment.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/middleware.php';

requireUser();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = getCurrentUserId();

if ($orderId <= 0) {
    header("Location: /orders.php");
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: /orders.php");
    exit;
}

// Load payment settings dari database
$qrisImage     = getSetting($pdo, 'qris_image', '');
$rekBcaNo      = getSetting($pdo, 'rek_bca_no', '-');
$rekBcaNama    = getSetting($pdo, 'rek_bca_nama', 'Warung Rafie');
$rekMandiriNo  = getSetting($pdo, 'rek_mandiri_no', '-');
$rekMandiriNama= getSetting($pdo, 'rek_mandiri_nama', 'Warung Rafie');
$rekBniNo      = getSetting($pdo, 'rek_bni_no', '-');
$rekBniNama    = getSetting($pdo, 'rek_bni_nama', 'Warung Rafie');

// Check Expired
if ($order['status_order'] == 'pending' && strtotime($order['expired_at']) < time() && $order['status_pembayaran'] == 'pending') {
    $pdo->beginTransaction();
    try {
        $stmtExp = $pdo->prepare("UPDATE orders SET status_pembayaran = 'expired', status_order = 'selesai' WHERE id = ?");
        $stmtExp->execute([$orderId]);
        
        // Return stock
        $stmtDetails = $pdo->prepare("SELECT product_id, jumlah FROM order_details WHERE order_id = ?");
        $stmtDetails->execute([$orderId]);
        $details = $stmtDetails->fetchAll();
        
        foreach ($details as $detail) {
            $stmtStock = $pdo->prepare("UPDATE products SET stok = stok + ? WHERE id = ?");
            $stmtStock->execute([$detail['jumlah'], $detail['product_id']]);
        }
        
        $pdo->commit();
        $order['status_pembayaran'] = 'expired';
    } catch(Exception $e) {
        $pdo->rollBack();
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['bukti'])) {
    if ($order['status_pembayaran'] != 'pending') {
        $error = "Pesanan ini tidak dapat menerima bukti pembayaran lagi.";
    } else {
        $uploadDir = __DIR__ . '/uploads/bukti';
        $filename = uploadImage($_FILES['bukti'], $uploadDir);
        
        if ($filename) {
            $stmtUpdate = $pdo->prepare("UPDATE orders SET bukti_pembayaran = ?, status_pembayaran = 'menunggu_verifikasi' WHERE id = ?");
            if ($stmtUpdate->execute([$filename, $orderId])) {
                // ──── Notifikasi Telegram: Bukti Pembayaran ────
                try {
                    require_once __DIR__ . '/includes/telegram.php';

                    // Ambil data user
                    $notifUser  = $pdo->prepare("SELECT nama, phone FROM users WHERE id = ?");
                    $notifUser->execute([$order['user_id']]);
                    $userData   = $notifUser->fetch(PDO::FETCH_ASSOC) ?: ['nama' => 'Tamu', 'phone' => '-'];

                    // Ambil data items
                    $notifItems = $pdo->prepare("
                        SELECT p.nama, od.jumlah
                        FROM order_details od
                        JOIN products p ON od.product_id = p.id
                        WHERE od.order_id = ?
                    ");
                    $notifItems->execute([$orderId]);
                    $itemData = $notifItems->fetchAll(PDO::FETCH_ASSOC);

                    // Re-construct orderData
                    $orderData = [
                        'id'                => $orderId,
                        'total_bayar'       => $order['total_bayar'],
                        'metode_pengiriman' => $order['metode_pengiriman'],
                        'metode_pembayaran' => $order['metode_pembayaran'],
                        'ongkir'            => $order['ongkir'],
                        'jarak'             => $order['jarak_km'] ?? null,
                        'alamat_user'       => $order['alamat_pengiriman'] ?? '',
                        'patokan'           => $order['patokan'] ?? '',
                        'created_at'        => $order['created_at'],
                    ];

                    $message = buildOrderNotifMessage($orderData, $userData, $itemData);
                    
                    // Tambahkan baris baru untuk info bukti
                    $message = str_replace("📦 PESANAN BARU", "💳 BUKTI PEMBAYARAN BARU", $message);

                    // Buat URL absolute untuk foto
                    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                    $imageUrl = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/uploads/bukti/" . $filename;

                    sendTelegramNotification($message, $pdo, $imageUrl);
                } catch (Exception $tgEx) {
                    error_log('[Telegram Payment] ' . $tgEx->getMessage());
                }
                // ────────────────────────────────────────────────

                setFlashMessage('payment_success', 'Bukti pembayaran berhasil diunggah. Kami akan segera memverifikasinya.');
                header("Location: /order-detail.php?id=" . $orderId);
                exit;
            } else {
                $error = "Gagal menyimpan ke database.";
            }
        } else {
            $error = "Gagal mengunggah file. Pastikan format gambar valid (JPG, PNG, WebP) dan ukuran maksimal 2MB.";
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-3xl mx-auto px-4 py-12">
    <?= getFlashMessage('order_success') ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error shadow-lg mb-6">
            <div>
                <span><?= $error ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
        <!-- Header -->
        <div class="bg-primary p-6 text-white text-center">
            <h1 class="text-2xl font-bold mb-2">Pembayaran Pesanan</h1>
            <p class="opacity-90">Order ID: #ORD-<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></p>
        </div>

        <div class="p-6 md:p-10">
            <?php if ($order['status_pembayaran'] === 'expired'): ?>
                <div class="text-center py-8">
                    <div class="text-error mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Waktu Pembayaran Habis</h2>
                    <p class="text-gray-500 mb-6">Mohon maaf, batas waktu pembayaran untuk pesanan ini telah berakhir.</p>
                    <a href="/products.php" class="btn btn-primary">Belanja Kembali</a>
                </div>
            <?php elseif ($order['status_pembayaran'] === 'menunggu_verifikasi'): ?>
                <div class="text-center py-8">
                    <div class="text-warning mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Menunggu Verifikasi</h2>
                    <p class="text-gray-500 mb-6">Bukti pembayaran Anda sedang kami verifikasi. Harap tunggu sebentar.</p>
                    <a href="/order-detail.php?id=<?= $orderId ?>" class="btn btn-outline btn-primary">Lihat Detail Pesanan</a>
                </div>
            <?php elseif ($order['status_pembayaran'] === 'lunas'): ?>
                <div class="text-center py-8">
                    <div class="text-success mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">Pembayaran Berhasil</h2>
                    <p class="text-gray-500 mb-6">Terima kasih, pembayaran Anda telah kami terima. Pesanan sedang diproses.</p>
                    <a href="/order-detail.php?id=<?= $orderId ?>" class="btn btn-outline btn-primary">Lihat Detail Pesanan</a>
                </div>
            <?php else: ?>
                <!-- Pending Payment Form -->
                <div class="text-center mb-8">
                    <h3 class="text-lg text-gray-600 mb-2">Total Pembayaran</h3>
                    <div class="text-4xl font-extrabold text-primary mb-2 flex items-center justify-center gap-2">
                        <?= formatRupiah($order['total_bayar']) ?>
                    </div>
                    <p class="text-sm text-warning font-medium bg-warning/10 py-2 px-4 rounded-lg inline-block">
                        Mohon transfer tepat sampai 3 digit terakhir agar sistem dapat mendeteksi otomatis!
                    </p>
                </div>

                <div class="bg-gray-50 rounded-xl p-6 mb-8 border border-gray-200 text-center">
                    <h4 class="font-bold text-gray-900 mb-4">Batas Waktu Pembayaran</h4>
                    <div class="text-2xl font-mono font-bold text-error flex justify-center gap-4" id="countdown">
                        <div><span id="hours">00</span><span class="text-xs text-gray-500 block">Jam</span></div>
                        <div>:</div>
                        <div><span id="minutes">00</span><span class="text-xs text-gray-500 block">Menit</span></div>
                        <div>:</div>
                        <div><span id="seconds">00</span><span class="text-xs text-gray-500 block">Detik</span></div>
                    </div>
                </div>

                <div class="mb-8">
                    <h4 class="font-bold text-gray-900 mb-4 border-b pb-2">Informasi Pembayaran (<?= ucwords(str_replace('_', ' ', $order['metode_pembayaran'])) ?>)</h4>
                    
                    <?php if ($order['metode_pembayaran'] === 'transfer_bank'): ?>
                        <div class="space-y-4">
                            <!-- BCA -->
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg bg-white">
                                <div>
                                    <div class="font-bold text-gray-900">BCA</div>
                                    <div class="text-xl font-mono tracking-widest text-primary mt-1"><?= htmlspecialchars($rekBcaNo) ?></div>
                                    <div class="text-sm text-gray-500 mt-1">a.n <?= htmlspecialchars($rekBcaNama) ?></div>
                                </div>
                                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg" alt="BCA" class="h-8 object-contain">
                            </div>
                            <!-- Mandiri -->
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg bg-white">
                                <div>
                                    <div class="font-bold text-gray-900">Mandiri</div>
                                    <div class="text-xl font-mono tracking-widest text-primary mt-1"><?= htmlspecialchars($rekMandiriNo) ?></div>
                                    <div class="text-sm text-gray-500 mt-1">a.n <?= htmlspecialchars($rekMandiriNama) ?></div>
                                </div>
                                <img src="https://upload.wikimedia.org/wikipedia/en/thumb/f/fa/Bank_Mandiri_logo.svg/1280px-Bank_Mandiri_logo.svg.png" alt="Mandiri" class="h-8 object-contain">
                            </div>
                            <!-- BNI -->
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg bg-white">
                                <div>
                                    <div class="font-bold text-gray-900">BNI</div>
                                    <div class="text-xl font-mono tracking-widest text-primary mt-1"><?= htmlspecialchars($rekBniNo) ?></div>
                                    <div class="text-sm text-gray-500 mt-1">a.n <?= htmlspecialchars($rekBniNama) ?></div>
                                </div>
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/f/f0/Bank_Negara_Indonesia_logo_%282004%29.svg/1280px-Bank_Negara_Indonesia_logo_%282004%29.svg.png" alt="BNI" class="h-8 object-contain">
                            </div>
                        </div>

                    <?php elseif ($order['metode_pembayaran'] === 'qris'): ?>
                        <div class="text-center p-6 border border-gray-200 rounded-lg">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/a/a2/Logo_QRIS.svg" alt="QRIS" class="h-10 mx-auto mb-5">

                            <?php if ($qrisImage): ?>
                                <!-- Gambar QRIS dari Admin -->
                                <div class="flex justify-center mb-4">
                                    <img src="/uploads/contents/<?= htmlspecialchars($qrisImage) ?>"
                                         alt="QRIS Warung Rafie"
                                         class="w-64 h-64 object-contain rounded-xl border border-gray-200 shadow-sm">
                                </div>
                                <p class="text-sm text-gray-500">Scan QR Code di atas menggunakan aplikasi <strong>e-wallet</strong> atau <strong>m-banking</strong> Anda.</p>
                                <p class="text-xs text-gray-400 mt-1">GoPay · OVO · Dana · Shopee Pay · M-Banking · dll</p>
                            <?php else: ?>
                                <!-- QRIS belum diupload admin -->
                                <div class="bg-amber-50 border border-amber-200 rounded-xl p-5 text-center">
                                    <div class="text-3xl mb-2">⚠️</div>
                                    <p class="font-semibold text-amber-800">Gambar QRIS belum tersedia</p>
                                    <p class="text-sm text-amber-600 mt-1">Silakan hubungi admin untuk informasi pembayaran QRIS.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- ====== UPLOAD BUKTI PEMBAYARAN MODERN ====== -->
                <div class="mt-2">
                    <h4 class="font-bold text-gray-900 mb-4 border-b pb-2">📤 Konfirmasi Pembayaran</h4>

                    <form id="uploadForm" action="" method="POST" enctype="multipart/form-data">
                        <!-- Hidden file input -->
                        <input type="file" id="inputBukti" name="bukti"
                               accept="image/jpeg,image/jpg,image/png"
                               class="hidden" onchange="handleBuktiSelect(this)">

                        <!-- Upload Zone -->
                        <div id="buktiUploadZone">
                            <!-- Drag & Drop -->
                            <div id="buktiDropZone"
                                 ondragover="event.preventDefault(); this.classList.add('border-primary','bg-blue-50')"
                                 ondragleave="this.classList.remove('border-primary','bg-blue-50')"
                                 ondrop="handleBuktiDrop(event)"
                                 class="border-2 border-dashed border-gray-300 rounded-2xl p-6 text-center hover:border-primary hover:bg-blue-50 transition-all mb-4">
                                <div class="text-3xl mb-2">🧾</div>
                                <p class="font-semibold text-gray-700 text-sm">Drag & drop bukti transfer di sini</p>
                                <p class="text-xs text-gray-400 mt-1">JPG, JPEG, PNG · Maks 2MB</p>
                            </div>

                            <!-- Tombol Kamera & Galeri -->
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <button type="button" onclick="openBuktiCamera()"
                                        class="flex items-center justify-center gap-2 p-4 rounded-xl bg-blue-50 border-2 border-blue-200 hover:bg-blue-100 hover:border-primary transition text-sm font-bold text-primary">
                                    📷 Foto dari Kamera
                                </button>
                                <button type="button" onclick="openBuktiGallery()"
                                        class="flex items-center justify-center gap-2 p-4 rounded-xl bg-gray-50 border-2 border-gray-200 hover:bg-blue-50 hover:border-primary transition text-sm font-bold text-gray-700">
                                    🖼️ Pilih dari Galeri
                                </button>
                            </div>
                        </div>

                        <!-- Preview Bukti -->
                        <div id="buktiPreview" class="hidden mb-4">
                            <p class="text-xs text-gray-500 mb-2 font-semibold">Preview Bukti Pembayaran:</p>
                            <div class="relative inline-block">
                                <img id="buktiPreviewImg" src="" alt="Preview Bukti"
                                     class="w-full max-w-xs rounded-xl border-2 border-primary shadow-md object-contain max-h-64">
                                <button type="button" onclick="clearBuktiPreview()"
                                        class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-7 h-7 flex items-center justify-center text-sm shadow-md hover:bg-red-600 transition">✕</button>
                            </div>
                            <p id="buktiFileInfo" class="text-xs text-gray-400 mt-1"></p>
                        </div>

                        <!-- Error -->
                        <div id="buktiError" class="hidden mb-3 text-sm text-red-600 font-medium bg-red-50 border border-red-200 rounded-xl p-3"></div>

                        <!-- Submit Button -->
                        <button type="submit" id="submitBukti" disabled
                                class="btn btn-primary text-white w-full btn-lg shadow-lg shadow-primary/30 disabled:opacity-50 disabled:cursor-not-allowed">
                            ✅ Kirim Bukti Pembayaran
                        </button>
                        <p class="text-xs text-gray-400 text-center mt-2">Bukti akan diverifikasi oleh admin dalam 1×24 jam</p>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($order['status_pembayaran'] === 'pending'): ?>
<script>
    // Countdown Timer (Menggunakan timestamp server untuk menghindari bug zona waktu browser)
    const expiredAt = <?= strtotime($order['expired_at']) * 1000 ?>;
    
    // Sinkronisasi waktu server dan waktu lokal browser
    const serverTimeOnLoad = <?= time() * 1000 ?>;
    const clientTimeOnLoad = new Date().getTime();
    const timeDiff = serverTimeOnLoad - clientTimeOnLoad;
    
    const x = setInterval(function() {
        // Hitung waktu "sekarang" berdasarkan waktu server yang disinkronkan
        const now = new Date().getTime() + timeDiff;
        const distance = expiredAt - now;
        
        if (distance < 0) {
            clearInterval(x);
            document.getElementById("countdown").innerHTML = "EXPIRED";
            // Beri jeda sedikit sebelum reload agar PHP sinkron
            setTimeout(() => window.location.reload(), 1000);
            return;
        }
        
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        document.getElementById("hours").innerText = hours.toString().padStart(2, '0');
        document.getElementById("minutes").innerText = minutes.toString().padStart(2, '0');
        document.getElementById("seconds").innerText = seconds.toString().padStart(2, '0');
    }, 1000);
</script>
<?php endif; ?>

<script>
// ====== Upload Bukti Pembayaran ======
const BUKTI_MAX      = 2 * 1024 * 1024;   // 2 MB
const BUKTI_COMPRESS = 500 * 1024;         // 500 KB
const BUKTI_TYPES    = ['image/jpeg','image/jpg','image/png','image/webp'];

function openBuktiCamera() {
    const inp = document.getElementById('inputBukti');
    inp.setAttribute('capture', 'environment');
    inp.click();
}
function openBuktiGallery() {
    const inp = document.getElementById('inputBukti');
    inp.removeAttribute('capture');
    inp.click();
}
function handleBuktiSelect(input) {
    if (!input.files || !input.files[0]) return;
    processBuktiFile(input.files[0]);
}
function handleBuktiDrop(e) {
    e.preventDefault();
    document.getElementById('buktiDropZone').classList.remove('border-primary','bg-blue-50');
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
        const file = e.dataTransfer.files[0];
        const dt = new DataTransfer();
        dt.items.add(file);
        document.getElementById('inputBukti').files = dt.files;
        processBuktiFile(file);
    }
}
function processBuktiFile(file) {
    const errEl = document.getElementById('buktiError');
    errEl.classList.add('hidden');
    errEl.textContent = '';

    if (!BUKTI_TYPES.includes(file.type.toLowerCase())) {
        errEl.textContent = '❌ Format tidak didukung. Gunakan JPG, PNG, atau WEBP.';
        errEl.classList.remove('hidden');
        document.getElementById('inputBukti').value = '';
        return;
    }
    if (file.size > BUKTI_MAX) {
        errEl.textContent = '❌ Ukuran gambar maksimal 2 MB.';
        errEl.classList.remove('hidden');
        document.getElementById('inputBukti').value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('buktiPreviewImg').src = e.target.result;
        document.getElementById('buktiPreview').classList.remove('hidden');
        const sizeKB      = (file.size / 1024).toFixed(0);
        const kompresInfo = file.size > BUKTI_COMPRESS ? ' · 🗜️ akan dikompres otomatis' : '';
        document.getElementById('buktiFileInfo').textContent = `${file.name} (${sizeKB} KB)${kompresInfo}`;
        document.getElementById('buktiUploadZone').classList.add('hidden');
        document.getElementById('submitBukti').disabled = false;
    };
    reader.readAsDataURL(file);
}

function clearBuktiPreview() {
    document.getElementById('inputBukti').value = '';
    document.getElementById('buktiPreview').classList.add('hidden');
    document.getElementById('buktiUploadZone').classList.remove('hidden');
    document.getElementById('buktiError').classList.add('hidden');
    document.getElementById('submitBukti').disabled = true;
}

// Loading state saat form submit
const uploadForm = document.getElementById('uploadForm');
if (uploadForm) {
    uploadForm.addEventListener('submit', function() {
        const btn = document.getElementById('submitBukti');
        btn.disabled = true;
        btn.innerHTML = '<span class="loading loading-spinner loading-sm"></span> Mengirim...';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
