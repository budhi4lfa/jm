document.querySelectorAll('[data-promo-carousel]').forEach(carousel => {
    const slides = [...carousel.querySelectorAll('[data-carousel-slide]')];
    const controls = carousel.querySelector('[data-carousel-controls]');
    const dots = [...carousel.querySelectorAll('[data-carousel-index]')];
    const pause = carousel.querySelector('[data-carousel-pause]');
    const status = carousel.querySelector('[data-carousel-status]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0, timer, hovered = false, touched = false, focused = false, paused = motion.matches, start;
    const autoplay = carousel.dataset.autoplay === '1' && slides.length > 1;
    // A slide without its own duration follows the shared setting.
    const interval = () => Math.min(15000, Math.max(3000, Number(slides[current].dataset.duration) || Number(carousel.dataset.interval) || 5000));
    const playText = () => window.jmPlaySlideText?.(slides[current], interval());
    const schedule = () => {
        clearTimeout(timer);
        if (autoplay && !paused && !hovered && !touched && !focused && !motion.matches && !document.hidden) {
            timer = setTimeout(() => show(current + 1, false), interval());
        }
    };
    const show = (index, announce = true) => {
        const transferFocus = slides[current].contains(document.activeElement);
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => { slide.hidden = i !== current; slide.inert = i !== current; });
        dots.forEach((dot, i) => { if (i === current) dot.setAttribute('aria-current', 'true'); else dot.removeAttribute('aria-current'); });
        if (transferFocus) slides[current].querySelector('a')?.focus({preventScroll: true});
        if (announce) status.textContent = `Slide ${current + 1} dari ${slides.length}`;
        playText(); schedule();
    };
    carousel.querySelectorAll('.promo-carousel-media img').forEach(image => {
        const fallback = () => { image.closest('figure').hidden = true; image.closest('[data-carousel-slide]').classList.remove('has-main-image'); };
        image.addEventListener('error', fallback);
        if (image.complete && image.naturalWidth === 0) fallback();
    });
    carousel.querySelectorAll('.promo-carousel-background').forEach(image => {
        const fallback = () => { image.hidden = true; image.closest('[data-carousel-slide]').dataset.overlay = '0'; image.closest('[data-carousel-slide]').dataset.background = 'auto'; };
        image.addEventListener('error', fallback);
        if (image.complete && image.naturalWidth === 0) fallback();
    });
    playText();
    if (slides.length < 2) return;
    carousel.dataset.ready = 'true';
    controls.hidden = false;
    carousel.querySelector('[data-carousel-prev]').addEventListener('click', () => show(current - 1));
    carousel.querySelector('[data-carousel-next]').addEventListener('click', () => show(current + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
    carousel.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault(); show(current + (event.key === 'ArrowRight' ? 1 : -1));
    });
    carousel.addEventListener('pointerdown', event => { if (event.pointerType !== 'mouse') start = {x: event.clientX, y: event.clientY}; });
    carousel.addEventListener('pointercancel', () => { start = undefined; });
    carousel.addEventListener('pointerup', event => {
        if (!start) return;
        const dx = event.clientX - start.x, dy = event.clientY - start.y; start = undefined;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.3) show(current + (dx < 0 ? 1 : -1));
    });
    const updatePause = () => { pause.textContent = motion.matches ? 'Putar otomatis nonaktif' : paused ? 'Putar otomatis' : 'Jeda otomatis'; pause.disabled = motion.matches; pause.setAttribute('aria-pressed', String(paused || motion.matches)); };
    pause.hidden = !autoplay;
    pause.addEventListener('click', () => { paused = !paused; updatePause(); schedule(); });
    // Only a real mouse hovers: taps also emit mouseenter, but never a matching mouseleave.
    carousel.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') { hovered = true; schedule(); } });
    carousel.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') { hovered = false; schedule(); } });
    carousel.addEventListener('touchstart', () => { touched = true; schedule(); }, {passive: true});
    ['touchend', 'touchcancel'].forEach(name => carousel.addEventListener(name, event => { touched = event.touches.length > 0; schedule(); }));
    // Keyboard focus pauses; a clicked or tapped arrow must not keep the carousel stopped.
    carousel.addEventListener('focusin', event => { focused = event.target.matches(':focus-visible'); schedule(); });
    carousel.addEventListener('focusout', () => { queueMicrotask(() => { focused = carousel.contains(document.activeElement) && document.activeElement.matches(':focus-visible'); schedule(); }); });
    motion.addEventListener('change', () => { if (motion.matches) paused = true; updatePause(); playText(); schedule(); });
    document.addEventListener('visibilitychange', schedule);
    updatePause(); schedule();
});
