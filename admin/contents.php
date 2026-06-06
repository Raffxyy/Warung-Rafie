<?php
// admin/contents.php
require_once 'includes/admin-header.php';
require_once 'includes/sidebar.php';

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)$_POST['id'];
    $judul = sanitize($_POST['judul']);
    $isi = sanitize($_POST['isi']);
    
    $stmtOld = $pdo->prepare("SELECT gambar FROM contents WHERE id = ?");
    $stmtOld->execute([$id]);
    $oldContent = $stmtOld->fetch();
    $gambar = $oldContent['gambar'];
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/contents';
        $uploadedImage = uploadImage($_FILES['gambar'], $uploadDir);
        if ($uploadedImage) {
            if ($gambar && file_exists($uploadDir . '/' . $gambar)) {
                unlink($uploadDir . '/' . $gambar);
            }
            $gambar = $uploadedImage;
        }
    }
    
    $stmt = $pdo->prepare("UPDATE contents SET judul=?, isi=?, gambar=? WHERE id=?");
    $stmt->execute([$judul, $isi, $gambar, $id]);
    $success = "Konten berhasil diperbarui.";
}

$contents = $pdo->query("SELECT * FROM contents ORDER BY id ASC")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Kelola Konten Web</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success shadow-lg mb-4 text-white"><div><span><?= $success ?></span></div></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <?php foreach($contents as $content): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="badge badge-primary badge-outline uppercase text-xs"><?= $content['tipe'] ?></span>
                <h3 class="font-bold text-lg text-gray-900">Edit Konten</h3>
            </div>
            
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= $content['id'] ?>">
                <div class="form-control w-full mb-4">
                    <label class="label"><span class="label-text font-semibold">Judul</span></label>
                    <input type="text" name="judul" value="<?= htmlspecialchars($content['judul']) ?>" class="input input-bordered focus:input-primary w-full" required />
                </div>
                <div class="form-control w-full mb-4">
                    <label class="label"><span class="label-text font-semibold">Isi / Teks</span></label>
                    <textarea name="isi" class="textarea textarea-bordered focus:textarea-primary w-full h-24" required><?= htmlspecialchars($content['isi']) ?></textarea>
                </div>
                <?php if($content['tipe'] == 'banner'): ?>
                <div class="form-control w-full mb-4">
                    <label class="label"><span class="label-text font-semibold">Gambar Foto Warung</span></label>
                    <input type="file" name="gambar" accept="image/*" class="file-input file-input-bordered file-input-primary w-full" />
                    <?php if($content['gambar']): ?>
                        <div class="mt-2">
                            <img src="/uploads/contents/<?= $content['gambar'] ?>" alt="Preview" class="h-24 rounded-lg border border-gray-200 object-cover">
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary text-white w-full">Simpan Perubahan</button>
            </form>
        </div>
    <?php endforeach; ?>
</div>

    </main>
</div>
</body>
</html>
