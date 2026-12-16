(() => {
    const form = document.querySelector('[data-promo-editor]');
    const cards = [...document.querySelectorAll('[data-promo-card-preview] .home-promo-card, [data-promo-latest-preview] .home-promo-card')];
    if (!form || !cards.length) return;
    const mode = form.elements.namedItem('card_background_mode');
    const color = form.elements.namedItem('card_background_color');
    const picker = form.querySelector('[data-promo-color-picker]');
    const photoGroup = form.querySelector('[data-promo-photo]');
    const fileInput = form.elements.namedItem('card_background_key');
    const remove = form.elements.namedItem('remove_card_background_key');
    const status = document.querySelector('[data-promo-preview-status]');
    const validColor = value => /^#[0-9a-f]{6}$/i.test(value.trim());
    const ink = value => {
        const channels = value.slice(1).match(/../g).map(hex => {
            const v = parseInt(hex, 16) / 255;
            return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
        });
        return channels[0] * .2126 + channels[1] * .7152 + channels[2] * .0722 > .179 ? '#000000' : '#ffffff';
    };
    const formatDate = value => {
        if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) return null;
        const [year, month, day] = value.slice(0, 10).split('-').map(Number);
        return `${day} ${['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][month - 1]} ${year}`;
    };
    let draftUrl = null;
    let selection = 0;
    let failedSource = null;
    const update = () => {
        const selectedMode = mode.value;
        form.querySelector('[data-promo-color]').hidden = selectedMode !== 'color';
        photoGroup.hidden = selectedMode !== 'photo';
        fileInput.disabled = selectedMode !== 'photo';
        if (remove) remove.disabled = selectedMode !== 'photo';
        let note = 'Pratinjau menggunakan gradien merah hitam.';
        cards.forEach(card => {
            const image = card.querySelector('.promo-card-photo');
            card.dataset.background = 'auto';
            card.style.removeProperty('--promo-background');
            card.style.removeProperty('--promo-ink');
            image.hidden = true;
            if (selectedMode === 'color') {
                if (validColor(color.value)) {
                    card.dataset.background = 'color';
                    card.style.setProperty('--promo-background', color.value.trim());
                    card.style.setProperty('--promo-ink', ink(color.value.trim()));
                    note = 'Pratinjau menggunakan warna pilihan. Warna teks disesuaikan otomatis.';
                } else note = 'Warna belum sesuai; kartu menggunakan gradien merah hitam.';
            }
            if (selectedMode === 'photo') {
                const source = fileInput.files.length ? draftUrl : (remove?.checked ? null : photoGroup.dataset.savedPhoto);
                if (source && source !== failedSource) {
                    card.dataset.background = 'photo';
                    image.hidden = false;
                    if (image.getAttribute('src') !== source) image.src = source;
                    note = 'Pratinjau menggunakan foto dengan lapisan gelap agar teks terbaca.';
                } else note = 'Foto belum tersedia; kartu menggunakan gradien merah hitam.';
            }
            card.querySelector('h2, h3').textContent = form.elements.namedItem('title').value.trim() || 'Judul promo';
            const summary = card.querySelector('.latest-promo-summary');
            if (summary) summary.textContent = form.elements.namedItem('description').value;
            const start = formatDate(form.elements.namedItem('starts_at').value);
            const end = formatDate(form.elements.namedItem('ends_at').value);
            card.querySelector('.offer-period, .latest-promo-period').textContent = start && end ? (start === end ? start : `${start} – ${end}`) : 'Periode promo';
        });
        status.textContent = `${note} Perubahan diterapkan setelah disimpan.`;
    };
    picker.addEventListener('input', () => { color.value = picker.value; update(); });
    color.addEventListener('input', () => { if (validColor(color.value)) picker.value = color.value.trim(); });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    fileInput.addEventListener('change', async () => {
        const current = ++selection;
        if (draftUrl) URL.revokeObjectURL(draftUrl);
        draftUrl = null;
        failedSource = null;
        update();
        const file = fileInput.files[0];
        if (!file || file.size > 3 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;
        try {
            const bitmap = await createImageBitmap(file);
            const valid = bitmap.width >= Number(fileInput.dataset.minWidth) && bitmap.height >= Number(fileInput.dataset.minHeight) && bitmap.width * bitmap.height <= 40000000;
            bitmap.close();
            if (current !== selection || !valid) return;
            draftUrl = URL.createObjectURL(file);
            update();
        } catch { /* The existing image field reports file validation errors. */ }
    });
    cards.forEach(card => {
        const image = card.querySelector('.promo-card-photo');
        image.addEventListener('error', () => { failedSource = image.getAttribute('src'); update(); });
        if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) failedSource = image.getAttribute('src');
    });
    window.addEventListener('pagehide', () => { if (draftUrl) URL.revokeObjectURL(draftUrl); });
    update();
})();
