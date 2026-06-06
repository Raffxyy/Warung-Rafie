<?php
// includes/footer.php
?>
</main>

<footer class="footer p-10 bg-white text-base-content border-t border-gray-200 mt-12">
    <aside>
        <div class="flex items-center gap-2 mb-2">
            <svg class="w-8 h-8 text-primary" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"></path></svg>
            <span class="text-2xl font-bold text-primary">Warung Rafie</span>
        </div>
        <p class="text-gray-500 font-medium">Belanja Kebutuhan Harian Mudah & Cepat.<br/>© <?= date('Y') ?> Warung Rafie. All rights reserved.</p>
    </aside> 
    <nav>
        <h6 class="footer-title text-gray-900">Layanan</h6> 
        <a href="/products.php" class="link link-hover text-gray-500 font-medium">Semua Produk</a>
        <a href="/products.php?kategori=sembako" class="link link-hover text-gray-500 font-medium">Sembako</a>
        <a href="/products.php?kategori=minuman" class="link link-hover text-gray-500 font-medium">Minuman</a>
        <a href="/products.php?kategori=cemilan" class="link link-hover text-gray-500 font-medium">Cemilan</a>
    </nav> 
    <nav>
        <h6 class="footer-title text-gray-900">Bantuan</h6> 
        <a href="/page.php?slug=tentang-kami" class="link link-hover text-gray-500 font-medium">Tentang Kami</a>
        <a href="/page.php?slug=cara-belanja" class="link link-hover text-gray-500 font-medium">Cara Belanja</a>
        <a href="/page.php?slug=pengiriman" class="link link-hover text-gray-500 font-medium">Pengiriman</a>
        <a href="/page.php?slug=faq" class="link link-hover text-gray-500 font-medium">FAQ</a>
    </nav> 
    <nav>
        <h6 class="footer-title text-gray-900">Legal</h6> 
        <a href="/page.php?slug=syarat-ketentuan" class="link link-hover text-gray-500 font-medium">Syarat & Ketentuan</a>
        <a href="/page.php?slug=kebijakan-privasi" class="link link-hover text-gray-500 font-medium">Kebijakan Privasi</a>
    </nav>
</footer>

<!-- Toast Container -->
<div id="toast-container" class="toast toast-top toast-end z-50"></div>

<!-- Custom Confirm Modal -->
<dialog id="custom-confirm-modal" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box bg-white">
        <h3 class="font-bold text-lg text-gray-900" id="confirm-title">Konfirmasi</h3>
        <p class="py-4 text-gray-600" id="confirm-message">Apakah Anda yakin?</p>
        <div class="modal-action">
            <form method="dialog" class="flex gap-2 w-full justify-end">
                <button class="btn btn-ghost" id="confirm-btn-cancel">Batal</button>
                <button class="btn btn-primary text-white" id="confirm-btn-yes">Ya, Lanjutkan</button>
            </form>
        </div>
    </div>
    <form method="dialog" class="modal-backdrop">
        <button>close</button>
    </form>
</dialog>

<!-- Scripts -->
<script src="/assets/js/app.js"></script>

</body>
</html>
