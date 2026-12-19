// Judul Bagian: preview mengikuti ketikan tanpa memuat ulang, dan bisa berpindah halaman.
(() => {
    const form = document.querySelector('[data-section-titles-editor]');
    const preview = document.querySelector('[data-home-preview]');
    if (!form || !preview) return;
    const frame = preview.querySelector('iframe');
    const page = preview.querySelector('[data-section-title-page]');
    const status = preview.querySelector('[data-preview-status]');
    const fields = () => [...form.querySelectorAll('[data-default]')];
    let edited = false;
    const apply = () => {
        const doc = frame.contentDocument;
        if (!doc) return;
        for (const input of fields()) {
            const text = input.value.replace(/\s+/g, ' ').trim() || input.dataset.default;
            doc.querySelectorAll(`[data-section-title="${input.name}"]`).forEach(node => {
                // Keep icons such as the arrow after "Lihat Semua Promo".
                const textNode = [...node.childNodes].find(child => child.nodeType === Node.TEXT_NODE && child.textContent.trim());
                if (textNode) textNode.textContent = textNode.textContent.replace(textNode.textContent.trim(), text);
                else node.textContent = text;
            });
        }
        if (edited) status.textContent = 'Draf';
    };
    form.addEventListener('input', () => { edited = true; apply(); });
    frame.addEventListener('load', () => {
        apply();
        // Point the preview at the field being edited once the switched page has loaded.
        const active = document.activeElement;
        if (active && form.contains(active) && active.dataset.default !== undefined) { active.blur(); active.focus({preventScroll: true}); }
    });
    page?.addEventListener('change', () => {
        status.textContent = 'Memuat…';
        frame.removeAttribute('srcdoc');
        frame.src = page.value;
        const link = preview.querySelector('[data-preview-frontend-link]');
        if (link) link.href = page.selectedOptions[0].dataset.frontend;
    });
    // Opening a field from another preview shows the page where that title lives.
    const jump = field => {
        const key = field?.name || '';
        const target = key.startsWith('promo_') && key !== 'promo_products' ? 'Promo' : key.startsWith('services_') ? 'Layanan' : 'Beranda';
        const option = [...(page?.options || [])].find(option => option.textContent === target);
        if (option && page.value !== option.value) { page.value = option.value; page.dispatchEvent(new Event('change')); }
    };
    form.addEventListener('focusin', event => jump(event.target));
})();
