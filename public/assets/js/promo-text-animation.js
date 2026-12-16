// Word stagger and typewriter for carousel text. The other effects are CSS only.
// Also called by the admin preview, whose sandboxed frame cannot run scripts.
(() => {
    const originals = new WeakMap();
    const running = new WeakMap();
    const piece = (element, className, text) => {
        const span = element.ownerDocument.createElement('span');
        span.className = className; span.textContent = text;
        return span;
    };
    const splitWords = (parts, budget) => {
        const total = parts.reduce((sum, part) => sum + (part.text.match(/\S+/g) || []).length, 0);
        const step = Math.min(75, (budget - 450) / Math.max(1, total));
        let index = 0;
        for (const {element, text} of parts) {
            element.replaceChildren(...text.split(/(\s+)/).filter(Boolean).map(token => {
                if (/^\s/.test(token)) return token;
                const word = piece(element, 'promo-word', token);
                word.style.setProperty('--word-delay', `${Math.round(step * index++)}ms`);
                return word;
            }));
        }
    };
    const type = (slide, parts, budget) => {
        // The untyped remainder stays in the layout, so the slide never changes height.
        const typed = parts.map(({element, text}) => {
            const letters = Array.from(text), shown = piece(element, 'promo-typed', ''), rest = piece(element, 'promo-untyped', text);
            element.replaceChildren(shown, rest);
            return {element, text, letters, shown, rest};
        });
        const step = Math.min(42, budget / Math.max(1, typed.reduce((sum, part) => sum + part.letters.length, 0)));
        let started;
        const frame = now => {
            started ??= now;
            let count = Math.floor((now - started) / step), busy = false;
            for (const part of typed) {
                const visible = Math.min(part.letters.length, Math.max(0, count));
                count -= part.letters.length;
                const active = !busy && visible < part.letters.length;
                if (active) busy = true;
                part.shown.classList.toggle('is-typing', active);
                part.shown.textContent = part.letters.slice(0, visible).join('');
                part.rest.textContent = part.letters.slice(visible).join('');
            }
            if (busy) running.set(slide, requestAnimationFrame(frame));
            else typed.forEach(part => { part.element.textContent = part.text; });
        };
        running.set(slide, requestAnimationFrame(frame));
    };
    window.jmPlaySlideText = (slide, interval = 5000) => {
        const kind = slide.dataset.textAnimation;
        if (kind !== 'words' && kind !== 'typewriter') return;
        cancelAnimationFrame(running.get(slide));
        const parts = [...slide.querySelectorAll('.promo-carousel-title, .promo-carousel-description')].map(element => {
            if (!originals.has(element)) originals.set(element, element.textContent);
            return {element, text: originals.get(element)};
        });
        slide.dataset.textReady = '';
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            parts.forEach(({element, text}) => { element.textContent = text; });
            return;
        }
        // Leave at least half of the slide's time for reading.
        const budget = Math.min(2400, interval / 2);
        if (kind === 'words') splitWords(parts, budget); else type(slide, parts, budget);
    };
})();
