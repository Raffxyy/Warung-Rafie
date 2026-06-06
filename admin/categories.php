<?php
// admin/categories.php
require_once 'includes/admin-header.php';


$error = '';
$success = '';

// Handle Delete
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Kategori berhasil dihapus.";
    } catch (PDOException $e) {
        $error = "Gagal menghapus. Kategori ini sedang digunakan oleh produk.";
    }
}

// Handle Add/Edit
$editCat = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editCat = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama']);
    $slug = generateSlug($nama);
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if (empty($nama)) {
        $error = "Nama kategori wajib diisi.";
    } else {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE categories SET nama=?, slug=? WHERE id=?");
                $stmt->execute([$nama, $slug, $id]);
                $success = "Kategori berhasil diperbarui.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (nama, slug) VALUES (?, ?)");
                $stmt->execute([$nama, $slug]);
                $success = "Kategori berhasil ditambahkan.";
            }
            $editCat = null; // reset form
        } catch (PDOException $e) {
            $error = "Gagal menyimpan. Pastikan nama tidak duplikat.";
        }
    }
}

// Fetch all
$categories = $pdo->query("SELECT * FROM categories ORDER BY nama ASC")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Kelola Kategori</h1>
</div>

<?php if ($success): ?>
    <div class="alert alert-success shadow-lg mb-4 text-white"><div><span><?= $success ?></span></div></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error shadow-lg mb-4 text-white"><div><span><?= $error ?></span></div></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="md:col-span-1">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-lg mb-4"><?= $editCat ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
            <form action="categories.php" method="POST">
                <?php if($editCat): ?>
                    <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
                <?php endif; ?>
                <div class="form-control w-full mb-4">
                    <label class="label"><span class="label-text font-semibold">Nama Kategori</span></label>
                    <input type="text" name="nama" value="<?= $editCat ? htmlspecialchars($editCat['nama']) : '' ?>" class="input input-bordered focus:input-primary w-full" required />
                </div>
                <div class="flex gap-2">
                    <?php if($editCat): ?>
                        <a href="categories.php" class="btn btn-ghost w-1/2">Batal</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary text-white <?= $editCat ? 'w-1/2' : 'w-full' ?>">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="md:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Slug</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($categories as $cat): ?>
                            <tr>
                                <td><?= $cat['id'] ?></td>
                                <td class="font-bold"><?= htmlspecialchars($cat['nama']) ?></td>
                                <td class="text-gray-500 text-sm"><?= htmlspecialchars($cat['slug']) ?></td>
                                <td class="text-right">
                                    <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-ghost text-info">Edit</a>
                                    <a href="?del=<?= $cat['id'] ?>" class="btn btn-sm btn-ghost text-error" onclick="return confirm('Hapus kategori ini?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

    </main>
</div>
</body>
</html>
