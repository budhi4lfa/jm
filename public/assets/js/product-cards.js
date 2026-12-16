document.querySelectorAll('#produk .product-visual img').forEach(image => {
    const fallback = () => { image.hidden = true; image.closest('[data-product-image]').dataset.productImage = '0'; };
    image.addEventListener('error', fallback);
    if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
});
