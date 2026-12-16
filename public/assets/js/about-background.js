(() => {
    const form = document.querySelector('[data-about-editor]');
    if (!form) return;
    const mode = form.elements.namedItem('hero_background_mode');
    const file = form.elements.namedItem('hero_background_key');
    const remove = form.elements.namedItem('remove_hero_background_key');
    const pickers = [...form.querySelectorAll('[data-about-color-picker]')];
    const update = () => {
        form.querySelector('[data-about-gradient]').hidden = mode.value !== 'gradient';
        form.querySelector('[data-about-photo]').hidden = mode.value !== 'photo';
        file.disabled = mode.value !== 'photo';
        if (remove) remove.disabled = mode.value !== 'photo';
        for (const picker of pickers) {
            const value = form.elements.namedItem(picker.dataset.aboutColorPicker).value.trim();
            if (/^#[a-f0-9]{6}$/i.test(value)) picker.value = value;
        }
    };
    for (const picker of pickers) picker.addEventListener('input', () => {
        const input = form.elements.namedItem(picker.dataset.aboutColorPicker);
        input.value = picker.value;
        input.dispatchEvent(new Event('input', {bubbles: true}));
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
