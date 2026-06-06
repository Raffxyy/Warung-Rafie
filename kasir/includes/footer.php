<?php
// kasir/includes/footer.php
?>
    </main>
</div>

<!-- Toast Container -->
<div id="toast-container" class="toast toast-top toast-end z-50"></div>

<!-- Scripts -->
<script>
// Mobile Sidebar Toggle (if needed)
const btnToggle = document.querySelector('.btn-square.btn-ghost');
if (btnToggle) {
    btnToggle.addEventListener('click', () => {
        const sidebar = document.querySelector('aside');
        if (sidebar) {
            sidebar.classList.toggle('hidden');
        }
    });
}

// Toast System
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) return;
    
    let alertClass = type === 'success' ? 'alert-success' : 'alert-error';
    const toastHTML = `
        <div class="alert ${alertClass} shadow-lg mb-2 animate-bounce text-white font-medium">
            <span>${message}</span>
        </div>
    `;
    toastContainer.insertAdjacentHTML('beforeend', toastHTML);
    const newToast = toastContainer.lastElementChild;
    setTimeout(() => {
        newToast.style.opacity = '0';
        newToast.style.transition = 'opacity 0.5s ease';
        setTimeout(() => newToast.remove(), 500);
    }, 3000);
}
</script>

</body>
</html>
