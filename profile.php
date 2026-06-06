<?php
// profile.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/middleware.php';

requireUser();

$userId = getCurrentUserId();
$user = getCurrentUser();

// Ambil data terbaru dari database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userDB = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'update_profile') {
        $nama = sanitize($_POST['nama']);
        $phone = sanitize($_POST['phone']);
        $alamat = sanitize($_POST['alamat']);
        $patokan = sanitize($_POST['patokan']);
        
        if (empty($nama)) {
            $error = "Nama tidak boleh kosong.";
        } else {
            // Kolom-kolom baru sudah dikelola oleh includes/migrations.php
            
            $stmtUpdate = $pdo->prepare("UPDATE users SET nama = ?, phone = ?, alamat = ?, patokan = ? WHERE id = ?");
            if ($stmtUpdate->execute([$nama, $phone, $alamat, $patokan, $userId])) {
                // Update session
                $_SESSION['user_name'] = $nama;
                $success = "Profil berhasil diperbarui.";
                // Refresh data
                $stmt->execute([$userId]);
                $userDB = $stmt->fetch();
            } else {
                $error = "Gagal memperbarui profil.";
            }
        }
    } elseif ($action == 'update_password') {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($old_password) || empty($new_password)) {
            $error = "Password lama dan baru harus diisi.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Konfirmasi password baru tidak cocok.";
        } elseif (strlen($new_password) < 6) {
            $error = "Password baru minimal 6 karakter.";
        } elseif (!password_verify($old_password, $userDB['password'])) {
            $error = "Password lama salah.";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmtUpdate = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmtUpdate->execute([$hashed_password, $userId])) {
                $success = "Password berhasil diubah.";
            } else {
                $error = "Gagal mengubah password.";
            }
        }
    }
}

require_once 'includes/header.php';
?>

<div class="max-w-4xl mx-auto px-4 py-8 min-h-screen">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">Profil Saya</h1>

    <?php if ($error): ?>
        <div class="alert alert-error shadow-lg mb-6">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span><?= $error ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success shadow-lg mb-6 text-white">
            <div>
                <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span><?= $success ?></span>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <!-- Sidebar -->
        <div class="col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 text-center">
                <div class="w-24 h-24 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-4xl mx-auto mb-4">
                    <?= strtoupper(substr($userDB['nama'], 0, 1)) ?>
                </div>
                <h2 class="font-bold text-xl text-gray-900"><?= htmlspecialchars($userDB['nama']) ?></h2>
                <p class="text-gray-500 text-sm"><?= htmlspecialchars($userDB['email']) ?></p>
            </div>
        </div>

        <!-- Forms -->
        <div class="col-span-1 md:col-span-2 space-y-8">
            
            <!-- Update Profile -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-lg text-gray-900 mb-6 border-b pb-2">Informasi Pribadi & Alamat</h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-control w-full mb-4">
                        <label class="label"><span class="label-text font-semibold">Nama Lengkap</span></label>
                        <input type="text" name="nama" value="<?= htmlspecialchars($userDB['nama']) ?>" class="input input-bordered focus:input-primary w-full" required />
                    </div>
                    
                    <div class="form-control w-full mb-4">
                        <label class="label"><span class="label-text font-semibold">Email</span></label>
                        <input type="email" value="<?= htmlspecialchars($userDB['email']) ?>" class="input input-bordered w-full bg-gray-50 cursor-not-allowed" disabled />
                        <label class="label"><span class="label-text-alt text-gray-500">Email tidak dapat diubah</span></label>
                    </div>

                    <div class="form-control w-full mb-4">
                        <label class="label"><span class="label-text font-semibold">Nomor WhatsApp</span></label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($userDB['phone'] ?? '') ?>" class="input input-bordered focus:input-primary w-full" />
                    </div>

                    <div class="form-control w-full mb-4">
                        <label class="label">
                            <span class="label-text font-semibold">Alamat Lengkap</span>
                            <span class="label-text-alt text-gray-500">Otomatis digunakan saat checkout</span>
                        </label>
                        <textarea name="alamat" class="textarea textarea-bordered h-24 focus:textarea-primary w-full" placeholder="Jalan, No. Rumah, RT/RW, Kelurahan, Kota..." required><?= htmlspecialchars($userDB['alamat'] ?? '') ?></textarea>
                    </div>

                    <div class="form-control w-full mb-6">
                        <label class="label"><span class="label-text font-semibold">Patokan (Opsional)</span></label>
                        <input type="text" name="patokan" value="<?= htmlspecialchars($userDB['patokan'] ?? '') ?>" placeholder="Cth: Cat hijau, depan warung madura" class="input input-bordered focus:input-primary w-full" />
                    </div>

                    <button type="submit" class="btn btn-primary text-white w-full">Simpan Perubahan Profil</button>
                </form>
            </div>

            <!-- Update Password -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-lg text-gray-900 mb-6 border-b pb-2">Ubah Password</h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="action" value="update_password">
                    
                    <div class="form-control w-full mb-4">
                        <label class="label"><span class="label-text font-semibold">Password Lama</span></label>
                        <input type="password" name="old_password" class="input input-bordered focus:input-primary w-full" required />
                    </div>
                    
                    <div class="form-control w-full mb-4">
                        <label class="label"><span class="label-text font-semibold">Password Baru</span></label>
                        <input type="password" name="new_password" class="input input-bordered focus:input-primary w-full" required />
                    </div>

                    <div class="form-control w-full mb-6">
                        <label class="label"><span class="label-text font-semibold">Konfirmasi Password Baru</span></label>
                        <input type="password" name="confirm_password" class="input input-bordered focus:input-primary w-full" required />
                    </div>

                    <button type="submit" class="btn btn-warning w-full">Update Password</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
