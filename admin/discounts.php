<?php
// admin/discounts.php
require_once 'includes/admin-header.php';


$error = '';
$success = '';

if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    try {
        $pdo->prepare("DELETE FROM discounts WHERE id = ?")->execute([$id]);
        $success = "Diskon dihapus.";
    } catch(Exception $e) {
        $error = "Diskon sedang digunakan oleh produk.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = sanitize($_POST['nama']);
    $tipe = $_POST['tipe'];
    $nilai = $_POST['nilai'];
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $tanggal_selesai = $_POST['tanggal_selesai'];
    
    if (empty($nama) || empty($nilai)) {
        $error = "Semua field wajib diisi.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO discounts (nama, tipe, nilai, tanggal_mulai, tanggal_selesai) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nama, $tipe, $nilai, $tanggal_mulai, $tanggal_selesai]);
        $success = "Diskon berhasil ditambahkan.";
    }
}

$discounts = $pdo->query("SELECT * FROM discounts ORDER BY id DESC")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Kelola Diskon</h1>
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
            <h3 class="font-bold text-lg mb-4">Tambah Diskon</h3>
            <form action="" method="POST">
                <div class="form-control w-full mb-3">
                    <label class="label"><span class="label-text">Nama Diskon</span></label>
                    <input type="text" name="nama" class="input input-sm input-bordered" required />
                </div>
                <div class="grid grid-cols-2 gap-2 mb-3">
                    <div class="form-control">
                        <label class="label"><span class="label-text">Tipe</span></label>
                        <select name="tipe" class="select select-sm select-bordered">
                            <option value="persen">Persen (%)</option>
                            <option value="nominal">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="label"><span class="label-text">Nilai</span></label>
                        <input type="number" name="nilai" class="input input-sm input-bordered" required />
                    </div>
                </div>
                <div class="form-control w-full mb-3">
                    <label class="label"><span class="label-text">Tanggal Mulai</span></label>
                    <input type="date" name="tanggal_mulai" class="input input-sm input-bordered" required />
                </div>
                <div class="form-control w-full mb-5">
                    <label class="label"><span class="label-text">Tanggal Selesai</span></label>
                    <input type="date" name="tanggal_selesai" class="input input-sm input-bordered" required />
                </div>
                <button type="submit" class="btn btn-primary btn-sm text-white w-full">Simpan</button>
            </form>
        </div>
    </div>
    
    <div class="md:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th>Nama</th>
                            <th>Nilai</th>
                            <th>Periode</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($discounts as $d): ?>
                            <tr>
                                <td class="font-bold"><?= htmlspecialchars($d['nama']) ?></td>
                                <td><?= $d['tipe'] == 'persen' ? round($d['nilai']).'%' : formatRupiah($d['nilai']) ?></td>
                                <td class="text-sm">
                                    <?= date('d/m/Y', strtotime($d['tanggal_mulai'])) ?> - <?= date('d/m/Y', strtotime($d['tanggal_selesai'])) ?>
                                </td>
                                <td>
                                    <?php 
                                    $now = time();
                                    $start = strtotime($d['tanggal_mulai']);
                                    $end = strtotime($d['tanggal_selesai'] . ' 23:59:59');
                                    if ($d['is_active'] && $now >= $start && $now <= $end): ?>
                                        <span class="badge badge-success text-white badge-sm">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge badge-error text-white badge-sm">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="?del=<?= $d['id'] ?>" class="btn btn-xs btn-error text-white" onclick="return confirm('Hapus?');">Hapus</a>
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
