document.querySelectorAll('#daftar-layanan .service-list-media img').forEach(image => {
    const fallback = () => { image.hidden = true; image.closest('.service-list-media').dataset.hasImage = '0'; };
    image.addEventListener('error', fallback);
    if (image.complete && image.naturalWidth === 0) fallback();
});
