(() => {
    const form = document.querySelector('[data-carousel-editor]');
    if (!form) return;
    const update = () => {
        const mode = form.elements.namedItem('background_mode').value;
        form.querySelectorAll('[data-carousel-gradient]').forEach(group => { group.hidden = mode !== 'gradient'; });
        form.querySelector('[data-carousel-photo]').hidden = mode !== 'photo';
        form.elements.namedItem('background_key').disabled = mode !== 'photo';
        const remove = form.elements.namedItem('remove_background_key');
        if (remove) remove.disabled = mode !== 'photo';
        form.querySelector('[data-carousel-target]').hidden = form.elements.namedItem('button_target').value !== 'promo';
        form.querySelectorAll('[data-carousel-color]').forEach(picker => {
            const value = form.elements.namedItem(picker.dataset.carouselColor).value;
            if (/^#[a-f0-9]{6}$/i.test(value)) picker.value = value;
        });
    };
    form.querySelectorAll('[data-carousel-color]').forEach(picker => picker.addEventListener('input', () => {
        const field = form.elements.namedItem(picker.dataset.carouselColor);
        field.value = picker.value; field.dispatchEvent(new Event('input', {bubbles: true}));
    }));
    form.addEventListener('input', update); form.addEventListener('change', update); update();
})();
