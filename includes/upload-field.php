<?php
/**
 * includes/upload-field.php
 * Komponen UI upload gambar modern yang bisa di-include di mana saja.
 *
 * Cara pakai:
 *   <?php include __DIR__ . '/includes/upload-field.php';
 *         renderUploadField([...options...]); ?>
 *
 * Options:
 *   name        => nama input (default: 'gambar')
 *   id          => id input + preview (default: auto dari name)
 *   label       => teks label (default: 'Upload Gambar')
 *   hint        => teks keterangan (default: ...)
 *   current_img => URL gambar yang sudah ada (untuk edit)
 *   required    => bool (default: false)
 *   accept      => string accept (default: 'image/jpeg,image/png,image/webp')
 */
function renderUploadField(array $opts = []): void
{
    $name       = $opts['name']        ?? 'gambar';
    $id         = $opts['id']          ?? 'upload_' . $name;
    $label      = $opts['label']       ?? 'Upload Gambar';
    $hint       = $opts['hint']        ?? 'JPG, PNG, WEBP · Maks 2 MB · Gambar >500 KB dikompres otomatis';
    $currentImg = $opts['current_img'] ?? '';
    $required   = $opts['required']    ?? false;
    $accept     = $opts['accept']      ?? 'image/jpeg,image/jpg,image/png,image/webp,.jpg,.jpeg,.png,.webp';
    $previewId  = $id . '_preview';
    $reqAttr    = $required && empty($currentImg) ? 'required' : '';
    ?>
    <div class="upload-wrapper space-y-2">
        <label class="label pb-0">
            <span class="label-text font-semibold text-sm"><?= htmlspecialchars($label) ?></span>
        </label>

        <!-- Drop zone / tombol pilih file -->
        <label for="<?= $id ?>"
               class="flex flex-col items-center justify-center w-full border-2 border-dashed border-gray-300
                      rounded-2xl cursor-pointer bg-gray-50 hover:bg-blue-50 hover:border-primary
                      transition-all duration-200 p-5 text-center group">

            <!-- Ikon upload -->
            <svg xmlns="http://www.w3.org/2000/svg"
                 class="h-10 w-10 text-gray-400 group-hover:text-primary transition mb-2"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>

            <span class="upload-label-text text-sm text-gray-500 group-hover:text-primary font-medium">
                Klik atau seret gambar ke sini
            </span>
            <span class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($hint) ?></span>

            <input type="file"
                   id="<?= $id ?>"
                   name="<?= $name ?>"
                   accept="<?= $accept ?>"
                   class="hidden"
                   data-preview="<?= $previewId ?>"
                   onchange="handleUploadPreview(this)"
                   <?= $reqAttr ?>>
        </label>

        <!-- Pesan error -->
        <p class="upload-error hidden text-xs text-red-500 font-medium px-1"></p>

        <!-- Info kompres -->
        <p class="upload-info hidden text-xs text-blue-500 font-medium px-1"></p>

        <!-- Preview gambar -->
        <?php if ($currentImg): ?>
        <div class="relative group/prev inline-block mt-2">
            <img id="<?= $previewId ?>"
                 src="<?= htmlspecialchars($currentImg) ?>"
                 class="h-32 w-auto rounded-xl object-cover border border-gray-200 shadow-sm"
                 alt="Preview">
            <span class="absolute top-1 right-1 bg-black/50 text-white text-[10px] px-1.5 py-0.5 rounded-full">
                Saat ini
            </span>
        </div>
        <?php else: ?>
        <img id="<?= $previewId ?>"
             src=""
             class="hidden h-32 w-auto rounded-xl object-cover border border-gray-200 shadow-sm mt-2"
             alt="Preview">
        <?php endif; ?>
    </div>

    <?php if (!defined('UPLOAD_PREVIEW_JS_LOADED')): ?>
    <?php define('UPLOAD_PREVIEW_JS_LOADED', true); ?>
    <script src="/assets/js/upload-preview.js"></script>
    <?php endif; ?>
    <?php
}
