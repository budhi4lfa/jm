// Show the demo of the chosen title animation. Unhiding a demo restarts its CSS animation.
document.querySelectorAll('[data-title-animation-editor]').forEach((form) => {
    const markerEffects = form.dataset.markerEffects.split(' ');
    const cards = [...form.querySelectorAll('[data-title-page]')].map((card) => {
        const select = card.querySelector('select');
        const demos = [...card.querySelectorAll('[data-title-demo]')];
        const words = card.querySelector('[data-title-words]');
        const boxes = [...words.querySelectorAll('input')];
        // Same result as jm_marked_title() on the server: neighbouring marked words share one marker.
        const mark = () => {
            demos.filter((demo) => markerEffects.includes(demo.dataset.titleDemo)).forEach((demo) => {
                const title = demo.querySelector('.title-reveal');
                let marker = null;
                title.replaceChildren();
                boxes.forEach((box, index) => {
                    const space = index > 0 ? ' ' : '';
                    if (!box.checked) { marker = null; title.append(space + box.value); return; }
                    if (marker) { marker.append(space + box.value); return; }
                    marker = document.createElement('span');
                    marker.className = 'title-marker';
                    marker.textContent = box.value;
                    title.append(space, marker);
                });
            });
        };
        const check = () => {
            words.hidden = !markerEffects.includes(select.value);
            card.querySelector('[data-title-words-off]').hidden = !words.hidden;
            const missing = !words.hidden && !boxes.some((box) => box.checked);
            words.querySelector('[data-title-words-error]').hidden = !missing;
            boxes[0]?.setCustomValidity(missing ? 'Pilih minimal satu kata.' : '');
        };
        const play = () => {
            check();
            demos.forEach((demo) => { demo.hidden = true; });
            card.querySelector('[data-title-description]').textContent = select.selectedOptions[0].dataset.description;
            void card.offsetWidth;
            demos.find((demo) => demo.dataset.titleDemo === select.value).hidden = false;
        };
        const replay = card.querySelector('[data-title-replay]');
        replay.hidden = false;
        replay.addEventListener('click', play);
        select.addEventListener('change', play);
        boxes.forEach((box) => box.addEventListener('change', () => { mark(); play(); }));
        check();
        return {select, play, recommended: card.dataset.recommended};
    });
    const all = form.querySelector('[data-title-recommend-all]');
    all.hidden = false;
    all.addEventListener('click', () => cards.forEach((card) => { card.select.value = card.recommended; card.play(); }));
});
