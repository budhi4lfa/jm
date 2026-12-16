document.querySelectorAll('#promo-aktif .active-promo-visual img').forEach(image => {
    const fallback = () => { image.hidden = true; image.closest('.active-promo-visual').dataset.hasImage = '0'; };
    image.addEventListener('error', fallback);
    if (image.complete && image.naturalWidth === 0) fallback();
});
