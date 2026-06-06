// assets/js/app.js

document.addEventListener('DOMContentLoaded', function() {
    // Mobile menu toggle logic if needed
    
    // Setup format Rupiah for dynamic elements
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    });
});

// Toast Notification
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    let alertClass = 'alert-info';
    let icon = '';
    
    if (type === 'success') {
        alertClass = 'alert-success';
        icon = '<svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';
    } else if (type === 'error') {
        alertClass = 'alert-error';
        icon = '<svg xmlns="http://www.w3.org/2000/svg" class="stroke-current flex-shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>';
    }
    
    const toastHTML = `
        <div class="alert ${alertClass} shadow-lg mb-2 animate-bounce">
            <div>
                ${icon}
                <span>${message}</span>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHTML);
    
    // Remove toast after 3 seconds
    const newToast = toastContainer.lastElementChild;
    setTimeout(() => {
        newToast.style.opacity = '0';
        newToast.style.transition = 'opacity 0.5s ease';
        setTimeout(() => newToast.remove(), 500);
    }, 3000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast toast-top toast-end z-50';
    document.body.appendChild(container);
    return container;
}

// Add to Cart via AJAX
function addToCart(productId, quantity = 1) {
    fetch('/api/cart-add.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&jumlah=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            showToast('Berhasil ditambahkan ke keranjang!', 'success');
            // Update cart badge if exists
            const cartBadge = document.getElementById('cart-badge');
            if (cartBadge) {
                cartBadge.innerText = data.cart_count;
                cartBadge.classList.remove('hidden');
            }
            // Update cart count text in dropdown
            const cartText = document.getElementById('cart-count-text');
            if (cartText) {
                cartText.innerText = data.cart_count;
            }
        } else {
            showToast(data.message || 'Gagal menambahkan ke keranjang', 'error');
            if (data.redirect) {
                window.location.href = data.redirect;
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Terjadi kesalahan jaringan', 'error');
    });
}

// Custom Confirm Modal
function showConfirmModal(message, callback, title = 'Konfirmasi') {
    const modal = document.getElementById('custom-confirm-modal');
    if (!modal) {
        // Fallback to native confirm if modal not found
        if (confirm(message)) {
            callback();
        }
        return;
    }
    
    document.getElementById('confirm-title').innerText = title;
    document.getElementById('confirm-message').innerText = message;
    
    const btnYes = document.getElementById('confirm-btn-yes');
    
    // Remove old event listeners by cloning the button
    const newBtnYes = btnYes.cloneNode(true);
    btnYes.parentNode.replaceChild(newBtnYes, btnYes);
    
    newBtnYes.addEventListener('click', function(e) {
        e.preventDefault(); // Prevent form dialog submission immediately
        callback();
        modal.close();
    });
    
    modal.showModal();
}
