<?php
// login.php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    if (isAdmin()) header("Location: /admin/index.php");
    elseif (isKasir()) header("Location: /kasir/index.php");
    else header("Location: /index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            if ($user['role'] === 'admin') {
                header("Location: /admin/index.php");
            } elseif ($user['role'] === 'kasir') {
                header("Location: /kasir/index.php");
            } else {
                header("Location: /index.php");
            }
            exit;
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Warung Rafie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.7.2/dist/full.min.css" rel="stylesheet" type="text/css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4">

<div class="card w-full max-w-md bg-base-100 shadow-xl">
    <div class="card-body">
        <div class="text-center mb-6">
            <h2 class="text-3xl font-bold text-blue-600">Warung Rafie</h2>
            <p class="text-gray-500 mt-2">Masuk ke akun Anda</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error shadow-lg mb-4">
                <div>
                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span><?= $error ?></span>
                </div>
            </div>
        <?php endif; ?>
        
        <?= getFlashMessage('register_success') ?>

        <form action="" method="POST">
            <div class="form-control w-full">
                <label class="label">
                    <span class="label-text font-semibold">Email</span>
                </label>
                <input type="email" name="email" placeholder="email@contoh.com" class="input input-bordered w-full focus:input-primary" required />
            </div>

            <div class="form-control w-full mt-4">
                <label class="label">
                    <span class="label-text font-semibold">Password</span>
                </label>
                <div class="relative">
                    <input type="password" id="passwordInput" name="password"
                           placeholder="••••••••"
                           class="input input-bordered w-full focus:input-primary pr-12" required />
                    <button type="button" onclick="togglePassword()"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 transition"
                            tabindex="-1" aria-label="Lihat password">
                        <!-- Eye icon (default: show) -->
                        <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <!-- Eye-off icon (hidden by default) -->
                        <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="form-control mt-6">
                <button type="submit" class="btn btn-primary w-full text-white">Login</button>
            </div>
        </form>

        <script>
        function togglePassword() {
            const input   = document.getElementById('passwordInput');
            const eyeOn   = document.getElementById('eyeIcon');
            const eyeOff  = document.getElementById('eyeOffIcon');
            const isHidden = input.type === 'password';

            input.type = isHidden ? 'text' : 'password';
            eyeOn.classList.toggle('hidden', isHidden);
            eyeOff.classList.toggle('hidden', !isHidden);
        }
        </script>

        <div class="divider mt-6">Atau</div>

        <div class="text-center mt-2">
            <p class="text-sm">Belum punya akun? <a href="register.php" class="text-primary hover:underline font-semibold">Daftar sekarang</a></p>
        </div>
    </div>
</div>

</body>
</html>
