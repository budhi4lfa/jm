(() => {
    const form = document.querySelector('[data-products-background-editor]');
    if (!form) return;
    const mode = form.elements.namedItem('background_mode');
    const color = form.elements.namedItem('background_color');
    const picker = form.querySelector('[data-products-color-picker]');
    const file = form.elements.namedItem('image_key');
    const remove = form.elements.namedItem('remove_image_key');
    const update = () => {
        form.querySelector('[data-products-color]').hidden = mode.value !== 'color';
        form.querySelector('[data-products-photo]').hidden = mode.value !== 'photo';
        file.disabled = mode.value !== 'photo';
        if (remove) remove.disabled = mode.value !== 'photo';
        if (/^#[a-f0-9]{6}$/i.test(color.value.trim())) picker.value = color.value.trim();
    };
    picker.addEventListener('input', () => {
        color.value = picker.value;
        color.dispatchEvent(new Event('input', {bubbles: true}));
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
