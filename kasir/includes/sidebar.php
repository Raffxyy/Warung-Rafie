<?php
// kasir/includes/sidebar.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Kasir -->
<aside class="w-64 bg-slate-900 text-white hidden md:flex flex-col min-h-screen fixed left-0 top-0 bottom-0 z-50">
    <div class="p-6 flex items-center gap-3 border-b border-gray-800">
        <div class="w-10 h-10 bg-secondary rounded-lg flex items-center justify-center font-bold text-xl shadow-lg text-white">K</div>
        <div>
            <h2 class="font-bold text-lg leading-tight">Warung Rafie</h2>
            <p class="text-xs text-secondary font-medium">Kasir Panel</p>
        </div>
    </div>
    
    <div class="flex-grow py-6 px-4 overflow-y-auto">
        <ul class="space-y-1">
            <li>
                <a href="/kasir/index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage == 'index.php' ? 'bg-secondary text-white font-medium shadow-md shadow-secondary/20' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                    Dashboard
                </a>
            </li>
            
            <li class="pt-4 pb-2">
                <p class="px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">Transaksi</p>
            </li>
            
            <li>
                <a href="/kasir/pos.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage == 'pos.php' ? 'bg-secondary text-white font-medium shadow-md shadow-secondary/20' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                    Point of Sale (POS)
                </a>
            </li>
            <li>
                <a href="/kasir/riwayat.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition <?= $currentPage == 'riwayat.php' ? 'bg-secondary text-white font-medium shadow-md shadow-secondary/20' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                    Riwayat Penjualan
                </a>
            </li>
        </ul>
    </div>
    
    <div class="p-4 border-t border-gray-800">
        <a href="/logout.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-error hover:bg-error/10 transition font-medium">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
            Logout
        </a>
    </div>
</aside>
