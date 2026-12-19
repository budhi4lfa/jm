const preview = document.querySelector('[data-home-preview]');
if (preview) {
    const frame = preview.querySelector('iframe');
    const surface = preview.querySelector('[data-preview-surface]');
    const viewport = preview.querySelector('.homepage-preview-scroll');
    const label = preview.querySelector('[data-preview-status]');
    const editor = document.querySelector('[data-home-editor]');
    const previewUrl = frame.src;
    const screen = preview.querySelector('[data-preview-screen]');
    const category = preview.querySelector('[data-preview-category]');
    const followFrontend = preview.querySelector('[data-preview-follow-frontend]');
    const dimensions = preview.querySelector('[data-preview-dimensions]');
    const frontendUrl = new URL(preview.querySelector('[data-preview-frontend-link]').href);
    let canvasWidth = window.innerWidth;
    let timer;
    let pending;
    let changed = false;
    let objectUrl;
    let carouselUrls = {};
    let animateText = true;
    let heightObserver;
    let frontendContext = null;
    let applyingFrontendContext = false;
    const contextKey = 'jembermart.frontend.preview';
    const followKey = `jembermart.preview.follow.${preview.dataset.previewResource}`;
    const rememberFollowing = () => {
        try { sessionStorage.setItem(followKey, followFrontend.checked ? '1' : '0'); } catch { /* Optional preference. */ }
    };
    if (followFrontend) {
        try {
            const saved = sessionStorage.getItem(followKey);
            if (saved !== null) followFrontend.checked = saved === '1';
        } catch { /* Use the server's default when storage is unavailable. */ }
        rememberFollowing();
    }

    function parseFrontendContext(value) {
        try {
            const context = JSON.parse(value);
            if (!context || typeof context.category !== 'string' || ![...category.options].some(option => option.value === context.category)) return null;
            if (!Number.isInteger(context.width) || context.width < 320 || context.width > 10000) return null;
            if (!Number.isFinite(context.updatedAt) || Math.abs(Date.now() - context.updatedAt) > 86400000) return null;
            return context;
        } catch { return null; }
    }

    function readFrontendContext() {
        try { return parseFrontendContext(localStorage.getItem(contextKey)); } catch { return null; }
    }

    function syncFrontendContext(context) {
        frontendContext = context;
        if (!followFrontend?.checked) return;
        if (context && category.value !== context.category) {
            applyingFrontendContext = true;
            category.value = context.category;
            category.dispatchEvent(new Event('change'));
            applyingFrontendContext = false;
        }
        positionSection();
    }

    function categoryImageFallbacks() {
        frame.contentDocument?.querySelectorAll('#produk .promo-product-visual img').forEach(image => {
            const fallback = () => { image.hidden = true; image.closest('[data-has-image]').dataset.hasImage = '0'; };
            image.addEventListener('error', fallback);
            image.addEventListener('load', () => { image.hidden = false; image.closest('[data-has-image]').dataset.hasImage = '1'; });
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('#produk .product-visual img').forEach(image => {
            const fallback = () => { image.hidden = true; image.closest('[data-product-image]').dataset.productImage = '0'; };
            image.addEventListener('error', fallback);
            image.addEventListener('load', () => { image.hidden = false; image.closest('[data-product-image]').dataset.productImage = '1'; });
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.promo-carousel-background').forEach(image => {
            const fallback = () => { image.hidden = true; image.closest('[data-carousel-slide]').dataset.overlay = '0'; };
            image.addEventListener('error', fallback);
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.promo-carousel-media img').forEach(image => {
            const fallback = () => { image.closest('figure').hidden = true; image.closest('[data-carousel-slide]').classList.remove('has-main-image'); };
            image.addEventListener('error', fallback);
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.about-hero-photo').forEach(image => {
            const fallback = () => { image.hidden = true; const hero = image.closest('.about-hero'); hero.dataset.aboutBackground = 'auto'; hero.dataset.aboutOverlay = '0'; };
            image.addEventListener('error', fallback);
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.products-section-photo').forEach((image) => {
            const fallback = () => { image.hidden = true; image.closest('.products-section').dataset.productsBackground = 'auto'; };
            image.addEventListener('error', fallback);
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.home-promo-card .promo-card-photo').forEach((image) => {
            const fallback = () => { image.hidden = true; image.closest('.home-promo-card').dataset.background = 'auto'; };
            image.addEventListener('error', fallback);
            if (image.complete && image.naturalWidth === 0) fallback();
        });
        frame.contentDocument?.querySelectorAll('.category-visual img').forEach((image) => {
            image.addEventListener('error', () => { image.hidden = true; });
            image.addEventListener('load', () => { image.hidden = false; });
            if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) image.hidden = true;
        });
    }

    function fit() {
        const automaticWidth = followFrontend?.checked && frontendContext ? frontendContext.width : Math.max(320, window.innerWidth);
        canvasWidth = ['1366', '820', '390'].includes(screen.value) ? Number(screen.value) : automaticWidth;
        frame.style.width = `${canvasWidth}px`;
        const menu = frame.contentDocument?.querySelector('.nav-toggle');
        const navigation = frame.contentDocument?.getElementById('public-nav');
        if (menu && navigation) {
            menu.hidden = canvasWidth > 780;
            navigation.hidden = canvasWidth <= 780;
        }
        screen.querySelector('[value="auto"]').textContent = followFrontend?.checked && frontendContext
            ? `Sesuai frontend · ${automaticWidth} px` : `Sesuai layar browser · ${automaticWidth} px`;
        const requestedZoom = Number(preview.dataset.previewZoom);
        const scale = requestedZoom > 0 ? requestedZoom : Math.min(3, viewport.clientWidth / canvasWidth);
        const previousScale = Number(preview.dataset.renderScale);
        preview.dataset.renderScale = String(scale);
        preview.querySelector('[data-preview-zoom-value]').textContent = `${Math.round(scale * 100)}%`;
        dimensions.textContent = `Layar acuan ${canvasWidth} px · zoom ${Math.round(scale * 100)}%. Susunan mengikuti layar acuan. Frontend menggunakan data yang sudah disimpan.`;
        frame.style.transform = `scale(${scale})`;
        const height = frame.contentDocument?.body?.scrollHeight || 900;
        surface.style.width = `${Math.ceil(canvasWidth * scale)}px`;
        surface.style.height = `${Math.ceil(height * scale)}px`;
        frame.style.height = `${height}px`;
        if (previousScale > 0 && Math.abs(previousScale - scale) > .0001) {
            viewport.scrollTop *= scale / previousScale;
            viewport.scrollLeft *= scale / previousScale;
        }
    }

    function positionSection() {
        fit();
        const scale = Number(preview.dataset.renderScale) || viewport.clientWidth / canvasWidth;
        if (preview.dataset.previewSection) {
            const section = frame.contentDocument?.getElementById(preview.dataset.previewSection);
            if (section) viewport.scrollTop = section.offsetTop * scale;
        }
    }

    function updateFrontendLinks() {
        const url = new URL(frontendUrl);
        if (category) {
            if (category.value) url.searchParams.set('kategori', category.value);
            else url.searchParams.delete('kategori');
            if (category.value || preview.dataset.previewSection === 'produk') url.hash = 'produk';
            if (editor) {
                const action = new URL(editor.action);
                if (category.value) action.searchParams.set('preview_category', category.value);
                else action.searchParams.delete('preview_category');
                editor.action = action.href;
            }
        }
        document.querySelectorAll('[data-preview-public-link]').forEach(link => { link.href = url.href; });
    }
    updateFrontendLinks();
    screen.addEventListener('change', positionSection);
    preview.addEventListener('preview-resize', fit);
    window.addEventListener('resize', fit);
    category?.addEventListener('change', () => {
        if (followFrontend && !applyingFrontendContext) {
            followFrontend.checked = false;
            rememberFollowing();
        }
        preview.dataset.previewSection = 'produk';
        updateFrontendLinks();
        fit();
        if (!editor) {
            const url = new URL(previewUrl);
            if (category.value) url.searchParams.set('kategori', category.value);
            else url.searchParams.delete('kategori');
            label.textContent = 'Memuat…';
            frame.removeAttribute('srcdoc');
            frame.src = url.href;
        }
    });

    frame.addEventListener('load', () => {
        frame.contentDocument?.querySelectorAll('[data-draft-field]').forEach(image => {
            const url = carouselUrls[image.dataset.draftField];
            if (url) { image.hidden = false; image.src = url; }
        });
        if (objectUrl) {
            const image = frame.contentDocument?.querySelector('[data-draft-image], [data-draft-field="image_key"]');
            if (image) { image.hidden = false; image.src = objectUrl; }
        }
        categoryImageFallbacks();
        if (editor?.hasAttribute('data-carousel-editor')) {
            const slide = frame.contentDocument?.querySelector('.promo-carousel:not([data-text-still]) [data-carousel-slide]');
            if (slide) window.jmPlaySlideText?.(slide);
        }
        if (preview.dataset.previewSection) {
            frame.contentDocument?.fonts.ready.then(positionSection);
            frame.contentDocument?.querySelectorAll('img').forEach(image => image.addEventListener('load', positionSection, {once: true}));
        }
        heightObserver?.disconnect();
        const body = frame.contentDocument?.body;
        if (body) {
            heightObserver = new ResizeObserver(fit);
            heightObserver.observe(body);
        }
        positionSection();
        if (!frame.srcdoc) label.textContent = 'Pratinjau';
    });
    new ResizeObserver(fit).observe(viewport);
    if (frame.contentDocument?.readyState === 'complete') {
        categoryImageFallbacks(); positionSection();
        if (frame.contentDocument.URL !== 'about:blank' && !frame.srcdoc) label.textContent = 'Pratinjau';
    }

    if (editor) {
        const tokenName = editor.querySelector('[data-preview-csrf]').value;
        const fileInput = editor.elements.namedItem(editor.dataset.previewImageField || 'image_key');
        const carouselEditor = editor.hasAttribute('data-carousel-editor');

        async function renderPreview() {
            if (pending || !changed) return;
            changed = false;
            const fields = new URLSearchParams();
            for (const [key, value] of new FormData(editor)) {
                if (typeof value === 'string') fields.append(key, value);
            }
            if (category) fields.set('preview_category', category.value);
            const selected = !fileInput?.disabled && fileInput?.validity.valid && fileInput.files[0];
            if (selected) fields.set('preview_image', '1');
            const carouselFiles = {};
            if (carouselEditor) for (const key of ['image_key', 'background_key']) {
                const input = editor.elements.namedItem(key);
                if (!input.disabled && input.validity.valid && input.files[0]) { carouselFiles[key] = input.files[0]; fields.set(`preview_${key}`, '1'); }
            }
            // Typing in other fields must not replay the text animation.
            if (carouselEditor && animateText) fields.set('preview_animate', '1');
            animateText = false;
            label.textContent = 'Memperbarui…';
            pending = (async () => {
                try {
                    const response = await fetch(previewUrl, {method: 'POST', body: fields});
                    const result = await response.json();
                    if (result.token) {
                        for (const input of document.getElementsByName(tokenName)) input.value = result.token;
                    }
                    if (!response.ok || !result.html) throw new Error('Preview unavailable');
                    if (changed) return;
                    if (objectUrl) URL.revokeObjectURL(objectUrl);
                    objectUrl = selected && !carouselEditor ? URL.createObjectURL(selected) : undefined;
                    Object.values(carouselUrls).forEach(url => URL.revokeObjectURL(url));
                    carouselUrls = Object.fromEntries(Object.entries(carouselFiles).map(([key, file]) => [key, URL.createObjectURL(file)]));
                    frame.srcdoc = result.html;
                    label.textContent = 'Draf';
                } catch {
                    label.textContent = 'Pratinjau tidak tersedia';
                }
            })();
            await pending;
            pending = undefined;
            if (changed) void renderPreview();
        }

        const queuePreview = () => {
            changed = true;
            clearTimeout(timer);
            timer = setTimeout(renderPreview, 280);
        };
        if (carouselEditor) {
            animateText = false;
            editor.elements.namedItem('text_animation').addEventListener('change', () => { animateText = true; });
            editor.querySelector('[data-animation-replay]').addEventListener('click', () => { animateText = true; queuePreview(); });
        }
        editor.addEventListener('input', queuePreview);
        category?.addEventListener('change', queuePreview);
        if (editor.hasAttribute('data-products-background-editor') || editor.hasAttribute('data-about-editor') || carouselEditor) editor.addEventListener('change', queuePreview);
        // Wait for token rotation before saving or logging out.
        document.addEventListener('submit', async (event) => {
            clearTimeout(timer);
            changed = false;
            if (!pending) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            const form = event.target;
            const submitter = event.submitter;
            await pending;
            form.requestSubmit(submitter);
        }, true);
    }

    if (followFrontend) {
        followFrontend.addEventListener('change', () => {
            rememberFollowing();
            syncFrontendContext(readFrontendContext());
            fit();
        });
        window.addEventListener('storage', event => {
            if (event.key === contextKey) syncFrontendContext(parseFrontendContext(event.newValue));
        });
        window.addEventListener('focus', () => syncFrontendContext(readFrontendContext()));
        syncFrontendContext(readFrontendContext());
    }
}
