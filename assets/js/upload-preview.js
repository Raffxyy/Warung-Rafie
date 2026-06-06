/**
 * assets/js/upload-preview.js
 * Upload preview + validasi sisi klien (format, ukuran maks 2MB)
 * Cara pakai:
 *   <input type="file" data-preview="prevId" data-upload-input onchange="handleUploadPreview(this)">
 *   <img id="prevId" ...>
 *   <script src="/assets/js/upload-preview.js"></script>
 */

const UPLOAD_MAX_BYTES  = 2 * 1024 * 1024;   // 2 MB
const UPLOAD_WARN_BYTES = 500 * 1024;         // 500 KB
const UPLOAD_ALLOWED    = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

/**
 * Dipanggil dari onchange input[type=file].
 * Atribut data-preview="<id-elemen-img>" pada input.
 */
function handleUploadPreview(input) {
    const file      = input.files[0];
    const previewId = input.dataset.preview;
    const preview   = previewId ? document.getElementById(previewId) : null;
    const errEl     = input.closest('.upload-wrapper')?.querySelector('.upload-error');
    const infoEl    = input.closest('.upload-wrapper')?.querySelector('.upload-info');

    // Reset
    if (errEl)  { errEl.textContent = ''; errEl.classList.add('hidden'); }
    if (infoEl) { infoEl.textContent = ''; infoEl.classList.add('hidden'); }
    if (!file) return;

    // Validasi format
    if (!UPLOAD_ALLOWED.includes(file.type.toLowerCase())) {
        showUploadError(input, errEl, '❌ Format tidak didukung. Gunakan JPG, PNG, atau WEBP.');
        input.value = '';
        return;
    }

    // Validasi ukuran maks 2 MB
    if (file.size > UPLOAD_MAX_BYTES) {
        showUploadError(input, errEl, '❌ Ukuran gambar maksimal 2 MB.');
        input.value = '';
        return;
    }

    // Info: akan dikompres jika > 500 KB
    if (infoEl && file.size > UPLOAD_WARN_BYTES) {
        infoEl.textContent = '🗜️ Gambar > 500 KB — akan dikompres otomatis oleh server.';
        infoEl.classList.remove('hidden');
    }

    // Preview
    if (preview) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
            // Animasi fade-in
            preview.style.opacity = '0';
            requestAnimationFrame(() => {
                preview.style.transition = 'opacity 0.3s ease';
                preview.style.opacity    = '1';
            });
        };
        reader.readAsDataURL(file);
    }

    // Label tombol: tampilkan nama file
    const label = input.closest('.upload-wrapper')?.querySelector('.upload-label-text');
    if (label) {
        label.textContent = file.name + ' (' + formatFileSize(file.size) + ')';
    }
}

function showUploadError(input, errEl, msg) {
    if (errEl) {
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
    } else {
        alert(msg);
    }
    // Shake animation pada input wrapper
    const wrapper = input.closest('.upload-wrapper');
    if (wrapper) {
        wrapper.classList.add('animate-shake');
        setTimeout(() => wrapper.classList.remove('animate-shake'), 600);
    }
}

function formatFileSize(bytes) {
    if (bytes < 1024)        return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

// Inject shake animation CSS once
(function injectShakeCSS() {
    if (document.getElementById('uploadShakeStyle')) return;
    const style = document.createElement('style');
    style.id = 'uploadShakeStyle';
    style.textContent = `
        @keyframes shake {
            0%,100% { transform: translateX(0); }
            20%      { transform: translateX(-6px); }
            40%      { transform: translateX(6px); }
            60%      { transform: translateX(-4px); }
            80%      { transform: translateX(4px); }
        }
        .animate-shake { animation: shake 0.5s ease; }
    `;
    document.head.appendChild(style);
})();
