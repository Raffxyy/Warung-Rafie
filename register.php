<?php
// register.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header("Location: /index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = sanitize($_POST['nama']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];
    $phone = sanitize($_POST['phone']);
    $alamat = isset($_POST['alamat']) ? sanitize($_POST['alamat']) : '';
    $patokan = isset($_POST['patokan']) ? sanitize($_POST['patokan']) : '';

    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Nama, Email, dan Password harus diisi.';
    } elseif ($password !== $konfirmasi_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek email apakah sudah ada
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = 'Email sudah terdaftar.';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Kolom-kolom baru sudah dikelola oleh includes/migrations.php
            
            // Insert user
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, phone, alamat, patokan, role) VALUES (?, ?, ?, ?, ?, ?, 'user')");
            if ($stmt->execute([$nama, $email, $hashed_password, $phone, $alamat, $patokan])) {
                setFlashMessage('register_success', 'Registrasi berhasil! Silakan login.');
                header("Location: login.php");
                exit;
            } else {
                $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Warung Rafie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.7.2/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

<div class="card w-full max-w-lg bg-base-100 shadow-xl">
    <div class="card-body">
        <div class="text-center mb-6">
            <h2 class="text-3xl font-bold text-blue-600">Warung Rafie</h2>
            <p class="text-gray-500 mt-2">Buat akun baru</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error shadow-lg mb-4">
                <div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span><?= $error ?></span>
                </div>
            </div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-control w-full">
                <label class="label">
                    <span class="label-text font-semibold">Nama Lengkap</span>
                </label>
                <input type="text" name="nama" value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>" placeholder="John Doe" class="input input-bordered w-full focus:input-primary" required />
            </div>

            <div class="form-control w-full mt-4">
                <label class="label">
                    <span class="label-text font-semibold">Email</span>
                </label>
                <input type="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" placeholder="email@contoh.com" class="input input-bordered w-full focus:input-primary" required />
            </div>

            <div class="form-control w-full mt-4">
                <label class="label">
                    <span class="label-text font-semibold">Nomor WhatsApp</span>
                </label>
                <input type="text" name="phone" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>" placeholder="081234567890" class="input input-bordered w-full focus:input-primary" />
            </div>

            <div class="form-control w-full mt-4">
                <label class="label">
                    <span class="label-text font-semibold">Alamat Lengkap (Wajib)</span>
                    <span class="label-text-alt text-gray-500">Jalan, No. Rumah, RT/RW, Kel/Kec, Kota</span>
                </label>
                <textarea name="alamat" placeholder="Cth: Jl. Anggrek No. 12, RT 01/RW 02, Kel. Maju..." class="textarea textarea-bordered w-full focus:textarea-primary h-24" required><?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?></textarea>
            </div>

            <div class="form-control w-full mt-4">
                <label class="label">
                    <span class="label-text font-semibold">Patokan (Opsional)</span>
                </label>
                <input type="text" name="patokan" value="<?= isset($_POST['patokan']) ? htmlspecialchars($_POST['patokan']) : '' ?>" placeholder="Cth: Rumah cat hijau depan masjid" class="input input-bordered w-full focus:input-primary" />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div class="form-control w-full">
                    <label class="label">
                        <span class="label-text font-semibold">Password</span>
                    </label>
                    <input type="password" name="password" placeholder="••••••••" class="input input-bordered w-full focus:input-primary" required />
                </div>
                <div class="form-control w-full">
                    <label class="label">
                        <span class="label-text font-semibold">Konfirmasi Password</span>
                    </label>
                    <input type="password" name="konfirmasi_password" placeholder="••••••••" class="input input-bordered w-full focus:input-primary" required />
                </div>
            </div>

            <div class="form-control mt-6">
                <button type="submit" class="btn btn-primary w-full text-white">Daftar</button>
            </div>
        </form>

        <div class="text-center mt-6">
            <p class="text-sm">Sudah punya akun? <a href="login.php" class="text-primary hover:underline font-semibold">Login di sini</a></p>
        </div>
    </div>
</div>

</body>
</html>
