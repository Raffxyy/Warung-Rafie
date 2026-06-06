<?php
// admin/includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Mobile Sidebar Overlay -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside id="adminSidebar"
       class="fixed left-0 top-0 bottom-0 w-64 bg-gray-900 text-white z-50 flex flex-col min-h-screen
              transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">

    <!-- Logo -->
    <div class="p-5 flex items-center gap-3 border-b border-gray-700 shrink-0">
        <div class="w-10 h-10 bg-primary rounded-xl flex items-center justify-center font-bold text-xl shadow-lg">W</div>
        <div>
            <h2 class="font-bold text-base leading-tight">Warung Rafie</h2>
            <p class="text-xs text-gray-400">Admin Panel</p>
        </div>
        <!-- Close button mobile -->
        <button onclick="closeSidebar()" class="ml-auto md:hidden text-gray-400 hover:text-white p-1 rounded-lg">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Nav Menu -->
    <nav class="flex-grow py-4 px-3 overflow-y-auto">
        <ul class="space-y-0.5">

            <!-- Dashboard -->
            <li>
                <a href="/admin/index.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= $currentPage == 'index.php' ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                    Dashboard
                </a>
            </li>

            <!-- Section Label -->
            <li class="pt-4 pb-1 px-3">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">E-Commerce</p>
            </li>

            <!-- Pesanan -->
            <li>
                <a href="/admin/orders.php"
                   id="navPesanan"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'order') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span class="flex-1">Pesanan</span>
                    <!-- Badge notifikasi pesanan baru -->
                    <span id="orderBadge"
                          class="hidden bg-red-500 text-white text-xs font-bold rounded-full min-w-[20px] h-5 px-1.5 flex items-center justify-center animate-pulse">
                        0
                    </span>
                </a>
            </li>

            <!-- Produk -->
            <li>
                <a href="/admin/products.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'product') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    Produk
                </a>
            </li>

            <!-- Kategori -->
            <li>
                <a href="/admin/categories.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'categor') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                    Kategori
                </a>
            </li>

            <!-- Diskon -->
            <li>
                <a href="/admin/discounts.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'discount') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Diskon
                </a>
            </li>

            <!-- Laporan -->
            <li>
                <a href="/admin/reports.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'report') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    Laporan
                </a>
            </li>

            <!-- Section Label -->
            <li class="pt-4 pb-1 px-3">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-widest">Sistem</p>
            </li>

            <!-- Ongkir -->
            <li>
                <a href="/admin/shipping.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'shipping') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                    </svg>
                    Ongkir
                </a>
            </li>

            <!-- Kelola Poin -->
            <li>
                <a href="/admin/loyalty.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'loyalty') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    Kelola Poin
                </a>
            </li>

            <!-- Pelanggan -->
            <li>
                <a href="/admin/users.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= strpos($currentPage, 'user') !== false ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    Pelanggan
                </a>
            </li>

            <!-- Pengaturan Toko -->
            <li>
                <a href="/admin/settings.php"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition text-sm font-medium
                          <?= (strpos($currentPage, 'settings') !== false || strpos($currentPage, 'content') !== false) ? 'bg-primary text-white shadow-md' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>"
                   onclick="closeSidebar()">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Pengaturan Toko
                </a>
            </li>

        </ul>
    </nav>

    <!-- Logout -->
    <div class="p-3 border-t border-gray-700 shrink-0">
        <a href="/logout.php"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-red-400 hover:bg-red-500/10 hover:text-red-300 transition text-sm font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            </svg>
            Logout
        </a>
    </div>
</aside>

<!-- Main Content Wrapper -->
<div class="flex-1 md:ml-64 flex flex-col min-h-screen w-full min-w-0">
    <!-- Top Header -->
    <header class="bg-white shadow-sm border-b border-gray-100 sticky top-0 z-40 h-16 flex items-center justify-between px-4 sm:px-6">
        <div class="flex items-center gap-3">
            <!-- Hamburger Button -->
            <button id="sidebarToggle" onclick="toggleSidebar()"
                    class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl hover:bg-gray-100 text-gray-600 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <h1 class="text-lg font-bold text-gray-800">Admin Panel</h1>
        </div>

        <div class="flex items-center gap-2">
            <a href="/" target="_blank"
               class="hidden sm:flex btn btn-sm btn-outline btn-primary items-center gap-1 text-sm font-medium">
                Lihat Web
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
            </a>

            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle">
                    <div class="w-9 h-9 rounded-full bg-primary/10 flex items-center justify-center text-primary font-bold">
                        <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
                    </div>
                </div>
                <ul tabindex="0" class="mt-3 z-[1] p-2 shadow menu menu-sm dropdown-content bg-base-100 rounded-box w-52 border border-gray-100">
                    <li class="menu-title text-gray-500"><span><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></span></li>
                    <li><a href="/logout.php" class="text-error">Logout</a></li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-grow p-4 sm:p-6 lg:p-8 min-w-0">

<script>
function toggleSidebar() {
    const sidebar  = document.getElementById('adminSidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const isOpen   = !sidebar.classList.contains('-translate-x-full');
    if (isOpen) {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
    } else {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
    }
}
function closeSidebar() {
    const sidebar = document.getElementById('adminSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
}
// Close sidebar on ESC
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });

// ====== Notifikasi Pesanan Baru (Polling setiap 15 detik) ======
(function initOrderPolling() {
    const badge    = document.getElementById('orderBadge');
    const isOnOrderPage = window.location.pathname.includes('/admin/orders');
    if (!badge) return;

    // Waktu load halaman = patokan awal
    let lastCheckTime = Math.floor(Date.now() / 1000);
    let notifShown    = false;

    function checkNewOrders() {
        fetch(`/api/admin-new-orders.php?since=${lastCheckTime}`)
            .then(r => r.json())
            .then(data => {
                const count = data.count || 0;
                lastCheckTime = data.time || Math.floor(Date.now() / 1000);

                if (count > 0 && !isOnOrderPage) {
                    // Tampilkan badge
                    badge.textContent = count;
                    badge.classList.remove('hidden');

                    // Toast notifikasi (sekali saja)
                    if (!notifShown) {
                        notifShown = true;
                        showOrderToast(count, data.preview || []);
                    }
                } else if (count === 0) {
                    badge.classList.add('hidden');
                    notifShown = false;
                }
            })
            .catch(() => {}); // Diam jika gagal
    }

    // Jika di halaman order, reset badge
    if (isOnOrderPage) {
        badge.classList.add('hidden');
    } else {
        // Cek awal setelah 3 detik, lalu setiap 15 detik
        setTimeout(checkNewOrders, 3000);
        setInterval(checkNewOrders, 15000);
    }

    function showOrderToast(count, preview) {
        // Buat toast container jika belum ada
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'fixed bottom-4 right-4 z-[9999] space-y-2';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = 'bg-white border border-gray-200 rounded-2xl shadow-2xl p-4 max-w-xs w-full transform transition-all duration-300 translate-y-4 opacity-0';
        
        const previewHTML = preview.slice(0,3).map(o => 
            `<div class="flex justify-between text-xs text-gray-600 py-1 border-b border-gray-50">
                <span>#ORD-${String(o.id).padStart(5,'0')} · ${o.nama_user || 'Tamu'}</span>
            </div>`
        ).join('');

        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center text-xl shrink-0">🛍️</div>
                <div class="flex-1">
                    <p class="font-bold text-gray-900 text-sm">${count} Pesanan Baru!</p>
                    <p class="text-xs text-gray-500 mb-2">Menunggu verifikasi pembayaran</p>
                    ${previewHTML}
                    <a href="/admin/orders.php" class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">
                        Lihat Semua Pesanan →
                    </a>
                </div>
                <button onclick="this.closest('[id]').remove()" class="text-gray-400 hover:text-gray-600 text-lg leading-none">×</button>
            </div>`;
        
        container.appendChild(toast);
        // Animate in
        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-4', 'opacity-0');
        });
        // Auto dismiss setelah 10 detik
        setTimeout(() => {
            toast.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 10000);
    }
})();
</script>
