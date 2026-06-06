<?php
// admin/shipping.php — Pengaturan Ongkir Dinamis
require_once 'includes/admin-header.php';

$success = '';
$error   = '';

// ===== Handle DELETE aturan =====
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $pdo->prepare("DELETE FROM shipping_rules WHERE id = ?")->execute([(int)$_GET['delete']]);
        $success = 'Aturan ongkir berhasil dihapus.';
    } catch (Exception $e) {
        $error = 'Gagal menghapus aturan.';
    }
}

// ===== Handle POST: tambah/edit aturan =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action  = $_POST['action'];
    $min_km  = (float)str_replace(',', '.', $_POST['min_km'] ?? 0);
    $max_km  = (float)str_replace(',', '.', $_POST['max_km'] ?? 0);
    $ongkir  = (int)preg_replace('/[^0-9]/', '', $_POST['ongkir'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($min_km < 0 || $max_km <= 0 || $max_km <= $min_km || $ongkir < 0) {
        $error = 'Data tidak valid. Pastikan jarak maks > jarak min, dan semua nilai tidak negatif.';
    } elseif ($action === 'add') {
        try {
            $pdo->prepare("INSERT INTO shipping_rules (min_km, max_km, ongkir, is_active) VALUES (?,?,?,?)")
                ->execute([$min_km, $max_km, $ongkir, $is_active]);
            $success = 'Aturan ongkir berhasil ditambahkan.';
        } catch (Exception $e) {
            $error = 'Gagal menambahkan aturan: ' . $e->getMessage();
        }
    } elseif ($action === 'edit' && isset($_POST['rule_id'])) {
        try {
            $pdo->prepare("UPDATE shipping_rules SET min_km=?, max_km=?, ongkir=?, is_active=? WHERE id=?")
                ->execute([$min_km, $max_km, $ongkir, $is_active, (int)$_POST['rule_id']]);
            $success = 'Aturan ongkir berhasil diperbarui.';
        } catch (Exception $e) {
            $error = 'Gagal memperbarui aturan.';
        }
    }

    // Handle setting pengiriman global
    if (isset($_POST['max_jarak_antar'])) {
        setSetting($pdo, 'max_jarak_antar', (float)$_POST['max_jarak_antar']);
    }
    if (!$error) $success = $success ?: 'Pengaturan berhasil disimpan.';
}

// Fetch all rules
$rules = $pdo->query("SELECT * FROM shipping_rules ORDER BY min_km ASC")->fetchAll();
$maxJarak   = getSetting($pdo, 'max_jarak_antar', '5');

// Rule yang sedang diedit
$editRule = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    foreach ($rules as $r) {
        if ($r['id'] == (int)$_GET['edit']) { $editRule = $r; break; }
    }
}
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">🚚 Pengaturan Ongkos Kirim</h1>
    <p class="text-gray-500 text-sm mt-1">Kelola aturan tarif ongkir berdasarkan jarak pengantaran.</p>
</div>

<?php if ($success): ?>
<div class="alert alert-success mb-4"><span>✅ <?= htmlspecialchars($success) ?></span></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error mb-4"><span>❌ <?= htmlspecialchars($error) ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- ===== Tabel Aturan Ongkir ===== -->
    <div class="xl:col-span-2 space-y-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-800">Daftar Aturan Ongkir</h2>
                <span class="badge badge-primary badge-sm"><?= count($rules) ?> aturan</span>
            </div>

            <?php if (empty($rules)): ?>
            <div class="p-10 text-center text-gray-400">
                <div class="text-4xl mb-2">📋</div>
                <p>Belum ada aturan ongkir. Tambahkan di bawah.</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="table w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-xs">Jarak Min (km)</th>
                            <th class="text-xs">Jarak Maks (km)</th>
                            <th class="text-xs">Tarif Ongkir</th>
                            <th class="text-xs">Status</th>
                            <th class="text-xs">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rules as $rule): ?>
                        <tr class="hover:bg-gray-50 <?= !$rule['is_active'] ? 'opacity-50' : '' ?>">
                            <td class="font-mono font-semibold text-blue-700"><?= number_format($rule['min_km'], 2) ?></td>
                            <td class="font-mono font-semibold text-blue-700"><?= number_format($rule['max_km'], 2) ?></td>
                            <td class="font-bold text-green-700"><?= $rule['ongkir'] == 0 ? '<span class="badge badge-success text-white badge-sm">Gratis</span>' : formatRupiah($rule['ongkir']) ?></td>
                            <td>
                                <?php if ($rule['is_active']): ?>
                                    <span class="badge badge-success badge-sm text-white">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-ghost badge-sm">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="?edit=<?= $rule['id'] ?>"
                                       class="btn btn-xs btn-outline btn-primary">Edit</a>
                                    <a href="?delete=<?= $rule['id'] ?>"
                                       onclick="return confirm('Hapus aturan ini?')"
                                       class="btn btn-xs btn-outline btn-error">Hapus</a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <!-- ===== Simulasi Ongkir ===== -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-800 mb-4">🧮 Simulasi Perhitungan Ongkir</h2>
            <div class="flex items-end gap-3 flex-wrap">
                <div class="form-control">
                    <label class="label"><span class="label-text text-sm font-semibold">Masukkan Jarak (km)</span></label>
                    <div class="join">
                        <input type="number" id="simJarak" min="0" step="0.1" value="1"
                               class="input input-bordered join-item w-36" oninput="simulasiOngkir()">
                        <span class="join-item btn btn-neutral pointer-events-none">km</span>
                    </div>
                </div>
                <div id="simResult" class="flex-1 min-w-[200px]">
                    <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm">
                        <p class="text-blue-600 font-semibold" id="simResultText">—</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== Sidebar: Form & Settings ===== -->
    <div class="space-y-4">

        <!-- Form Tambah / Edit -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-800 mb-4">
                <?= $editRule ? '✏️ Edit Aturan' : '➕ Tambah Aturan' ?>
            </h2>
            <form method="POST" action="/admin/shipping.php">
                <input type="hidden" name="action" value="<?= $editRule ? 'edit' : 'add' ?>">
                <?php if ($editRule): ?>
                <input type="hidden" name="rule_id" value="<?= $editRule['id'] ?>">
                <?php endif; ?>

                <div class="form-control mb-3">
                    <label class="label"><span class="label-text font-semibold text-sm">Jarak Min (km)</span></label>
                    <input type="number" name="min_km" step="0.01" min="0" required
                           value="<?= $editRule ? $editRule['min_km'] : '0' ?>"
                           class="input input-bordered input-sm focus:input-primary w-full">
                </div>

                <div class="form-control mb-3">
                    <label class="label"><span class="label-text font-semibold text-sm">Jarak Maks (km)</span></label>
                    <input type="number" name="max_km" step="0.01" min="0.01" required
                           value="<?= $editRule ? $editRule['max_km'] : '' ?>"
                           class="input input-bordered input-sm focus:input-primary w-full">
                </div>

                <div class="form-control mb-3">
                    <label class="label"><span class="label-text font-semibold text-sm">Tarif Ongkir (Rp)</span></label>
                    <input type="number" name="ongkir" min="0" step="500" required
                           value="<?= $editRule ? $editRule['ongkir'] : '' ?>"
                           placeholder="0 = Gratis"
                           class="input input-bordered input-sm focus:input-primary w-full">
                    <label class="label"><span class="label-text-alt text-gray-400">Isi 0 untuk gratis ongkir</span></label>
                </div>

                <div class="form-control mb-4">
                    <label class="cursor-pointer label justify-start gap-3">
                        <input type="checkbox" name="is_active" class="toggle toggle-success toggle-sm"
                               <?= (!$editRule || $editRule['is_active']) ? 'checked' : '' ?>>
                        <span class="label-text text-sm">Aktifkan aturan ini</span>
                    </label>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm text-white flex-1">
                        <?= $editRule ? 'Simpan Perubahan' : 'Tambah' ?>
                    </button>
                    <?php if ($editRule): ?>
                    <a href="/admin/shipping.php" class="btn btn-ghost btn-sm">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Setting Global Pengiriman -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 class="font-bold text-gray-800 mb-4">⚙️ Pengaturan Global</h2>
            <form method="POST" action="/admin/shipping.php">
                <input type="hidden" name="action" value="settings">

                <div class="form-control mb-4">
                    <label class="label">
                        <span class="label-text font-semibold text-sm">Jarak Maks Pengantaran (km)</span>
                    </label>
                    <div class="join w-full">
                        <input type="number" name="max_jarak_antar" step="0.5" min="0.5"
                               value="<?= htmlspecialchars($maxJarak) ?>"
                               class="input input-bordered input-sm join-item flex-1 focus:input-primary">
                        <span class="join-item btn btn-neutral btn-sm pointer-events-none">km</span>
                    </div>
                    <label class="label"><span class="label-text-alt text-gray-400">Jika jarak user melebihi ini, pengantaran tidak tersedia</span></label>
                </div>

                <button type="submit" class="btn btn-primary btn-sm text-white w-full">Simpan Pengaturan</button>
            </form>
        </div>

    </div>
</div>

<script>
// Data aturan ongkir dari PHP untuk simulasi
const shippingRules = <?= json_encode(array_map(fn($r) => [
    'min' => (float)$r['min_km'],
    'max' => (float)$r['max_km'],
    'ongkir' => (int)$r['ongkir'],
    'active' => (bool)$r['is_active'],
], $rules)) ?>;
const maxJarak = <?= (float)$maxJarak ?>;

function simulasiOngkir() {
    const jarak  = parseFloat(document.getElementById('simJarak').value) || 0;
    const resEl  = document.getElementById('simResultText');

    if (jarak > maxJarak) {
        resEl.textContent = `❌ Di luar jangkauan (maks. ${maxJarak} km)`;
        resEl.className   = 'text-red-600 font-semibold';
        return;
    }

    let ongkir = -1;
    for (const r of shippingRules) {
        if (r.active && jarak >= r.min && jarak <= r.max) {
            ongkir = r.ongkir; break;
        }
    }

    if (ongkir === -1) {
        resEl.textContent = `❌ Di luar jangkauan atau tidak ada aturan yang cocok`;
        resEl.className   = 'text-red-600 font-semibold';
    } else if (ongkir === 0) {
        resEl.textContent = `✅ ${jarak} km → Gratis Ongkir 🎉`;
        resEl.className   = 'text-green-600 font-semibold';
    } else {
        resEl.textContent = `✅ ${jarak} km → Ongkir Rp ${ongkir.toLocaleString('id-ID')}`;
        resEl.className   = 'text-blue-700 font-semibold';
    }
}
// Run on load
simulasiOngkir();
</script>

    </main>
</div>
</body>
</html>
