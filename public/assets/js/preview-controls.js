(() => {
    let active = null;
    const backdrop = document.createElement('div');
    backdrop.className = 'preview-fullscreen-backdrop';
    backdrop.hidden = true;
    document.body.append(backdrop);

    function closeFullscreen(restore = true) {
        if (!active) return;
        const {viewer, placeholder, trigger, role, modal} = active;
        viewer.classList.remove('preview-is-fullscreen');
        role === null ? viewer.removeAttribute('role') : viewer.setAttribute('role', role);
        modal === null ? viewer.removeAttribute('aria-modal') : viewer.setAttribute('aria-modal', modal);
        viewer.querySelector('[data-preview-fullscreen]').textContent = 'Layar penuh';
        viewer.querySelector('[data-preview-fullscreen]').setAttribute('aria-label', 'Layar penuh');
        viewer.querySelector('[data-preview-fullscreen]').setAttribute('aria-pressed', 'false');
        placeholder.remove();
        document.body.classList.remove('preview-fullscreen-open');
        backdrop.hidden = true;
        active = null;
        viewer.dispatchEvent(new Event('preview-resize'));
        if (restore) trigger.focus({preventScroll: true});
    }

    function toggleFullscreen(viewer, trigger) {
        if (active?.viewer === viewer) { closeFullscreen(); return; }
        closeFullscreen(false);
        const placeholder = document.createElement('div');
        placeholder.style.height = `${viewer.getBoundingClientRect().height}px`;
        placeholder.setAttribute('aria-hidden', 'true');
        viewer.before(placeholder);
        active = {viewer, placeholder, trigger, role: viewer.getAttribute('role'), modal: viewer.getAttribute('aria-modal')};
        viewer.classList.add('preview-is-fullscreen');
        viewer.setAttribute('role', 'dialog');
        viewer.setAttribute('aria-modal', 'true');
        document.body.classList.add('preview-fullscreen-open');
        backdrop.hidden = false;
        trigger.textContent = '✕ Keluar';
        trigger.setAttribute('aria-label', 'Keluar layar penuh');
        trigger.setAttribute('aria-pressed', 'true');
        viewer.dispatchEvent(new Event('preview-resize'));
        trigger.focus({preventScroll: true});
    }

    function toolbar() {
        const bar = document.createElement('div');
        bar.className = 'preview-zoom-controls';
        bar.setAttribute('role', 'group');
        bar.setAttribute('aria-label', 'Kontrol ukuran preview');
        for (const [attribute, text, label] of [
            ['zoom-out', '−', 'Zoom keluar'], ['zoom-in', '+', 'Zoom masuk'],
            ['zoom-actual', '100%', 'Ukuran asli 100%'], ['zoom-fit', 'Sesuaikan', 'Sesuaikan preview'],
            ['fullscreen', 'Layar penuh', 'Layar penuh'],
        ]) {
            const button = document.createElement('button');
            button.type = 'button'; button.textContent = text; button.setAttribute('data-preview-' + attribute, '');
            button.setAttribute('aria-label', label);
            if (attribute === 'fullscreen') button.setAttribute('aria-pressed', 'false');
            bar.append(button);
            if (attribute === 'zoom-out') {
                const output = document.createElement('output');
                output.setAttribute('data-preview-zoom-value', ''); output.setAttribute('aria-live', 'polite'); output.textContent = '100%';
                bar.append(output);
            }
        }
        return bar;
    }

    function wrapInline(node, kind, label) {
        if (node.closest('[data-preview-viewer]')) return;
        const viewer = document.createElement('div');
        viewer.className = 'preview-inline-viewer' + (kind === 'image' ? ' preview-image-viewer' : '');
        viewer.dataset.previewViewer = ''; viewer.dataset.previewKind = kind;
        viewer.setAttribute('aria-label', label);
        const viewport = document.createElement('div'); viewport.className = 'preview-zoom-viewport'; viewport.dataset.previewZoomViewport = '';
        const surface = document.createElement('div'); surface.dataset.previewZoomSurface = '';
        const content = document.createElement('div'); content.dataset.previewZoomContent = '';
        node.before(viewer); viewer.append(toolbar(), viewport); viewport.append(surface); surface.append(content); content.append(node);
        if (kind === 'image') {
            const visible = () => { viewer.hidden = node.hidden || !node.getAttribute('src'); };
            visible();
            new MutationObserver(visible).observe(node, {attributes: true, attributeFilter: ['hidden', 'src']});
        }
    }

    // "Geser" mode: a transparent layer covers the preview, so dragging moves it and clicks cannot open an editor.
    // Touch keeps the browser's own scrolling; only mouse and pen need a drag handler.
    function addPan(viewer, bar) {
        const viewport = viewer.querySelector('.homepage-preview-scroll, [data-preview-zoom-viewport]');
        const surface = viewer.querySelector('[data-preview-surface], [data-preview-zoom-surface]');
        if (!viewport || !surface) return;
        const button = document.createElement('button');
        button.type = 'button'; button.className = 'preview-pan-button'; button.dataset.previewPan = '';
        button.title = 'Geser preview dengan menahan mouse'; button.setAttribute('aria-label', 'Geser preview'); button.setAttribute('aria-pressed', 'false');
        button.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + '<path d="M18 11V6a2 2 0 0 0-4 0"/><path d="M14 10V4a2 2 0 0 0-4 0v2"/><path d="M10 10.5V6a2 2 0 0 0-4 0v8"/>'
            + '<path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/></svg><span>Geser</span>';
        bar.querySelector('[data-preview-fullscreen]').before(button);
        const layer = document.createElement('div');
        layer.className = 'preview-pan-layer'; layer.hidden = true;
        surface.append(layer);
        const editHint = viewer.querySelector('.preview-edit-hint');
        const panHint = editHint && document.createElement('p');
        if (panHint) {
            panHint.className = 'preview-edit-hint'; panHint.hidden = true;
            panHint.textContent = 'Mode geser aktif. Tahan lalu geser preview. Klik “Geser” lagi untuk kembali mengedit.';
            editHint.after(panHint);
        }
        let start = null;
        const stop = () => { start = null; layer.classList.remove('is-dragging'); };
        button.addEventListener('click', () => {
            const on = layer.hidden;
            stop();
            layer.hidden = !on;
            button.setAttribute('aria-pressed', String(on));
            viewer.classList.toggle('preview-pan-mode', on);
            if (panHint) { panHint.hidden = !on; editHint.hidden = on; }
        });
        layer.addEventListener('pointerdown', event => {
            if (event.pointerType === 'touch' || event.button !== 0) return;
            start = {id: event.pointerId, x: event.clientX, y: event.clientY, left: viewport.scrollLeft, top: viewport.scrollTop};
            layer.setPointerCapture(event.pointerId);
            layer.classList.add('is-dragging');
        });
        layer.addEventListener('pointermove', event => {
            if (start?.id !== event.pointerId) return;
            viewport.scrollLeft = start.left - (event.clientX - start.x);
            viewport.scrollTop = start.top - (event.clientY - start.y);
        });
        layer.addEventListener('lostpointercapture', stop);
    }

    document.querySelectorAll('img.admin-image-preview, img[data-image-preview]').forEach(node => wrapInline(node, 'image', node.alt || 'Pratinjau gambar'));
    document.querySelectorAll('.title-animation-demo').forEach(node => wrapInline(node, 'inline', node.dataset.previewLocation || 'Pratinjau animasi judul'));

    document.querySelectorAll('[data-preview-viewer]').forEach(viewer => {
        const bar = viewer.querySelector('.preview-zoom-controls');
        if (!bar) return;
        addPan(viewer, bar);
        let baseWidth = 0;
        if (viewer.dataset.previewKind !== 'frame') {
            const viewport = viewer.querySelector('[data-preview-zoom-viewport]');
            const surface = viewer.querySelector('[data-preview-zoom-surface]');
            const content = viewer.querySelector('[data-preview-zoom-content]');
            const image = viewer.dataset.previewKind === 'image' ? content.querySelector('img') : null;
            const render = () => {
                if (viewer.hidden || viewport.clientWidth === 0) return;
                if (image) baseWidth = image.naturalWidth || 640;
                else if (!baseWidth) baseWidth = Math.max(320, viewport.clientWidth);
                content.style.width = `${baseWidth}px`;
                const height = content.scrollHeight || 180;
                let fit = Math.min(3, viewport.clientWidth / baseWidth);
                if (image) fit = Math.min(fit, viewport.clientHeight / height, 1);
                else if (viewer.classList.contains('preview-is-fullscreen')) fit = Math.min(fit, viewport.clientHeight / height);
                const scale = viewer.dataset.previewZoom === 'fit' || !viewer.dataset.previewZoom ? fit : Number(viewer.dataset.previewZoom);
                content.style.transform = `scale(${scale})`;
                surface.style.width = `${Math.ceil(baseWidth * scale)}px`;
                surface.style.height = `${Math.ceil(height * scale)}px`;
                viewer.dataset.renderScale = String(scale);
                bar.querySelector('[data-preview-zoom-value]').textContent = `${Math.round(scale * 100)}%`;
            };
            viewer.addEventListener('preview-resize', render);
            new ResizeObserver(render).observe(viewport);
            new ResizeObserver(render).observe(content);
            if (image) image.addEventListener('load', () => { baseWidth = 0; render(); });
            new MutationObserver(render).observe(viewer, {attributes: true, attributeFilter: ['hidden']});
            render();
        }
        const changeZoom = value => {
            viewer.dataset.previewZoom = value;
            viewer.dispatchEvent(new Event('preview-resize'));
        };
        bar.addEventListener('click', event => {
            const button = event.target.closest('button');
            if (!button) return;
            event.preventDefault(); event.stopPropagation();
            const scale = Number(viewer.dataset.renderScale) || 1;
            if (button.hasAttribute('data-preview-zoom-in')) changeZoom(String(Math.min(3, scale + .1)));
            if (button.hasAttribute('data-preview-zoom-out')) changeZoom(String(Math.max(.01, scale - .1)));
            if (button.hasAttribute('data-preview-zoom-actual')) changeZoom('1');
            if (button.hasAttribute('data-preview-zoom-fit')) changeZoom('fit');
            if (button.hasAttribute('data-preview-fullscreen')) toggleFullscreen(viewer, button);
        });
    });

    backdrop.addEventListener('click', () => closeFullscreen());
    document.addEventListener('preview-edit-requested', () => closeFullscreen(false));
    document.addEventListener('keydown', event => {
        if (!active || event.defaultPrevented) return;
        if (event.key === 'Escape') { event.preventDefault(); closeFullscreen(); }
        if (event.key === 'Tab' && !document.querySelector('[data-preview-edit-info]:not([hidden])')) {
            const controls = [...active.viewer.querySelectorAll('button, a[href], select, input, iframe, [tabindex="0"]')]
                .filter(node => !node.disabled && node.getClientRects().length);
            if (event.shiftKey && document.activeElement === controls[0]) { event.preventDefault(); controls.at(-1)?.focus(); }
            else if (!event.shiftKey && document.activeElement === controls.at(-1)) { event.preventDefault(); controls[0]?.focus(); }
        }
    });
    document.addEventListener('focusin', event => {
        const info = document.querySelector('[data-preview-edit-info]');
        if (active && !active.viewer.contains(event.target) && !info?.contains(event.target)) active.viewer.querySelector('button')?.focus();
    });
})();
