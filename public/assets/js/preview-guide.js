(() => {
    const panel = document.querySelector('[data-preview-edit-info]');
    if (!panel) return;
    const action = panel.querySelector('[data-preview-edit-action]');
    const announcement = document.querySelector('[data-preview-edit-announcement]');
    const frames = [...document.querySelectorAll('[data-home-preview] iframe')];
    let selected;
    let selectedNode;
    let returnFocus;
    let localInput;
    let noticeTimer;

    const read = node => {
        try { return JSON.parse(node.dataset.previewEdit); } catch { return null; }
    };
    const same = (a, b) => a && b && a.resource === b.resource && Number(a.id) === Number(b.id) && a.field === b.field;
    const inputs = () => [...document.querySelectorAll('form[data-edit-resource]')];
    const fieldFor = target => {
        const form = inputs().find(form => form.dataset.editResource === target.resource && Number(form.dataset.editId) === Number(target.id));
        return form ? [...form.elements].find(input => input.name === target.field && input.type !== 'hidden') : null;
    };
    const allTargets = () => [...frames.map(frame => frame.contentDocument).filter(Boolean), document]
        .flatMap(doc => [...doc.querySelectorAll('[data-preview-edit]')]);
    const select = (node, target) => {
        selectedNode?.classList.remove('preview-edit-selected');
        selectedNode = node;
        selected = target;
        node.classList.add('preview-edit-selected');
    };
    const close = restore => {
        panel.hidden = true;
        document.body.classList.remove('preview-edit-open');
        if (restore && returnFocus?.isConnected) returnFocus.focus({preventScroll: true});
    };
    const show = (node, target, input = null) => {
        if (!target) return;
        select(node, target);
        returnFocus = node;
        localInput = input || fieldFor(target);
        panel.querySelector('#preview-edit-title').textContent = target.title;
        panel.querySelector('#preview-edit-location').textContent = target.location;
        panel.querySelector('#preview-edit-description').textContent = target.description;
        panel.querySelector('[data-preview-edit-destination]').textContent = localInput
            ? 'Tombol berikut mengarahkan ke kolom edit di halaman ini.'
            : 'Editor bagian ini dibuka di panel samping. Halaman ini tetap terbuka dan preview diperbarui setelah disimpan.';
        if (localInput) action.href = '#edit-field=' + encodeURIComponent(target.field);
        else {
            const url = new URL(target.url, location.href);
            const frame = frames.find(frame => frame.contentDocument === node.ownerDocument);
            const category = frame?.closest('[data-home-preview]').querySelector('[data-preview-category]')?.value;
            if (category && ['homepage', 'kategori', 'produk', 'latar-produk'].includes(target.resource)) url.searchParams.set('preview_category', category);
            action.href = url.href;
        }
        action.removeAttribute('target'); action.removeAttribute('rel');
        panel.hidden = false;
        document.body.classList.add('preview-edit-open');
        panel.focus({preventScroll: true});
        if (matchMedia('(max-width: 600px)').matches) {
            const frame = frames.find(frame => frame.contentDocument === node.ownerDocument);
            const box = node.getBoundingClientRect();
            const frameBox = frame?.getBoundingClientRect();
            const scale = frame ? frameBox.width / parseFloat(frame.style.width || '740') : 1;
            const top = (frameBox?.top || 0) + box.top * scale;
            const bottom = top + box.height * scale;
            if (top < 80 || bottom > panel.getBoundingClientRect().top - 12) {
                window.scrollBy({top: top - 100, behavior: 'instant'});
            }
        }
    };
    function focusField(input) {
        input.closest('details')?.setAttribute('open', '');
        // An optional color/photo field can be hidden by its selected mode.
        // Point to the mode selector first instead of silently changing that mode.
        if (!input.getClientRects().length || input.disabled) {
            const mode = input.form?.elements.namedItem(input.name.startsWith('hero_') ? 'hero_background_mode'
                : input.name.startsWith('card_') ? 'card_background_mode' : 'background_mode');
            if (mode && mode.getClientRects().length) input = mode;
        }
        if (!input.getClientRects().length || input.disabled) return;
        document.querySelectorAll('.preview-edit-field').forEach(node => node.classList.remove('preview-edit-field'));
        const field = input.closest('.admin-field, fieldset') || input;
        field.classList.add('preview-edit-field');
        field.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'center'});
        input.focus({preventScroll: true});
        announcement.textContent = 'Kolom edit: ' + (input.labels?.[0]?.textContent.trim() || selected?.title || input.name);
        announcement.hidden = false;
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => { announcement.hidden = true; }, 4500);
    }
    action.addEventListener('click', event => {
        document.dispatchEvent(new Event('preview-edit-requested'));
        event.preventDefault();
        close(false);
        if (localInput) focusField(localInput);
        else openDrawer(action.href, selected?.title);
    });

    // The editor of another section opens beside the current page instead of a new page.
    const drawer = document.querySelector('[data-admin-drawer]');
    const drawerFrame = drawer?.querySelector('[data-admin-drawer-frame]');
    const drawerBackdrop = document.querySelector('[data-admin-drawer-backdrop]');
    const drawerStatus = drawer?.querySelector('[data-admin-drawer-status]');
    let drawerReturn;
    const closeDrawer = (refresh = false) => {
        if (!drawer || drawer.hidden) return;
        drawer.hidden = true; drawerBackdrop.hidden = true;
        document.body.classList.remove('admin-drawer-open');
        drawerFrame.removeAttribute('src');
        if (refresh) refreshPreviews();
        if (drawerReturn?.isConnected) drawerReturn.focus({preventScroll: true});
    };
    function refreshPreviews() {
        const editor = document.querySelector('[data-home-editor]');
        // An open editor re-renders its draft, which also picks up the newly saved section.
        if (editor) editor.dispatchEvent(new Event('input', {bubbles: true}));
        frames.forEach(frame => {
            if (editor && frame.closest('[data-home-preview]') && frame.hasAttribute('srcdoc')) return;
            if (!editor || !frame.hasAttribute('srcdoc')) frame.contentWindow?.location.reload();
        });
        announcement.textContent = 'Perubahan disimpan. Preview diperbarui.';
        announcement.hidden = false;
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(() => { announcement.hidden = true; }, 4500);
    }
    function openDrawer(url, title) {
        if (!drawer) { location.href = url; return; }
        document.dispatchEvent(new Event('preview-edit-requested'));
        drawerReturn = document.activeElement;
        drawer.querySelector('[data-admin-drawer-title]').textContent = 'Edit: ' + (title || 'bagian');
        drawerStatus.textContent = 'Memuat editor…';
        drawerFrame.classList.remove('is-ready');
        drawerFrame.src = url;
        drawer.hidden = false; drawerBackdrop.hidden = false;
        document.body.classList.add('admin-drawer-open');
        drawer.focus({preventScroll: true});
    }
    drawerFrame?.addEventListener('load', () => {
        if (!drawerFrame.getAttribute('src')) return;
        let doc;
        try { doc = drawerFrame.contentDocument; } catch { doc = null; }
        if (!doc?.body) { drawerStatus.textContent = 'Editor tidak dapat dimuat di panel. Tutup panel lalu coba lagi.'; return; }
        // A save redirects with a notice; leaving the editor (Batal) simply closes the panel.
        if (doc.querySelector('.admin-notice')) { closeDrawer(true); return; }
        if (!doc.querySelector('form[data-edit-resource]')) { closeDrawer(false); return; }
        doc.documentElement.classList.add('admin-embedded');
        drawerStatus.textContent = doc.querySelector('.admin-error') ? 'Periksa kembali isian yang ditandai.' : 'Simpan untuk menerapkan perubahan.';
        drawerFrame.classList.add('is-ready');
        const field = new URLSearchParams(new URL(drawerFrame.contentWindow.location.href).hash.slice(1)).get('edit-field');
        if (field) doc.querySelector(`[name="${CSS.escape(field)}"]:not([type="hidden"])`)?.focus({preventScroll: false});
        doc.addEventListener('keydown', event => { if (event.key === 'Escape' && !doc.querySelector('[data-preview-edit-info]:not([hidden])')) closeDrawer(false); });
    });
    drawer?.querySelector('[data-admin-drawer-close]').addEventListener('click', () => closeDrawer(false));
    drawerBackdrop?.addEventListener('click', () => closeDrawer(false));
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && drawer && !drawer.hidden && panel.hidden) { event.preventDefault(); closeDrawer(false); } });
    panel.querySelector('[data-preview-edit-close]').addEventListener('click', () => close(true));
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden) { event.preventDefault(); close(true); } });

    const makeFocusable = node => {
        node.tabIndex = 0;
        if (node.getAttribute('aria-hidden') === 'true') node.removeAttribute('aria-hidden');
        const target = read(node);
        if (target) node.setAttribute('aria-label', 'Petunjuk edit: ' + target.title);
    };
    const bindFrame = frame => {
        const doc = frame.contentDocument;
        if (!doc?.body || doc.URL === 'about:blank' || doc.body.dataset.previewGuideBound) return;
        doc.body.dataset.previewGuideBound = '1';
        doc.documentElement.classList.add('homepage-preview-document');
        const style = document.querySelector('[data-preview-guide-style]').cloneNode();
        doc.head.append(style);
        // Keep the heading as the exact target, even when its animation uses nested spans.
        doc.querySelectorAll('.hero-copy[data-preview-edit], .about-hero .jm-container[data-preview-edit]').forEach(copy => {
            const heading = copy.querySelector('h1');
            if (heading) { heading.dataset.previewEdit = copy.dataset.previewEdit; copy.removeAttribute('data-preview-edit'); }
        });
        doc.querySelectorAll('[data-preview-edit]').forEach(makeFocusable);
        doc.querySelectorAll('form input, form select, form textarea, form button').forEach(input => { input.disabled = true; });
        // A preview is an editing surface; links, map embeds and contact forms stay inside it.
        doc.addEventListener('click', event => {
            event.preventDefault(); event.stopImmediatePropagation();
            const node = event.target.closest('[data-preview-edit]');
            if (node) show(node, read(node));
        }, true);
        doc.addEventListener('submit', event => { event.preventDefault(); event.stopImmediatePropagation(); }, true);
        doc.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                event.preventDefault();
                if (!panel.hidden) close(true);
                else document.dispatchEvent(new KeyboardEvent('keydown', {key: 'Escape', bubbles: true}));
                return;
            }
            if (!['Enter', ' '].includes(event.key)) return;
            const node = event.target.closest('[data-preview-edit]');
            if (node) { event.preventDefault(); event.stopImmediatePropagation(); show(node, read(node)); }
            else if (event.key === 'Enter') event.preventDefault();
        }, true);
        if (selected) {
            const replacement = [...doc.querySelectorAll('[data-preview-edit]')].find(node => same(read(node), selected));
            if (replacement) select(replacement, read(replacement));
            else if (selectedNode?.ownerDocument !== document) {
                selectedNode = null; selected = null; close(false);
            }
        }
    };
    frames.forEach(frame => {
        frame.addEventListener('load', () => bindFrame(frame));
        if (frame.contentDocument?.readyState === 'complete') bindFrame(frame);
    });

    const localDescriptor = (input, location) => ({
        resource: input.form.dataset.editResource || 'local', id: Number(input.form.dataset.editId || 0), field: input.name,
        title: input.labels?.[0]?.textContent.trim() || input.getAttribute('aria-label') || 'Gambar pilihan',
        location, description: input.type === 'file' ? 'Gambar ini mengikuti berkas pada kolom unggah. Pilih berkas lain melalui kolom tersebut.'
            : 'Contoh ini menunjukkan animasi judul pada halaman tersebut. Pilih animasi dan kata yang diberi marker melalui pengaturannya.',
    });
    const prepareLocal = () => {
        document.querySelectorAll('[data-preview-local-field]').forEach(node => {
            const input = [...node.closest('form').elements].find(input => input.name === node.dataset.previewLocalField);
            if (input) { node.dataset.previewEdit = JSON.stringify(localDescriptor(input, node.dataset.previewLocation)); makeFocusable(node); }
        });
        document.querySelectorAll('img.admin-image-preview, img[data-image-preview]').forEach(node => {
            const input = node.parentElement.querySelector('input[type="file"]');
            if (!input?.form) return;
            node.dataset.previewLocalField = input.name;
            node.dataset.previewLocation = document.querySelector('h1')?.textContent.trim() + ' → Gambar';
            node.dataset.previewEdit = JSON.stringify(localDescriptor(input, node.dataset.previewLocation));
            makeFocusable(node);
        });
        document.querySelectorAll('[data-promo-latest-preview] [data-preview-edit]').forEach(makeFocusable);
    };
    prepareLocal();
    document.addEventListener('click', event => {
        const node = event.target.closest('[data-preview-edit]');
        if (!node || panel.contains(node)) return;
        event.preventDefault();
        const target = read(node);
        const input = node.dataset.previewLocalField ? [...node.closest('form').elements].find(input => input.name === target.field) : null;
        show(node, target, input);
    });
    document.addEventListener('keydown', event => {
        if (!['Enter', ' '].includes(event.key)) return;
        const node = event.target.closest('[data-preview-edit]');
        if (!node) return;
        event.preventDefault(); node.click();
    });
    document.addEventListener('focusin', event => {
        const input = event.target;
        const form = input.form;
        if (!form?.dataset.editResource || !['INPUT', 'SELECT', 'TEXTAREA'].includes(input.tagName)) return;
        close(false);
        document.querySelectorAll('.preview-edit-field').forEach(node => node.classList.remove('preview-edit-field'));
        (input.closest('.admin-field, fieldset') || input).classList.add('preview-edit-field');
        const aliases = {
            'tentang': {hero_gradient_start: 'hero_background_mode', hero_gradient_end: 'hero_background_mode', hero_gradient_angle: 'hero_background_mode', hero_background_key: 'hero_background_mode'},
            'latar-produk': {background_color: 'background_mode', image_key: 'background_mode'},
            'promo': {ends_at: 'starts_at', card_background_color: 'card_background_mode', card_background_key: 'card_background_mode'},
            'homepage': {cta_url: 'cta_label', cta2_url: 'cta2_label'},
            'banner-promo': {gradient_start: 'background_mode', gradient_end: 'background_mode', gradient_angle: 'background_mode', background_key: 'background_mode', text_position: 'background_mode', image_alt: 'image_key', button_target: 'button_label', promo_id: 'button_label', text_animation: 'title'},
        };
        const target = {resource: form.dataset.editResource, id: Number(form.dataset.editId), field: aliases[form.dataset.editResource]?.[input.name] || input.name};
        const node = allTargets().find(node => same(read(node), target) && node.getClientRects().length);
        if (!node) {
            selectedNode?.classList.remove('preview-edit-selected'); selectedNode = null; selected = null;
            frames.forEach(frame => { frame.closest('[data-home-preview]').querySelector('[data-preview-edit-hint]').textContent = 'Kolom ini mengatur informasi atau penayangan yang tidak terlihat langsung pada preview.'; });
            return;
        }
        select(node, read(node));
        const frame = frames.find(frame => frame.contentDocument === node.ownerDocument);
        if (frame) {
            const viewport = frame.closest('[data-home-preview]').querySelector('.homepage-preview-scroll');
            const scale = frame.getBoundingClientRect().width / parseFloat(frame.style.width || '1366');
            viewport.scrollTop = Math.max(0, node.getBoundingClientRect().top * scale - viewport.clientHeight / 3);
            frame.closest('[data-home-preview]').querySelector('[data-preview-edit-hint]').textContent = 'Sedang diedit: ' + selected.title + ' · ' + selected.location;
        }
    });
    // An editor opened from another preview lands at the requested field.
    const fieldName = new URLSearchParams(location.hash.slice(1)).get('edit-field');
    if (fieldName) {
        const field = inputs().flatMap(form => [...form.elements]).find(input => input.name === fieldName && input.type !== 'hidden');
        if (field) focusField(field);
    }
})();
