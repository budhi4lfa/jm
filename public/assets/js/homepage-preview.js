const preview = document.querySelector('[data-home-preview]');
if (preview) {
    const frame = preview.querySelector('iframe');
    const surface = preview.querySelector('[data-preview-surface]');
    const viewport = preview.querySelector('.homepage-preview-scroll');
    const label = preview.querySelector('[data-preview-status]');
    const editor = document.querySelector('[data-home-editor]');
    const previewUrl = frame.src;
    const canvasWidth = editor?.hasAttribute('data-carousel-editor') ? 1100 : 740;
    if (canvasWidth !== 740) frame.style.width = `${canvasWidth}px`;
    let timer;
    let pending;
    let changed = false;
    let objectUrl;
    let carouselUrls = {};
    let animateText = true;
    let heightObserver;

    function categoryImageFallbacks() {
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
        const scale = viewport.clientWidth / canvasWidth;
        frame.style.transform = `scale(${scale})`;
        const height = frame.contentDocument?.body?.scrollHeight || 900;
        surface.style.height = `${Math.ceil(height * scale)}px`;
        frame.style.height = `${height}px`;
        if (preview.dataset.previewSection) {
            const section = frame.contentDocument?.getElementById(preview.dataset.previewSection);
            if (section) viewport.scrollTop = section.offsetTop * scale;
        }
    }

    frame.addEventListener('load', () => {
        frame.contentDocument?.querySelectorAll('[data-draft-field]').forEach(image => {
            const url = carouselUrls[image.dataset.draftField];
            if (url) { image.hidden = false; image.src = url; }
        });
        if (objectUrl) {
            const image = frame.contentDocument?.querySelector('[data-draft-image]');
            if (image) { image.hidden = false; image.src = objectUrl; }
        }
        categoryImageFallbacks();
        if (editor?.hasAttribute('data-carousel-editor')) {
            const slide = frame.contentDocument?.querySelector('.promo-carousel:not([data-text-still]) [data-carousel-slide]');
            if (slide) window.jmPlaySlideText?.(slide);
        }
        if (preview.dataset.previewSection) {
            frame.contentDocument?.fonts.ready.then(fit);
            frame.contentDocument?.querySelectorAll('img').forEach(image => image.addEventListener('load', fit, {once: true}));
        }
        heightObserver?.disconnect();
        const body = frame.contentDocument?.body;
        if (body) {
            heightObserver = new ResizeObserver(fit);
            heightObserver.observe(body);
        }
        fit();
        if (!frame.srcdoc) label.textContent = 'Pratinjau';
    });
    new ResizeObserver(fit).observe(viewport);
    if (frame.contentDocument?.readyState === 'complete') { categoryImageFallbacks(); fit(); }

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
}
