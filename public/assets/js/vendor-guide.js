(() => {
    const guide = document.querySelector('[data-vendor-guide]');
    if (!guide) return;
    const panels = [...guide.querySelectorAll('[data-guide-panel]')];
    const tabs = [...guide.querySelectorAll('.guide-stepper [data-guide-step]')];
    const previous = guide.querySelector('[data-guide-previous]');
    const next = guide.querySelector('[data-guide-next]');
    const setNavigation = (link, step, visible) => {
        link.hidden = !visible;
        link.dataset.guideStep = String(step);
        const url = new URL(link.href);
        url.searchParams.set('tahap', String(step));
        link.href = url.href;
    };

    guide.addEventListener('click', event => {
        const link = event.target.closest('a[data-guide-step]');
        if (!link || !guide.contains(link) || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const step = Number(link.dataset.guideStep);
        const selected = panels.find(panel => Number(panel.dataset.guidePanel) === step);
        if (!selected) return;
        event.preventDefault();
        const scrollX = window.scrollX;
        const scrollY = window.scrollY;
        panels.forEach(panel => { panel.hidden = panel !== selected; });
        tabs.forEach(tab => {
            const current = Number(tab.dataset.guideStep) === step;
            for (const element of [tab, tab.closest('li')]) {
                if (current) element.setAttribute('aria-current', 'step');
                else element.removeAttribute('aria-current');
            }
        });
        guide.dataset.guideCurrent = String(step);
        guide.querySelector('[data-guide-title]').textContent = selected.dataset.guidePanelTitle;
        guide.querySelector('[data-guide-caption]').textContent = `Tahap ${step} dari 4 · Pratinjau`;
        setNavigation(previous, Math.max(1, step - 1), step > 1);
        setNavigation(next, Math.min(4, step + 1), step < 4);
        if (link.hidden) tabs[step - 1].focus({preventScroll: true});
        // Keep the selected stage in the URL without navigating to its anchor.
        const url = new URL(window.location.href);
        url.searchParams.set('tahap', String(step));
        history.replaceState(history.state, '', url);
        window.scrollTo({left: scrollX, top: scrollY, behavior: 'instant'});
    });
})();
