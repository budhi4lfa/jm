const printButton = document.querySelector('[data-report-print]');
const printLabel = document.querySelector('[data-report-print-label]');
const printStatus = document.querySelector('[data-report-print-status]');
const reportImages = [...document.querySelectorAll('[data-report-image]')];

const imageFallback = (image) => {
    image.hidden = true;
    const placeholder = image.parentElement.querySelector('.report-photo-placeholder');
    if (placeholder) placeholder.hidden = false;
};
reportImages.forEach(image => {
    image.addEventListener('error', () => imageFallback(image));
    if (image.complete && image.naturalWidth === 0) imageFallback(image);
});

if (printButton) {
    printButton.hidden = false;
    const reportFilters = document.querySelector('.report-filter-form');
    if (reportFilters) {
        const requireAppliedFilters = () => {
            printButton.disabled = true;
            printStatus.textContent = 'Filter diubah. Klik Terapkan filter untuk memperbarui laporan sebelum dicetak.';
        };
        reportFilters.addEventListener('input', requireAppliedFilters);
        reportFilters.addEventListener('change', requireAppliedFilters);
    }
    printButton.addEventListener('click', async () => {
        if (printButton.disabled) return;
        printButton.disabled = true;
        printLabel.textContent = 'Menyiapkan laporan…';
        printStatus.textContent = 'Menyiapkan gambar untuk dicetak…';
        try {
            await Promise.all(reportImages.map(image => image.decode().catch(() => imageFallback(image))));
            printStatus.textContent = 'Di dialog cetak, pilih printer atau Simpan sebagai PDF. Gunakan kertas A4 dan orientasi portrait.';
            window.print();
        } catch {
            printStatus.textContent = 'Buka menu Cetak pada browser untuk mencetak atau menyimpan laporan sebagai PDF.';
        } finally {
            printButton.disabled = false;
            printLabel.textContent = 'Cetak / Simpan PDF';
        }
    });
}
