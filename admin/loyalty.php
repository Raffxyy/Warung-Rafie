<?php
// admin/loyalty.php — Kelola Poin Pelanggan
require_once 'includes/admin-header.php';

$success = '';
$error   = '';

// ===== Handle manual adjust poin =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $userId = (int)($_POST['user_id'] ?? 0);
    $poin   = (int)($_POST['poin'] ?? 0);
    $keterangan = sanitize($_POST['keterangan'] ?? 'Penyesuaian manual oleh admin');
    $action = $_POST['action'];

    if ($userId <= 0) {
        $error = 'User tidak valid.';
    } elseif ($poin <= 0) {
        $error = 'Jumlah poin harus lebih dari 0.';
    } else {
        try {
            $pdo->beginTransaction();

            if ($action === 'tambah') {
                $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?")->execute([$poin, $userId]);
                $pdo->prepare("INSERT INTO loyalty_log (user_id, poin, tipe, keterangan) VALUES (?, ?, 'earned', ?)")->execute([$userId, $poin, $keterangan]);
                $success = "Berhasil menambahkan $poin poin ke pelanggan.";
            } elseif ($action === 'kurangi') {
                // Cek saldo dulu
                $saldo = (int)$pdo->prepare("SELECT loyalty_points FROM users WHERE id = ?")->execute([$userId]) ? $pdo->query("SELECT loyalty_points FROM users WHERE id = $userId")->fetchColumn() : 0;
                if ($saldo < $poin) {
                    $error = "Poin pelanggan tidak mencukupi (saldo: $saldo poin).";
                    $pdo->rollBack();
                    goto done;
                }
                $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points - ? WHERE id = ?")->execute([$poin, $userId]);
                $pdo->prepare("INSERT INTO loyalty_log (user_id, poin, tipe, keterangan) VALUES (?, ?, 'used', ?)")->execute([$userId, $poin, $keterangan]);
                $success = "Berhasil mengurangi $poin poin dari pelanggan.";
            } elseif ($action === 'reset') {
                $current = (int)$pdo->query("SELECT loyalty_points FROM users WHERE id = $userId")->fetchColumn();
                $pdo->prepare("UPDATE users SET loyalty_points = 0 WHERE id = ?")->execute([$userId]);
                $pdo->prepare("INSERT INTO loyalty_log (user_id, poin, tipe, keterangan) VALUES (?, ?, 'used', ?)")->execute([$userId, $current, 'Reset poin oleh admin']);
                $success = "Poin pelanggan berhasil di-reset ke 0.";
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal memproses: ' . $e->getMessage();
        }
    }
}
done:

// ===== Load data =====
$search = sanitize($_GET['q'] ?? '');
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$where = $search ? "AND (u.nama LIKE ? OR u.email LIKE ?)" : "";
$params = $search ? ["%$search%", "%$search%"] : [];

$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE u.role = 'user' $where");
$stmtTotal->execute($params);
$totalUsers = (int)$stmtTotal->fetchColumn();
$totalPages = ceil($totalUsers / $perPage);

$stmtUsers = $pdo->prepare("
    SELECT u.id, u.nama, u.email, u.phone, u.loyalty_points,
           COUNT(DISTINCT o.id) as total_orders,
           COALESCE(SUM(CASE WHEN o.status_pembayaran = 'lunas' THEN o.total_bayar ELSE 0 END), 0) as total_belanja
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    WHERE u.role = 'user' $where
    GROUP BY u.id
    ORDER BY u.loyalty_points DESC
    LIMIT $perPage OFFSET $offset
");
$stmtUsers->execute($params);
$users = $stmtUsers->fetchAll();

// Statistik global poin
$stats = $pdo->query("
    SELECT 
        SUM(loyalty_points) as total_poin,
        COUNT(CASE WHEN loyalty_points > 0 THEN 1 END) as user_berpoin,
        MAX(loyalty_points) as poin_terbesar,
        AVG(loyalty_points) as rata_poin
    FROM users WHERE role = 'user'
")->fetch();

// History log terbaru
$recentLog = $pdo->query("
    SELECT ll.*, u.nama as nama_user
    FROM loyalty_log ll
    JOIN users u ON ll.user_id = u.id
    ORDER BY ll.created_at DESC
    LIMIT 10
")->fetchAll();

// Setting loyalitas
$perRupiah     = getSetting($pdo, 'loyalty_per_rupiah', '30000');
$potonganPer10 = getSetting($pdo, 'loyalty_potongan_per_10', '5000');
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">⭐ Kelola Poin Pelanggan</h1>
        <p class="text-gray-400 text-sm mt-0.5">Pantau dan kelola poin loyalitas seluruh pelanggan</p>
    </div>
    <a href="/admin/settings.php#loyalitas" class="btn btn-sm btn-outline btn-primary">
        ⚙️ Pengaturan Poin
    </a>
</div>

<?php if ($success): ?>
<div class="alert alert-success mb-4 text-white"><span>✅ <?= htmlspecialchars($success) ?></span></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-error mb-4"><span>❌ <?= htmlspecialchars($error) ?></span></div>
<?php endif; ?>

<!-- ===== Statistik Poin ===== -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center text-2xl">⭐</div>
        <div>
            <p class="text-xs text-gray-500 font-medium">Total Poin Beredar</p>
            <p class="text-xl font-bold text-gray-900"><?= number_format($stats['total_poin'] ?? 0) ?></p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center text-2xl">👥</div>
        <div>
            <p class="text-xs text-gray-500 font-medium">Pelanggan Berpoin</p>
            <p class="text-xl font-bold text-gray-900"><?= number_format($stats['user_berpoin'] ?? 0) ?></p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center text-2xl">🏆</div>
        <div>
            <p class="text-xs text-gray-500 font-medium">Poin Terbesar</p>
            <p class="text-xl font-bold text-gray-900"><?= number_format($stats['poin_terbesar'] ?? 0) ?></p>
        </div>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex items-center gap-4">
        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center text-2xl">📊</div>
        <div>
            <p class="text-xs text-gray-500 font-medium">Rata-rata Poin</p>
            <p class="text-xl font-bold text-gray-900"><?= number_format($stats['rata_poin'] ?? 0, 1) ?></p>
        </div>
    </div>
</div>

<!-- Info Aturan Poin -->
<div class="bg-blue-50 border border-blue-100 rounded-2xl p-4 mb-6 flex flex-wrap gap-6 items-center text-sm text-blue-800">
    <span>💡 <strong>Aturan saat ini:</strong></span>
    <span>🛒 Setiap belanja <strong>Rp <?= number_format($perRupiah) ?></strong> = 1 poin</span>
    <span>🎁 Setiap <strong>10 poin</strong> = potongan <strong>Rp <?= number_format($potonganPer10) ?></strong></span>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    <!-- ===== Tabel Pelanggan ===== -->
    <div class="xl:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex items-center justify-between flex-wrap gap-3">
                <h2 class="font-bold text-gray-800">Daftar Pelanggan</h2>
                <form method="GET" action="" class="flex gap-2">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Cari nama / email..."
                           class="input input-sm input-bordered focus:input-primary w-48">
                    <button type="submit" class="btn btn-sm btn-primary text-white">Cari</button>
                    <?php if ($search): ?>
                    <a href="/admin/loyalty.php" class="btn btn-sm btn-ghost">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="table w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th>Pelanggan</th>
                            <th class="text-right hidden sm:table-cell">Total Belanja</th>
                            <th class="text-center hidden md:table-cell">Total Order</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                        <tr><td colspan="4" class="text-center py-8 text-gray-400">Tidak ada data pelanggan.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-sm shrink-0">
                                        <?= strtoupper(substr($u['nama'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($u['nama']) ?></p>
                                        <p class="text-xs text-gray-400"><?= htmlspecialchars($u['email']) ?></p>
                                        <!-- Poin & belanja tampil di sini pada mobile -->
                                        <div class="flex items-center gap-2 mt-1 sm:hidden flex-wrap">
                                            <?php if ($u['loyalty_points'] > 0): ?>
                                                <span class="badge badge-warning text-white font-bold text-xs px-2">⭐ <?= number_format($u['loyalty_points']) ?> poin</span>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">0 poin</span>
                                            <?php endif; ?>
                                            <span class="text-xs text-gray-500"><?= formatRupiah($u['total_belanja']) ?></span>
                                        </div>
                                        <!-- Poin tampil di bawah nama untuk sm ke atas jika belum ada kolom sendiri -->
                                        <div class="hidden sm:flex items-center gap-2 mt-0.5">
                                            <?php if ($u['loyalty_points'] > 0): ?>
                                                <span class="badge badge-warning text-white font-bold text-xs px-2">⭐ <?= number_format($u['loyalty_points']) ?> poin</span>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-xs">0 poin</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-right text-sm font-medium text-gray-700 hidden sm:table-cell"><?= formatRupiah($u['total_belanja']) ?></td>
                            <td class="text-center font-medium hidden md:table-cell"><?= $u['total_orders'] ?></td>
                            <td class="text-center">
                                <button onclick="openAdjust(<?= $u['id'] ?>, '<?= htmlspecialchars(addslashes($u['nama'])) ?>', <?= $u['loyalty_points'] ?>)"
                                        class="btn btn-xs btn-outline btn-primary">Kelola</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="p-4 border-t border-gray-100 flex justify-center gap-1">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"
                   class="btn btn-xs <?= $i == $page ? 'btn-primary text-white' : 'btn-ghost' ?>">
                   <?= $i ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ===== Sidebar: Riwayat Log ===== -->
    <div class="space-y-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-800">📋 Riwayat Poin Terbaru</h2>
            </div>
            <div class="divide-y divide-gray-50">
                <?php if (empty($recentLog)): ?>
                <p class="text-center text-gray-400 py-6 text-sm">Belum ada riwayat.</p>
                <?php endif; ?>
                <?php foreach ($recentLog as $log): ?>
                <div class="p-3 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm shrink-0
                        <?= $log['tipe'] === 'earned' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                        <?= $log['tipe'] === 'earned' ? '+' : '-' ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 truncate"><?= htmlspecialchars($log['nama_user']) ?></p>
                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($log['keterangan']) ?></p>
                        <p class="text-xs text-gray-400"><?= date('d M H:i', strtotime($log['created_at'])) ?></p>
                    </div>
                    <span class="font-bold text-sm <?= $log['tipe'] === 'earned' ? 'text-green-600' : 'text-red-500' ?>">
                        <?= $log['tipe'] === 'earned' ? '+' : '-' ?><?= $log['poin'] ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ===== Modal Adjust Poin ===== -->
<dialog id="adjustModal" class="modal">
    <div class="modal-box max-w-sm">
        <h3 class="font-bold text-lg mb-1">⭐ Kelola Poin</h3>
        <p class="text-sm text-gray-500 mb-4">Pelanggan: <strong id="modalUserName">—</strong></p>
        <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 mb-4 text-center">
            <p class="text-xs text-gray-500">Poin Saat Ini</p>
            <p class="text-3xl font-bold text-yellow-600" id="modalCurrentPoin">0</p>
        </div>

        <form method="POST" action="/admin/loyalty.php">
            <input type="hidden" name="user_id" id="modalUserId">

            <div class="form-control mb-3">
                <label class="label"><span class="label-text font-semibold">Jumlah Poin</span></label>
                <input type="number" name="poin" min="1" required
                       class="input input-bordered focus:input-primary w-full"
                       placeholder="Masukkan jumlah poin...">
            </div>

            <div class="form-control mb-4">
                <label class="label"><span class="label-text font-semibold">Keterangan</span></label>
                <input type="text" name="keterangan" value="Penyesuaian manual oleh admin"
                       class="input input-sm input-bordered focus:input-primary w-full">
            </div>

            <div class="grid grid-cols-3 gap-2">
                <button type="submit" name="action" value="tambah"
                        class="btn btn-success text-white btn-sm">+ Tambah</button>
                <button type="submit" name="action" value="kurangi"
                        class="btn btn-warning text-white btn-sm">- Kurangi</button>
                <button type="submit" name="action" value="reset"
                        onclick="return confirm('Reset poin ke 0?')"
                        class="btn btn-error text-white btn-sm">Reset</button>
            </div>
        </form>

        <div class="modal-action mt-4">
            <form method="dialog"><button class="btn btn-ghost btn-sm">Tutup</button></form>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>

<script>
function openAdjust(userId, userName, currentPoin) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserName').textContent = userName;
    document.getElementById('modalCurrentPoin').textContent = currentPoin.toLocaleString('id-ID');
    document.getElementById('adjustModal').showModal();
}
</script>

    </main>
</div>
</body>
</html>
