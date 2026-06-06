<?php
// admin/settings.php — Pengaturan Toko Terpadu (menggantikan admin/contents.php)
require_once 'includes/admin-header.php';


$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kategori = $_POST['kategori'] ?? '';

    if ($kategori === 'toko') {
        setSetting($pdo, 'nama_toko',      sanitize($_POST['nama_toko'] ?? ''));
        setSetting($pdo, 'deskripsi_toko', sanitize($_POST['deskripsi_toko'] ?? ''));
        setSetting($pdo, 'alamat_toko',    sanitize($_POST['alamat_toko'] ?? ''));
        // Handle banner upload
        if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/contents';
            $uploaded  = uploadImage($_FILES['banner'], $uploadDir);
            if ($uploaded) {
                // Update contents table (banner)
                $stmt = $pdo->prepare("UPDATE contents SET gambar=? WHERE tipe='banner' LIMIT 1");
                $stmt->execute([$uploaded]);
                // Also store in settings for easy access
                setSetting($pdo, 'banner_gambar', $uploaded);
            }
        }
        $success = 'Informasi toko berhasil disimpan.';

    } elseif ($kategori === 'konten_banner') {
        $judul = sanitize($_POST['banner_judul'] ?? '');
        $isi   = sanitize($_POST['banner_isi'] ?? '');
        $stmt  = $pdo->prepare("UPDATE contents SET judul=?, isi=? WHERE tipe='banner' LIMIT 1");
        $stmt->execute([$judul, $isi]);
        $success = 'Konten banner berhasil disimpan.';

    } elseif ($kategori === 'kontak') {
        setSetting($pdo, 'whatsapp_toko',  sanitize($_POST['whatsapp_toko'] ?? ''));
        setSetting($pdo, 'instagram_toko', sanitize($_POST['instagram_toko'] ?? ''));
        setSetting($pdo, 'facebook_toko',  sanitize($_POST['facebook_toko'] ?? ''));
        $success = 'Informasi kontak berhasil disimpan.';

    } elseif ($kategori === 'jam') {
        setSetting($pdo, 'jam_buka',   sanitize($_POST['jam_buka'] ?? '05:30'));
        setSetting($pdo, 'jam_tutup',  sanitize($_POST['jam_tutup'] ?? '21:00'));
        $success = 'Jam operasional berhasil disimpan.';

    } elseif ($kategori === 'pengantaran') {
        setSetting($pdo, 'min_belanja_antar', (int)($_POST['min_belanja_antar'] ?? 20000));
        $success = 'Pengaturan pengantaran berhasil disimpan.';

    } elseif ($kategori === 'pembayaran') {
        setSetting($pdo, 'rek_bca_no',      sanitize($_POST['rek_bca_no'] ?? ''));
        setSetting($pdo, 'rek_bca_nama',    sanitize($_POST['rek_bca_nama'] ?? ''));
        setSetting($pdo, 'rek_mandiri_no',  sanitize($_POST['rek_mandiri_no'] ?? ''));
        setSetting($pdo, 'rek_mandiri_nama',sanitize($_POST['rek_mandiri_nama'] ?? ''));
        setSetting($pdo, 'rek_bni_no',      sanitize($_POST['rek_bni_no'] ?? ''));
        setSetting($pdo, 'rek_bni_nama',    sanitize($_POST['rek_bni_nama'] ?? ''));
        // QRIS Image Upload
        if (isset($_FILES['qris_image']) && $_FILES['qris_image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/contents';
            $uploaded  = uploadImage($_FILES['qris_image'], $uploadDir);
            if ($uploaded) setSetting($pdo, 'qris_image', $uploaded);
        }
        $success = 'Informasi pembayaran berhasil disimpan.';

    } elseif ($kategori === 'loyalitas') {
        setSetting($pdo, 'loyalty_per_rupiah',       (int)($_POST['loyalty_per_rupiah'] ?? 30000));
        setSetting($pdo, 'loyalty_potongan_per_10',  (int)($_POST['loyalty_potongan_per_10'] ?? 5000));
        $success = 'Pengaturan loyalitas berhasil disimpan.';

    } elseif ($kategori === 'lokasi') {
        setSetting($pdo, 'warung_lat', sanitize($_POST['warung_lat'] ?? ''));
        setSetting($pdo, 'warung_lon', sanitize($_POST['warung_lon'] ?? ''));
        setSetting($pdo, 'ors_api_key', sanitize($_POST['ors_api_key'] ?? ''));
        $success = 'Pengaturan lokasi & API berhasil disimpan.';

    } elseif ($kategori === 'telegram') {
        // PENTING: Jangan pakai sanitize() untuk token — htmlspecialchars bisa merusak karakter khusus
        $tgToken    = trim($_POST['telegram_bot_token'] ?? '');
        $tgChatId   = trim($_POST['telegram_chat_id'] ?? '');
        $tgProxyUrl = trim($_POST['telegram_proxy_url'] ?? '');

        setSetting($pdo, 'telegram_bot_token',  $tgToken);
        setSetting($pdo, 'telegram_chat_id',    $tgChatId);
        setSetting($pdo, 'telegram_proxy_url',  $tgProxyUrl);
        $success = 'Pengaturan Telegram berhasil disimpan.';

        // Test kirim notif jika diminta
        if (!empty($_POST['test_notif'])) {
            require_once __DIR__ . '/../includes/telegram.php';
            // Gunakan token yang baru diinput langsung (bukan re-read dari DB)
            // untuk menghindari masalah cache / encoding
            $ok = sendTelegramNotificationDirect(
                $tgToken,
                $tgChatId,
                "✅ <b>Tes Notifikasi Berhasil!</b>\n\nBot Telegram untuk <b>Warung Rafie</b> berhasil terhubung.\n⏰ " . date('d/m/Y H:i:s')
            );
            $success = $ok
                ? '✅ Pengaturan disimpan & notif tes berhasil terkirim ke Telegram!'
                : '⚠️ Pengaturan disimpan, tapi notif tes gagal. Buka <a href="/telegram-debug.php" class="underline font-bold">halaman debug</a> untuk cek error.';
        }
    }

    // Clear session migration cache so settings re-load fresh
    unset($_SESSION['_migrations_done']);
}

// Load semua settings
$s = [];
$allSettings = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach ($allSettings as $row) {
    $s[$row['setting_key']] = $row['setting_value'];
}

// Load banner content
$banner = $pdo->query("SELECT * FROM contents WHERE tipe='banner' LIMIT 1")->fetch();

// Helper
function sv($s, $key, $default = '') {
    return htmlspecialchars($s[$key] ?? $default);
}
?>

<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Pengaturan Toko</h1>
        <p class="text-gray-400 text-sm mt-0.5">Kelola semua konfigurasi toko dalam satu halaman</p>
    </div>
    <a href="/toko.php" target="_blank" class="btn btn-sm btn-outline btn-primary gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
        </svg>
        Preview Halaman Toko
    </a>
</div>

<?php if ($success): ?>
    <div class="alert alert-success text-white shadow mb-6"><span>✅ <?= $success ?></span></div>
<?php endif; ?>

<div class="space-y-6">

<!-- ====== 1. INFORMASI TOKO ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">🏪</span>
        <h3 class="font-bold text-gray-800">Informasi Toko</h3>
    </div>
    <form action="" method="POST" enctype="multipart/form-data" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <input type="hidden" name="kategori" value="toko">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Nama Toko</span></label>
            <input type="text" name="nama_toko" value="<?= sv($s, 'nama_toko', 'Warung Rafie') ?>" class="input input-bordered focus:input-primary" required>
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Alamat Toko</span></label>
            <input type="text" name="alamat_toko" value="<?= sv($s, 'alamat_toko') ?>" class="input input-bordered focus:input-primary" placeholder="Jl. Contoh No. 1...">
        </div>
        <div class="form-control md:col-span-2">
            <label class="label pb-1"><span class="label-text font-semibold">Deskripsi Singkat Toko</span></label>
            <textarea name="deskripsi_toko" rows="2" class="textarea textarea-bordered focus:textarea-primary"><?= sv($s, 'deskripsi_toko') ?></textarea>
        </div>
        <div class="form-control md:col-span-2">
            <label class="label pb-1">
                <span class="label-text font-semibold">Foto Banner Toko</span>
                <span class="label-text-alt text-gray-400">Maks. 2MB (JPG/PNG/WebP)</span>
            </label>
            <input type="file" name="banner" accept="image/*" class="file-input file-input-bordered file-input-primary w-full" onchange="previewImg(this,'prevBanner')">
            <?php $bannerImg = $s['banner_gambar'] ?? ($banner['gambar'] ?? ''); ?>
            <?php if ($bannerImg): ?>
                <img id="prevBanner" src="/uploads/contents/<?= htmlspecialchars($bannerImg) ?>" class="mt-3 h-32 rounded-xl object-cover border">
            <?php else: ?>
                <img id="prevBanner" src="" class="mt-3 h-32 rounded-xl object-cover border hidden">
            <?php endif; ?>
        </div>
        <div class="md:col-span-2">
            <button type="submit" class="btn btn-primary text-white px-8">Simpan Informasi Toko</button>
        </div>
    </form>
</div>

<!-- ====== 2. TEKS BANNER / HERO ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">🎨</span>
        <h3 class="font-bold text-gray-800">Teks Banner Beranda</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 gap-5">
        <input type="hidden" name="kategori" value="konten_banner">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Judul Banner</span></label>
            <input type="text" name="banner_judul" value="<?= htmlspecialchars($banner['judul'] ?? '') ?>" class="input input-bordered focus:input-primary" placeholder="Belanja Kebutuhan Harian...">
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Teks Deskripsi Banner</span></label>
            <textarea name="banner_isi" rows="2" class="textarea textarea-bordered focus:textarea-primary"><?= htmlspecialchars($banner['isi'] ?? '') ?></textarea>
        </div>
        <div><button type="submit" class="btn btn-primary text-white px-8">Simpan Teks Banner</button></div>
    </form>
</div>

<!-- ====== 3. KONTAK ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">📞</span>
        <h3 class="font-bold text-gray-800">Kontak & Media Sosial</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 md:grid-cols-3 gap-5">
        <input type="hidden" name="kategori" value="kontak">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Nomor WhatsApp</span></label>
            <input type="text" name="whatsapp_toko" value="<?= sv($s, 'whatsapp_toko') ?>" class="input input-bordered focus:input-primary" placeholder="628123456789">
            <label class="label"><span class="label-text-alt text-gray-400">Gunakan format internasional (62...)</span></label>
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Instagram (username)</span></label>
            <input type="text" name="instagram_toko" value="<?= sv($s, 'instagram_toko') ?>" class="input input-bordered focus:input-primary" placeholder="warungrafie">
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Facebook (username/page)</span></label>
            <input type="text" name="facebook_toko" value="<?= sv($s, 'facebook_toko') ?>" class="input input-bordered focus:input-primary" placeholder="warungrafie">
        </div>
        <div class="md:col-span-3"><button type="submit" class="btn btn-primary text-white px-8">Simpan Kontak</button></div>
    </form>
</div>

<!-- ====== 4. JAM OPERASIONAL ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">🕐</span>
        <h3 class="font-bold text-gray-800">Jam Operasional</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-5 items-start">
        <input type="hidden" name="kategori" value="jam">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Jam Buka</span></label>
            <input type="time" name="jam_buka" value="<?= sv($s, 'jam_buka', '05:30') ?>" class="input input-bordered focus:input-primary w-full">
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Jam Tutup</span></label>
            <input type="time" name="jam_tutup" value="<?= sv($s, 'jam_tutup', '21:00') ?>" class="input input-bordered focus:input-primary w-full">
        </div>
        <div class="form-control">
            <label class="label pb-1 invisible"><span class="label-text">‎</span></label>
            <button type="submit" class="btn btn-primary text-white w-full">Simpan Jam</button>
        </div>
    </form>
</div>

<!-- ====== 5. PENGANTARAN ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">🚚</span>
        <h3 class="font-bold text-gray-800">Pengaturan Pengantaran</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5 items-start">
        <input type="hidden" name="kategori" value="pengantaran">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Minimal Belanja Antar (Rp)</span></label>
            <input type="number" name="min_belanja_antar" value="<?= sv($s, 'min_belanja_antar', '20000') ?>" class="input input-bordered focus:input-primary w-full" min="0">
            <label class="label"><span class="label-text-alt text-gray-400">Pesanan di bawah nominal ini tidak bisa diantar</span></label>
        </div>
        <div class="form-control">
            <label class="label pb-1 invisible"><span class="label-text">‎</span></label>
            <button type="submit" class="btn btn-primary text-white w-full">Simpan Pengantaran</button>
        </div>
    </form>
    <div class="px-6 pb-5">
        <div class="bg-blue-50 text-blue-800 text-xs rounded-xl p-3">
            <p class="font-semibold">💡 Pengaturan jarak maksimal & tarif ongkir dikelola di menu <a href="/admin/shipping.php" class="underline font-bold">Ongkir</a>.</p>
        </div>
    </div>
</div>

<!-- ====== 6. PEMBAYARAN ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">💳</span>
        <h3 class="font-bold text-gray-800">Rekening & Pembayaran</h3>
    </div>
    <form action="" method="POST" enctype="multipart/form-data" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <input type="hidden" name="kategori" value="pembayaran">
        <!-- BCA -->
        <div class="bg-blue-50 p-4 rounded-xl space-y-3 md:col-span-1">
            <p class="font-bold text-blue-800 text-sm">🏦 Bank BCA</p>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nomor Rekening</span></label>
                <input type="text" name="rek_bca_no" value="<?= sv($s, 'rek_bca_no') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nama Rekening</span></label>
                <input type="text" name="rek_bca_nama" value="<?= sv($s, 'rek_bca_nama') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
        </div>
        <!-- Mandiri -->
        <div class="bg-yellow-50 p-4 rounded-xl space-y-3 md:col-span-1">
            <p class="font-bold text-yellow-800 text-sm">🏦 Bank Mandiri</p>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nomor Rekening</span></label>
                <input type="text" name="rek_mandiri_no" value="<?= sv($s, 'rek_mandiri_no') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nama Rekening</span></label>
                <input type="text" name="rek_mandiri_nama" value="<?= sv($s, 'rek_mandiri_nama') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
        </div>
        <!-- BNI -->
        <div class="bg-orange-50 p-4 rounded-xl space-y-3 md:col-span-1">
            <p class="font-bold text-orange-800 text-sm">🏦 Bank BNI</p>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nomor Rekening</span></label>
                <input type="text" name="rek_bni_no" value="<?= sv($s, 'rek_bni_no') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Nama Rekening</span></label>
                <input type="text" name="rek_bni_nama" value="<?= sv($s, 'rek_bni_nama') ?>" class="input input-bordered input-sm focus:input-primary">
            </div>
        </div>
        <!-- QRIS -->
        <div class="bg-purple-50 p-4 rounded-xl space-y-3 md:col-span-1">
            <p class="font-bold text-purple-800 text-sm">📱 QRIS</p>
            <div class="form-control">
                <label class="label py-0.5"><span class="label-text text-xs">Upload Gambar QRIS</span></label>
                <input type="file" name="qris_image" accept="image/*" class="file-input file-input-bordered file-input-sm file-input-primary w-full" onchange="previewImg(this,'prevQris')">
                <?php $qrisImg = $s['qris_image'] ?? ''; ?>
                <?php if ($qrisImg): ?>
                    <img id="prevQris" src="/uploads/contents/<?= htmlspecialchars($qrisImg) ?>" class="mt-2 h-28 rounded-xl object-contain border">
                <?php else: ?>
                    <img id="prevQris" src="" class="mt-2 h-28 rounded-xl object-contain border hidden">
                <?php endif; ?>
            </div>
        </div>
        <div class="md:col-span-2"><button type="submit" class="btn btn-primary text-white px-8">Simpan Pembayaran</button></div>
    </form>
</div>

<!-- ====== 7. LOYALITAS ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">⭐</span>
        <h3 class="font-bold text-gray-800">Program Loyalitas</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-5 items-start">
        <input type="hidden" name="kategori" value="loyalitas">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">1 Poin per Rp</span></label>
            <input type="number" name="loyalty_per_rupiah" value="<?= sv($s, 'loyalty_per_rupiah', '30000') ?>" class="input input-bordered focus:input-primary w-full" min="1000">
            <label class="label"><span class="label-text-alt text-gray-400">Setiap belanja Rp X = 1 poin</span></label>
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">10 Poin = Potongan Rp</span></label>
            <input type="number" name="loyalty_potongan_per_10" value="<?= sv($s, 'loyalty_potongan_per_10', '5000') ?>" class="input input-bordered focus:input-primary w-full" min="0">
            <label class="label"><span class="label-text-alt text-gray-400">Setiap 10 poin = diskon Rp Y</span></label>
        </div>
        <div class="form-control">
            <label class="label pb-1 invisible"><span class="label-text">‎</span></label>
            <button type="submit" class="btn btn-primary text-white w-full">Simpan Loyalitas</button>
        </div>
    </form>
</div>

<!-- ====== 8. LOKASI & API ====== -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">📡</span>
        <h3 class="font-bold text-gray-800">Lokasi Toko & API</h3>
    </div>
    <form action="" method="POST" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <input type="hidden" name="kategori" value="lokasi">
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Latitude Warung</span></label>
            <input type="text" name="warung_lat" value="<?= sv($s, 'warung_lat') ?>" class="input input-bordered input-sm focus:input-primary font-mono" placeholder="-6.2306...">
        </div>
        <div class="form-control">
            <label class="label pb-1"><span class="label-text font-semibold">Longitude Warung</span></label>
            <input type="text" name="warung_lon" value="<?= sv($s, 'warung_lon') ?>" class="input input-bordered input-sm focus:input-primary font-mono" placeholder="107.0691...">
        </div>
        <div class="form-control md:col-span-2">
            <label class="label pb-1">
                <span class="label-text font-semibold">OpenRouteService API Key</span>
                <a href="https://openrouteservice.org/" target="_blank" class="label-text-alt text-primary text-xs hover:underline">Daftar di openrouteservice.org →</a>
            </label>
            <input type="text" name="ors_api_key" value="<?= sv($s, 'ors_api_key') ?>" class="input input-bordered input-sm focus:input-primary font-mono text-xs">
        </div>
        <div class="md:col-span-2 flex gap-3 items-center">
            <button type="submit" class="btn btn-primary text-white px-8">Simpan Lokasi & API</button>
            <a href="https://www.google.com/maps" target="_blank" class="btn btn-ghost btn-sm text-gray-500">📍 Cari koordinat di Google Maps</a>
        </div>
    </form>
</div>

</div><!-- end space-y-6 -->

<!-- ====== TELEGRAM BOT ====== -->
<div class="space-y-6">
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mt-6">
    <div class="p-4 bg-gray-50 border-b border-gray-100 flex items-center gap-3">
        <span class="text-xl">✈️</span>
        <h3 class="font-bold text-gray-800">Notifikasi Telegram Bot</h3>
    </div>
    <form action="" method="POST" class="p-6 space-y-4">
        <input type="hidden" name="kategori" value="telegram">

        <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800 space-y-1">
            <p class="font-semibold">📋 Cara mendapatkan Token & Chat ID:</p>
            <ol class="list-decimal list-inside space-y-1 text-xs">
                <li>Buka <a href="https://t.me/BotFather" target="_blank" class="underline font-medium">@BotFather</a> di Telegram → <code>/newbot</code> → salin token</li>
                <li>Kirim pesan ke bot Anda, lalu buka: <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code></li>
                <li>Salin nilai <code>chat.id</code> dari respons JSON</li>
            </ol>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="form-control">
                <label class="label pb-1">
                    <span class="label-text font-semibold">Bot Token</span>
                    <span class="label-text-alt text-gray-400">Dari @BotFather</span>
                </label>
                <input type="password" name="telegram_bot_token"
                       value="<?= htmlspecialchars($s['telegram_bot_token'] ?? '') ?>"
                       class="input input-bordered input-sm focus:input-primary font-mono text-xs"
                       placeholder="123456:ABC-DEF..."
                       autocomplete="off">
                <label class="label"><span class="label-text-alt text-gray-400">Input bertipe password agar token tidak terlihat</span></label>
            </div>
            <div class="form-control">
                <label class="label pb-1">
                    <span class="label-text font-semibold">Chat ID</span>
                    <span class="label-text-alt text-gray-400">ID grup atau personal</span>
                </label>
                <input type="text" name="telegram_chat_id"
                       value="<?= htmlspecialchars($s['telegram_chat_id'] ?? '') ?>"
                       class="input input-bordered input-sm focus:input-primary font-mono"
                       placeholder="-100xxxxxxxxxx atau 123456789">
                <label class="label"><span class="label-text-alt text-gray-400">Untuk grup/channel gunakan ID negatif</span></label>
            </div>
        </div>

        <!-- Status aktif / tidak -->
        <!-- Proxy URL (untuk hosting yang blokir api.telegram.org) -->
        <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 space-y-3">
            <div class="flex items-start gap-2">
                <span class="text-lg">🔀</span>
                <div>
                    <p class="font-semibold text-orange-800 text-sm">Proxy URL (Opsional — untuk InfinityFree / hosting yang blokir Telegram)</p>
                    <p class="text-xs text-orange-600 mt-0.5">
                        Jika hosting memblokir koneksi ke <code>api.telegram.org</code>, isi URL Pipedream/Make.com di sini.
                        <a href="https://pipedream.com" target="_blank" class="underline font-bold">Daftar Pipedream gratis →</a>
                    </p>
                </div>
            </div>
            <div class="form-control">
                <input type="text" name="telegram_proxy_url"
                       value="<?= htmlspecialchars($s['telegram_proxy_url'] ?? '') ?>"
                       class="input input-bordered input-sm focus:input-warning font-mono text-xs w-full"
                       placeholder="https://eox1abc.m.pipedream.net (kosongkan jika tidak pakai proxy)">
            </div>
        </div>

        <div class="flex items-center gap-3 text-sm">
            <?php
                $tgActive = !empty($s['telegram_bot_token']) && !empty($s['telegram_chat_id']);
                $tgProxy  = !empty($s['telegram_proxy_url']);
            ?>
            <div class="w-3 h-3 rounded-full <?= $tgActive ? 'bg-green-500' : 'bg-gray-300' ?>"></div>
            <span class="<?= $tgActive ? 'text-green-700 font-medium' : 'text-gray-500' ?>">
                <?= $tgActive ? '✅ Telegram Bot sudah dikonfigurasi' : 'Belum dikonfigurasi' ?>
                <?= ($tgActive && $tgProxy) ? ' · 🔀 via Proxy' : '' ?>
            </span>
        </div>


        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn-primary text-white px-8">Simpan Pengaturan</button>
            <button type="submit" name="test_notif" value="1"
                    class="btn btn-outline btn-success gap-2">
                📨 Simpan & Tes Kirim Notif
            </button>
        </div>
    </form>
</div>
</div>


<script>
function previewImg(input, previewId) {
    const file   = input.files[0];
    const prev   = document.getElementById(previewId);
    if (file && prev) {
        const reader = new FileReader();
        reader.onload = e => {
            prev.src = e.target.result;
            prev.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
}
</script>

    </main>
</div>
</body>
</html>
