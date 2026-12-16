// Show the demo of the chosen title animation. Unhiding a demo restarts its CSS animation.
document.querySelectorAll('[data-title-animation-editor]').forEach((form) => {
    const cards = [...form.querySelectorAll('[data-title-page]')].map((card) => {
        const select = card.querySelector('select');
        const demos = [...card.querySelectorAll('[data-title-demo]')];
        const play = () => {
            demos.forEach((demo) => { demo.hidden = true; });
            card.querySelector('[data-title-description]').textContent = select.selectedOptions[0].dataset.description;
            void card.offsetWidth;
            demos.find((demo) => demo.dataset.titleDemo === select.value).hidden = false;
        };
        const replay = card.querySelector('[data-title-replay]');
        replay.hidden = false;
        replay.addEventListener('click', play);
        select.addEventListener('change', play);
        return {select, play, recommended: card.dataset.recommended};
    });
    const all = form.querySelector('[data-title-recommend-all]');
    all.hidden = false;
    all.addEventListener('click', () => cards.forEach((card) => { card.select.value = card.recommended; card.play(); }));
});
