<?php
// admin/users.php
require_once 'includes/admin-header.php';


$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Kelola Pelanggan</h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="table w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Role</th>
                    <th>Tanggal Daftar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td class="font-bold"><?= htmlspecialchars($u['nama']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                        <td>
                            <?php if($u['role'] == 'admin'): ?>
                                <span class="badge badge-primary text-white badge-sm">Admin</span>
                            <?php else: ?>
                                <span class="badge badge-ghost badge-sm">User</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-gray-500 text-sm"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

    </main>
</div>
</body>
</html>
