for (const form of document.querySelectorAll('[data-vendor-form]')) {
    const progress = form.querySelector('[data-vendor-progress]');

    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        form.setAttribute('aria-busy', 'true');
        if (progress) progress.hidden = false;
    });

    window.addEventListener('pageshow', () => {
        form.removeAttribute('aria-busy');
        if (progress) progress.hidden = true;
    });
}

for (const item of document.querySelectorAll('[data-vendor-file]')) {
    const input = item.querySelector('input[type=file]');
    const label = item.querySelector('[data-file-name]');
    const preview = item.querySelector('[data-file-preview]');
    let previewUrl;

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = undefined;
        preview.hidden = true;
        preview.removeAttribute('src');
        input.setCustomValidity('');
        label.hidden = true;

        const file = input.files[0];
        if (!file) return;

        const tooLarge = file.size === 0 || file.size > Number(input.dataset.fileMax);
        if (tooLarge) input.setCustomValidity('Ukuran berkas melebihi batas atau berkas kosong.');
        label.textContent = tooLarge ? 'Berkas kosong atau terlalu besar. Pilih berkas lain.' : file.name;
        label.hidden = false;

        if (!tooLarge && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        }
    });
}

if (navigator.clipboard) {
    const copyStatus = document.querySelector('[data-copy-status]');
    for (const button of document.querySelectorAll('[data-copy-id]')) {
        button.hidden = false;
        button.addEventListener('click', async () => {
            const value = document.getElementById(button.dataset.copyId).textContent.trim();
            try {
                await navigator.clipboard.writeText(value);
                copyStatus.textContent = 'Berhasil disalin.';
            } catch {
                copyStatus.textContent = 'Pilih teks untuk menyalin secara manual.';
            }
            copyStatus.hidden = false;
        });
    }
}
