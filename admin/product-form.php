<?php
// admin/product-form.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();


$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $id > 0;

$product = [
    'nama' => '',
    'harga' => '',
    'stok' => '0',
    'deskripsi' => '',
    'kategori_id' => '',
    'diskon_id' => '',
    'is_active' => '1',
    'gambar' => '',
    'satuan' => 'pcs'
];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        header("Location: /admin/products.php");
        exit;
    }
}

// Fetch Categories & Discounts
$categories = $pdo->query("SELECT id, nama FROM categories ORDER BY nama ASC")->fetchAll();
$discounts = $pdo->query("SELECT id, nama FROM discounts WHERE is_active = 1 ORDER BY nama ASC")->fetchAll();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama']);
    $harga = sanitize($_POST['harga']);
    $stok = sanitize($_POST['stok']);
    $deskripsi = sanitize($_POST['deskripsi']);
    $kategori_id = !empty($_POST['kategori_id']) ? sanitize($_POST['kategori_id']) : null;
    $diskon_id = !empty($_POST['diskon_id']) ? sanitize($_POST['diskon_id']) : null;
    $satuan = isset($_POST['satuan']) && in_array($_POST['satuan'], ['pcs', 'kg']) ? sanitize($_POST['satuan']) : 'pcs';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $slug = generateSlug($nama);
    if ($isEdit) {
        $slug = $slug . '-' . $id; // simple strategy to avoid collision on edit
    } else {
        $slug = $slug . '-' . time();
    }

    if (empty($nama) || empty($harga)) {
        $error = "Nama dan Harga wajib diisi.";
    } else {
        $gambar = $product['gambar']; // default old image
        
        // Handle image upload
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/products';
            $uploadedImage = uploadImage($_FILES['gambar'], $uploadDir);
            if ($uploadedImage) {
                // Delete old image if exists
                if ($isEdit && $product['gambar'] && file_exists($uploadDir . '/' . $product['gambar'])) {
                    unlink($uploadDir . '/' . $product['gambar']);
                }
                $gambar = $uploadedImage;
            } else {
                $error = "Gagal mengunggah gambar. Pastikan format gambar valid dan ukuran maksimal 2MB.";
            }
        }

        if (!$error) {
            try {
                if ($isEdit) {
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET nama=?, slug=?, harga=?, stok=?, satuan=?, gambar=?, deskripsi=?, kategori_id=?, diskon_id=?, is_active=? 
                        WHERE id=?
                    ");
                    $stmt->execute([$nama, $slug, $harga, $stok, $satuan, $gambar, $deskripsi, $kategori_id, $diskon_id, $is_active, $id]);
                    setFlashMessage('product_success', 'Produk berhasil diperbarui.');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO products (nama, slug, harga, stok, satuan, gambar, deskripsi, kategori_id, diskon_id, is_active) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$nama, $slug, $harga, $stok, $satuan, $gambar, $deskripsi, $kategori_id, $diskon_id, $is_active]);
                    setFlashMessage('product_success', 'Produk berhasil ditambahkan.');
                }
                header("Location: /admin/products.php");
                exit;
            } catch (PDOException $e) {
                $error = "Gagal menyimpan data: " . $e->getMessage();
            }
        }
    }
}

require_once 'includes/admin-header.php';
?>

<div class="mb-6 flex items-center gap-4">
    <a href="/admin/products.php" class="btn btn-sm btn-ghost btn-circle">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
    </a>
    <h1 class="text-2xl font-bold text-gray-900"><?= $isEdit ? 'Edit Produk' : 'Tambah Produk' ?></h1>
</div>

<?php if ($error): ?>
    <div class="alert alert-error shadow-lg mb-6">
        <div><span><?= $error ?></span></div>
    </div>
<?php endif; ?>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden max-w-4xl">
    <form action="" method="POST" enctype="multipart/form-data" class="p-6 md:p-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <div class="form-control w-full md:col-span-2">
                <label class="label"><span class="label-text font-semibold">Nama Produk *</span></label>
                <input type="text" name="nama" value="<?= htmlspecialchars($product['nama']) ?>" class="input input-bordered focus:input-primary w-full" required />
            </div>

            <div class="form-control w-full">
                <label class="label"><span class="label-text font-semibold">Harga (Rp) *</span></label>
                <input type="number" name="harga" value="<?= htmlspecialchars($product['harga']) ?>" min="0" class="input input-bordered focus:input-primary w-full" required />
            </div>

            <div class="form-control w-full">
                <label class="label"><span class="label-text font-semibold">Stok *</span></label>
                <div class="join w-full">
                    <input type="number" name="stok" value="<?= htmlspecialchars((float)$product['stok']) ?>" min="0" step="0.01" class="input input-bordered focus:input-primary w-full join-item" required />
                    <select name="satuan" class="select select-bordered join-item">
                        <option value="pcs" <?= $product['satuan'] == 'pcs' ? 'selected' : '' ?>>Pcs</option>
                        <option value="kg" <?= $product['satuan'] == 'kg' ? 'selected' : '' ?>>Kg</option>
                    </select>
                </div>
            </div>

            <div class="form-control w-full">
                <label class="label"><span class="label-text font-semibold">Kategori</span></label>
                <select name="kategori_id" class="select select-bordered focus:select-primary w-full">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $product['kategori_id'] == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-control w-full">
                <label class="label"><span class="label-text font-semibold">Diskon Aktif</span></label>
                <select name="diskon_id" class="select select-bordered focus:select-primary w-full">
                    <option value="">-- Tidak Ada Diskon --</option>
                    <?php foreach($discounts as $disc): ?>
                        <option value="<?= $disc['id'] ?>" <?= $product['diskon_id'] == $disc['id'] ? 'selected' : '' ?>><?= htmlspecialchars($disc['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-control w-full md:col-span-2">
                <label class="label"><span class="label-text font-semibold">Deskripsi</span></label>
                <textarea name="deskripsi" class="textarea textarea-bordered focus:textarea-primary w-full h-32"><?= htmlspecialchars($product['deskripsi']) ?></textarea>
            </div>

            <!-- ====== UPLOAD FOTO PRODUK MODERN ====== -->
            <div class="form-control w-full md:col-span-2">
                <label class="label"><span class="label-text font-semibold">📸 Foto Produk</span></label>

                <!-- Hidden file input -->
                <input type="file" id="inputGambar" name="gambar" accept="image/jpeg,image/png,image/jpg"
                       capture="environment" class="hidden" onchange="handleFileSelect(this)">

                <?php if ($product['gambar']): ?>
                <!-- Preview Foto Saat Ini -->
                <div id="existingPreview" class="mb-3">
                    <p class="text-xs text-gray-500 mb-2 font-medium">Foto Saat Ini:</p>
                    <div class="relative inline-block">
                        <img id="existingImg" src="/uploads/products/<?= htmlspecialchars($product['gambar']) ?>"
                             alt="Foto Produk" class="h-32 w-32 object-cover rounded-xl border-2 border-gray-200 shadow-sm">
                        <button type="button" onclick="clearExisting()"
                                class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-md hover:bg-red-600 transition">✕</button>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">Klik ✕ untuk ganti foto</p>
                </div>
                <?php endif; ?>

                <!-- Upload Zone (muncul jika tidak ada foto / foto dihapus) -->
                <div id="uploadZone" class="<?= $product['gambar'] ? 'hidden' : '' ?>">
                    <!-- Drag & Drop Area -->
                    <div id="dropZone"
                         onclick="document.getElementById('inputGambar').removeAttribute('capture'); document.getElementById('inputGambar').click()"
                         ondragover="event.preventDefault(); this.classList.add('border-primary','bg-blue-50')"
                         ondragleave="this.classList.remove('border-primary','bg-blue-50')"
                         ondrop="handleDrop(event)"
                         class="border-2 border-dashed border-gray-300 rounded-2xl p-8 text-center cursor-pointer hover:border-primary hover:bg-blue-50 transition-all duration-200 mb-3">
                        <div class="text-4xl mb-2">🖼️</div>
                        <p class="font-semibold text-gray-700">Drag & drop foto ke sini</p>
                        <p class="text-sm text-gray-400 mt-1">atau pilih dengan tombol di bawah</p>
                        <p class="text-xs text-gray-400 mt-1">JPG, JPEG, PNG · Maks 2MB</p>
                    </div>

                    <!-- Tombol Kamera & Galeri -->
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" onclick="openCamera()"
                                class="flex items-center justify-center gap-2 p-3 rounded-xl border-2 border-gray-200 hover:border-primary hover:bg-blue-50 transition text-sm font-semibold text-gray-700">
                            📷 Kamera
                        </button>
                        <button type="button" onclick="openGallery()"
                                class="flex items-center justify-center gap-2 p-3 rounded-xl border-2 border-gray-200 hover:border-primary hover:bg-blue-50 transition text-sm font-semibold text-gray-700">
                            🖼️ Galeri
                        </button>
                    </div>
                </div>

                <!-- Preview Foto Baru yang Dipilih -->
                <div id="newPreview" class="hidden mt-3">
                    <p class="text-xs text-gray-500 mb-2 font-medium">Preview Foto Baru:</p>
                    <div class="relative inline-block">
                        <img id="previewImg" src="" alt="Preview" class="h-32 w-32 object-cover rounded-xl border-2 border-primary shadow-sm">
                        <button type="button" onclick="clearNewPreview()"
                                class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-md hover:bg-red-600 transition">✕</button>
                    </div>
                    <p id="fileInfo" class="text-xs text-gray-500 mt-1"></p>
                </div>

                <!-- Error Message -->
                <div id="uploadError" class="hidden mt-2 text-sm text-red-600 font-medium"></div>
            </div>

            <div class="form-control w-full md:col-span-2 mt-2">
                <label class="cursor-pointer label justify-start gap-4">
                    <input type="checkbox" name="is_active" class="toggle toggle-primary" <?= $product['is_active'] ? 'checked' : '' ?> />
                    <span class="label-text font-semibold">Produk Aktif (Tampil di website)</span>
                </label>
            </div>

        </div>

        <div class="divider mt-8 mb-6"></div>

        <div class="flex justify-end gap-4">
            <a href="/admin/products.php" class="btn btn-ghost">Batal</a>
            <button type="submit" class="btn btn-primary text-white"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
        </div>
    </form>
</div>

<script>
const MAX_SIZE    = 2 * 1024 * 1024;   // 2 MB
const COMPRESS_AT = 500 * 1024;        // 500 KB
const ALLOWED     = ['image/jpeg','image/jpg','image/png','image/webp'];

function openCamera() {
    const inp = document.getElementById('inputGambar');
    inp.setAttribute('capture', 'environment');
    inp.click();
}
function openGallery() {
    const inp = document.getElementById('inputGambar');
    inp.removeAttribute('capture');
    inp.click();
}

function handleFileSelect(input) {
    if (!input.files || !input.files[0]) return;
    processFile(input.files[0]);
}

function handleDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').classList.remove('border-primary','bg-blue-50');
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
        const file = e.dataTransfer.files[0];
        const dt = new DataTransfer();
        dt.items.add(file);
        document.getElementById('inputGambar').files = dt.files;
        processFile(file);
    }
}

function processFile(file) {
    const errEl  = document.getElementById('uploadError');
    errEl.classList.add('hidden');
    errEl.textContent = '';

    if (!ALLOWED.includes(file.type.toLowerCase())) {
        errEl.textContent = '❌ Format tidak didukung. Gunakan JPG, PNG, atau WEBP.';
        errEl.classList.remove('hidden');
        document.getElementById('inputGambar').value = '';
        return;
    }
    if (file.size > MAX_SIZE) {
        errEl.textContent = '❌ Ukuran gambar maksimal 2 MB.';
        errEl.classList.remove('hidden');
        document.getElementById('inputGambar').value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('previewImg').src = e.target.result;
        document.getElementById('newPreview').classList.remove('hidden');
        const sizeKB = (file.size / 1024).toFixed(0);
        const kompresInfo = file.size > COMPRESS_AT ? ' · 🗜️ akan dikompres otomatis' : '';
        document.getElementById('fileInfo').textContent = `${file.name} (${sizeKB} KB)${kompresInfo}`;
        document.getElementById('uploadZone').classList.add('hidden');
    };
    reader.readAsDataURL(file);
}

function clearNewPreview() {
    document.getElementById('inputGambar').value = '';
    document.getElementById('newPreview').classList.add('hidden');
    document.getElementById('uploadZone').classList.remove('hidden');
    document.getElementById('uploadError').classList.add('hidden');
}

function clearExisting() {
    document.getElementById('existingPreview')?.classList.add('hidden');
    document.getElementById('uploadZone').classList.remove('hidden');
}
</script>

    </main>
</div>
</body>
</html>
