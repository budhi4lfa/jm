document.querySelectorAll('[data-promo-filter]').forEach(filter => {
    const buttons = [...filter.querySelectorAll('[data-filter]')];
    const cards = [...filter.closest('section').querySelectorAll('[data-category]')];
    const status = filter.querySelector('[data-filter-status]');
    buttons.forEach(button => button.addEventListener('click', () => {
        buttons.forEach(other => other.setAttribute('aria-pressed', String(other === button)));
        cards.forEach(card => { card.hidden = button.dataset.filter !== '' && !card.dataset.category.split(' ').includes(button.dataset.filter); });
        status.textContent = `${cards.filter(card => !card.hidden).length} ${filter.dataset.noun} ditampilkan`;
    }));
    // Without this script every card stays visible and the buttons stay hidden.
    filter.hidden = false;
});
document.querySelectorAll('.promo-product-visual img').forEach(image => {
    const fallback = () => { image.hidden = true; image.parentElement.dataset.hasImage = '0'; };
    image.addEventListener('error', fallback);
    if (image.complete && image.naturalWidth === 0) fallback();
});
