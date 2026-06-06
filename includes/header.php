<?php
// includes/header.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Get Cart Count
$cartCount = 0;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT COUNT(id) as total FROM cart WHERE user_id = ?");
    $stmt->execute([getCurrentUserId()]);
    $result = $stmt->fetch();
    $cartCount = $result['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warung Rafie - Belanja Kebutuhan Harian</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind & DaisyUI -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.7.2/dist/full.min.css" rel="stylesheet" type="text/css" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/assets/css/style.css">
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2563EB',
                        secondary: '#10B981',
                        accent: '#F59E0B',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            },
            daisyui: {
                themes: ["light"],
            }
        }
    </script>
</head>
<body class="bg-slate-50 flex flex-col min-h-screen">

<!-- Navbar -->
<div class="navbar bg-base-100 shadow-sm sticky top-0 z-40 px-4 md:px-8 lg:px-16">
    <div class="navbar-start">
        <div class="dropdown">
            <div tabindex="0" role="button" class="btn btn-ghost lg:hidden">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h8m-8 6h16" /></svg>
            </div>
            <ul tabindex="0" class="menu menu-sm dropdown-content mt-3 z-[1] p-2 shadow bg-base-100 rounded-box w-52 font-medium">
                <li><a href="/">Beranda</a></li>
                <li><a href="/products.php">Produk</a></li>
                <li><a href="/toko.php">Info Toko</a></li>
                <?php if(isLoggedIn()): ?>
                    <li><a href="/orders.php">Pesanan Saya</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <a href="/" class="btn btn-ghost text-xl md:text-2xl font-bold text-primary flex items-center gap-2">
            <svg class="w-8 h-8 text-primary" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"></path></svg>
            Warung Rafie
        </a>
    </div>
    <div class="navbar-center hidden lg:flex">
        <ul class="menu menu-horizontal px-1 font-medium text-base">
            <li><a href="/" class="hover:text-primary">Beranda</a></li>
            <li><a href="/products.php" class="hover:text-primary">Produk</a></li>
            <li><a href="/toko.php" class="hover:text-primary">Info Toko</a></li>
            <?php if(isLoggedIn() && isUser()): ?>
                <li><a href="/orders.php" class="hover:text-primary">Pesanan Saya</a></li>
            <?php endif; ?>
        </ul>
    </div>
    <div class="navbar-end gap-2">
        <!-- Search -->
        <div class="hidden md:block form-control">
            <form action="/products.php" method="GET">
                <input type="text" name="q" placeholder="Cari produk..." class="input input-bordered input-sm w-24 md:w-auto rounded-full focus:input-primary" />
            </form>
        </div>

        <!-- Cart Dropdown -->
        <?php if(isLoggedIn() && isUser()): ?>
        <div class="dropdown dropdown-end">
            <div tabindex="0" role="button" class="btn btn-ghost btn-circle">
                <div class="indicator">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    <span id="cart-badge" class="badge badge-sm badge-primary indicator-item <?= $cartCount > 0 ? '' : 'hidden' ?>"><?= $cartCount ?></span>
                </div>
            </div>
            <div tabindex="0" class="mt-3 z-[1] card card-compact dropdown-content w-52 bg-base-100 shadow-xl border border-gray-100">
                <div class="card-body">
                    <span class="font-bold text-lg"><span id="cart-count-text"><?= $cartCount ?></span> Items</span>
                    <div class="card-actions">
                        <a href="/cart.php" class="btn btn-primary btn-block text-white btn-sm">Lihat Keranjang</a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- User Menu -->
        <?php if(isLoggedIn()): ?>
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle">
                    <div class="w-10 h-10 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold text-lg">
                        <?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?>
                    </div>
                </div>
                <ul tabindex="0" class="menu menu-sm dropdown-content mt-3 z-[1] p-2 shadow bg-base-100 border border-gray-100 rounded-box w-52 font-medium">
                    <li class="menu-title text-gray-500">
                        <span>Halo, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
                    </li>
                    <?php if(isAdmin()): ?>
                        <li><a href="/admin/index.php" class="text-primary"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg> Dashboard Admin</a></li>
                    <?php else: ?>
                        <li><a href="/profile.php"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg> Profil Saya</a></li>
                        <li><a href="/orders.php"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg> Pesanan Saya</a></li>
                        <li><a href="/cart.php"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg> Keranjang</a></li>
                    <?php endif; ?>
                    <div class="divider my-0"></div>
                    <li><a href="/logout.php" class="text-error"><svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg> Logout</a></li>
                </ul>
            </div>
        <?php else: ?>
            <a href="/login.php" class="btn btn-ghost font-medium">Masuk</a>
            <a href="/register.php" class="btn btn-primary text-white btn-sm md:btn-md">Daftar</a>
        <?php endif; ?>
    </div>
</div>

<!-- Main Content wrapper -->
<main class="flex-grow">

<?php
// Cek Jam Operasional — baca langsung dari DB, bypass session cache
$jamBuka     = getSetting($pdo, 'jam_buka', '05:30');
$jamTutup    = getSetting($pdo, 'jam_tutup', '21:00');
$currentTime = date('H:i');
// Toko buka: currentTime >= jam_buka DAN currentTime < jam_tutup (tutup tepat di jam tutup)
$isTokoBuka  = ($currentTime >= $jamBuka && $currentTime < $jamTutup);

// Cek halaman saat ini
$currentPageFile = basename($_SERVER['PHP_SELF']);
$excludedPages = ['login.php', 'register.php'];

// Jika toko tutup, yang akses bukan admin/kasir, dan bukan sedang di halaman login/register
if (!$isTokoBuka && (!isLoggedIn() || (isLoggedIn() && isUser())) && !in_array($currentPageFile, $excludedPages)):
?>
    <!-- Pop-up Toko Tutup (Tidak bisa di-skip) -->
    <div class="fixed inset-0 z-[100] bg-black/60 flex items-center justify-center p-4 backdrop-blur-sm">
        <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full text-center transform transition-all">
            <div class="text-7xl mb-4 animate-bounce">🏪💤</div>
            <h3 class="font-bold text-3xl text-gray-900 mb-3">Warung Sedang Tutup</h3>
            <p class="text-gray-600 mb-6 text-lg">Jam operasional kami adalah <br><span class="font-bold text-primary text-2xl inline-block mt-2"><?= $jamBuka ?> - <?= $jamTutup ?> WIB</span></p>
            <div class="bg-blue-50 text-blue-800 p-4 rounded-xl text-sm font-medium mb-4">
                Silakan kembali lagi nanti untuk berbelanja kebutuhan harian Anda. Terima kasih!
            </div>
            
            <?php if(isLoggedIn()): ?>
                <a href="/logout.php" class="text-xs text-gray-400 hover:text-error transition underline">Keluar (Logout)</a>
            <?php else: ?>
                <a href="/login.php" class="text-xs text-gray-400 hover:text-primary transition underline">Login Karyawan / Admin</a>
            <?php endif; ?>
        </div>
    </div>
    <style>
        body { overflow: hidden !important; }
    </style>
<?php endif; ?>
