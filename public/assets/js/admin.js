// A form with invalid input is shown as the result of a POST. Record it as a normal page,
// so the browser's Back button returns to the form instead of asking to resubmit it.
if (document.body.dataset.formPage) history.replaceState(history.state, '', document.body.dataset.formPage);

const passwordToggle = document.querySelector('[data-password-toggle]');
const password = document.querySelector('#admin-password');

if (passwordToggle && password) {
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

const adminMenu = document.querySelector('[data-admin-menu]');
const sidebar = document.querySelector('#admin-sidebar');

document.querySelectorAll('[data-link-editor]').forEach((panel) => {
    const form = panel.closest('form');
    const name = form.elements.namedItem(panel.dataset.nameField);
    const input = panel.querySelector('[data-content-slug]');
    const summary = panel.closest('details').querySelector('[data-link-summary]');
    const update = () => {
        const example = (name?.value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, input.maxLength).replace(/-+$/g, '');
        input.placeholder = example || 'Dibuat otomatis saat disimpan';
        summary.textContent = input.value.trim() || 'Dibuat otomatis';
    };
    name?.addEventListener('input', update);
    input.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-location-editor]').forEach((panel) => {
    const input = panel.querySelector('[data-map-coordinates]');
    const feedback = panel.querySelector('[data-map-feedback]');
    const check = panel.querySelector('[data-map-check]');
    const update = () => {
        const value = input.value.trim();
        const match = value.match(/^([+-]?\d{1,3}(?:\.\d+)?)\s*,\s*([+-]?\d{1,3}(?:\.\d+)?)$/);
        const valid = value.length <= 100 && match && Math.abs(Number(match[1])) <= 90 && Math.abs(Number(match[2])) <= 180;
        check.hidden = !valid;
        input.setCustomValidity('');
        input.removeAttribute('aria-invalid');
        if (!value) {
            check.removeAttribute('href');
            feedback.textContent = 'Titik lokasi belum diisi. Petunjuk arah tetap menggunakan alamat yang tersimpan.';
        } else if (valid) {
            check.href = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${match[1]},${match[2]}`)}`;
            feedback.textContent = 'Format sudah benar. Cek titik di peta sebelum menyimpan.';
        } else {
            check.removeAttribute('href');
            input.setCustomValidity('Tempel dua angka lokasi, misalnya -8.172357, 113.700302. Gunakan titik untuk angka desimal.');
            input.setAttribute('aria-invalid', 'true');
            feedback.textContent = 'Format belum sesuai. Salin pasangan angka dari Google Maps, bukan tautan bagikannya.';
        }
    };
    input.addEventListener('input', update);
    update();
});

const promoSchedule = document.querySelector('[data-promo-schedule]');
if (promoSchedule) {
    const form = promoSchedule.closest('form');
    const start = form.elements.namedItem('starts_at');
    const end = form.elements.namedItem('ends_at');
    const timezone = form.elements.namedItem('input_timezone').value;
    // Format the entered wall time without applying the browser's own timezone.
    const formatter = new Intl.DateTimeFormat('id-ID', {dateStyle: 'long', timeStyle: 'short', hourCycle: 'h23', timeZone: 'UTC'});
    const update = () => {
        end.setCustomValidity('');
        if (!start.value || !end.value) {
            promoSchedule.textContent = 'Pilih tanggal dan jam mulai serta berakhirnya promo.';
            return;
        }
        const first = new Date(`${start.value}Z`);
        const last = new Date(`${end.value}Z`);
        if (!Number.isFinite(first.getTime()) || !Number.isFinite(last.getTime())) return;
        if (last <= first) {
            end.setCustomValidity('Waktu berakhir harus setelah waktu mulai promo.');
            promoSchedule.textContent = 'Periksa jadwal: waktu berakhir harus setelah waktu mulai promo.';
            return;
        }
        promoSchedule.textContent = `${formatter.format(first)} sampai ${formatter.format(last)} ${timezone}.`;
    };
    start.addEventListener('input', update);
    end.addEventListener('input', update);
    update();
}

const priceSaving = document.querySelector('[data-price-saving]');
if (priceSaving) {
    const form = priceSaving.closest('form');
    const product = form.elements.namedItem('product_id');
    const promoPrice = form.elements.namedItem('promo_price');
    const help = priceSaving.textContent;
    const rupiah = (value) => {
        const text = value.trim().replace(/^Rp\.?\s*/i, '');
        return /^(?:[1-9]\d{0,8}|[1-9]\d{0,2}(?:\.\d{3}){1,2})$/.test(text) ? Number(text.replaceAll('.', '')) : 0;
    };
    const update = () => {
        const normal = Number(product.selectedOptions[0]?.dataset.price || 0);
        const promo = rupiah(promoPrice.value);
        promoPrice.setCustomValidity(normal && promo && promo >= normal ? 'Harga promo harus lebih rendah dari harga normal.' : '');
        priceSaving.textContent = normal && promo && promo < normal
            ? `Di website tampil: Hemat ${Math.floor((normal - promo) * 100 / normal)}%.` : help;
    };
    [product, promoPrice].forEach((field) => field.addEventListener('input', update));
    update();
}

// Filtering only hides products, so ticks in other categories are kept and still saved.
const pickFilter = document.querySelector('[data-pick-filter]');
if (pickFilter) {
    const form = pickFilter.closest('form');
    const search = pickFilter.querySelector('#pick-search');
    const category = pickFilter.querySelector('#pick-category');
    const update = () => {
        const text = search.value.trim().toLowerCase();
        let found = 0;
        form.querySelectorAll('[data-pick-group]').forEach((group) => {
            let visible = 0;
            group.querySelectorAll('[data-pick-name]').forEach((item) => {
                item.hidden = !item.dataset.pickName.toLowerCase().includes(text);
                visible += item.hidden ? 0 : 1;
            });
            group.hidden = visible === 0 || (category.value !== '' && category.value !== group.dataset.pickGroup);
            found += group.hidden ? 0 : visible;
        });
        form.querySelector('[data-pick-empty]').hidden = found > 0;
        pickFilter.querySelector('[data-pick-count]').textContent = `${form.querySelectorAll('[name="products[]"]:checked:not(:disabled)').length} barang dicentang`;
    };
    search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
    [search, category, form].forEach((element) => element.addEventListener(element === search ? 'input' : 'change', update));
    pickFilter.hidden = false;
    update();
}

document.querySelectorAll('[data-admin-submit]').forEach((form) => {
    const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
    const captions = submitButtons.map((button) => button.textContent);
    form.addEventListener('invalid', (event) => {
        let details = event.target.closest('details');
        while (details) {
            details.open = true;
            details = details.parentElement.closest('details');
        }
    }, true);
    form.addEventListener('submit', (event) => {
        if (form.getAttribute('aria-busy') === 'true') {
            event.preventDefault();
            return;
        }
        form.setAttribute('aria-busy', 'true');
        submitButtons.forEach((button) => {
            button.disabled = true;
            button.textContent = 'Menyimpan…';
        });
    });
    window.addEventListener('pageshow', () => {
        form.removeAttribute('aria-busy');
        submitButtons.forEach((button, index) => {
            button.disabled = false;
            button.textContent = captions[index];
        });
    });
});

document.querySelectorAll('[data-image-input]').forEach((input) => {
    let previewUrl;
    let selection = 0;
    input.addEventListener('change', async () => {
        const current = ++selection;
        const preview = input.parentElement.querySelector('[data-image-preview]');
        const feedback = input.parentElement.querySelector('[data-image-quality]');
        const file = input.files[0];
        if (feedback) feedback.textContent = '';
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        preview.hidden = true;
        input.setCustomValidity('');
        if (!file) return;
        if (file.size > 3 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            input.setCustomValidity('Pilih JPG, PNG, atau WebP maksimal 3 MB.');
            input.reportValidity();
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        try {
            const bitmap = await createImageBitmap(file);
            if (current !== selection) { bitmap.close(); return; }
            const minWidth = Number(input.dataset.minWidth || 0);
            const minHeight = Number(input.dataset.minHeight || 0);
            const small = bitmap.width < minWidth || bitmap.height < minHeight;
            if (feedback) feedback.textContent = `${bitmap.width} × ${bitmap.height} piksel. ${small ? `Terlalu kecil. Gunakan minimal ${minWidth} × ${minHeight} piksel.` : 'Resolusi memenuhi ketentuan. Kualitas asli akan dipertahankan.'}`;
            input.setCustomValidity(small ? `Pilih gambar minimal ${minWidth} × ${minHeight} piksel.` : '');
            bitmap.close();
        } catch {
            if (current === selection) {
                input.setCustomValidity('Gambar tidak dapat dibaca. Pilih berkas JPG, PNG, atau WebP yang valid.');
                if (feedback) feedback.textContent = 'Gambar tidak dapat dibaca.';
            }
        }
    });
    if (input.dataset.sectionQuality) {
        const rules = JSON.parse(input.dataset.sectionQuality);
        const section = input.form.elements.namedItem('section_key');
        const updateQuality = () => {
            const quality = rules[section?.value] || rules.default;
            input.dataset.minWidth = String(quality.width);
            input.dataset.minHeight = String(quality.height);
            input.parentElement.querySelector('[data-image-requirements]').textContent = `Minimal ${quality.width} × ${quality.height} piksel. ${quality.recommended}. Gambar asli disimpan tanpa mengecilkan resolusi.`;
            if (input.files.length) input.dispatchEvent(new Event('change'));
        };
        section?.addEventListener('change', updateQuality);
        updateQuality();
    }
});

const reviewStatus = document.querySelector('[data-review-status]');
if (reviewStatus) {
    const updateReview = () => {
        const targets = document.querySelector('[data-revision-targets]');
        if (targets) {
            targets.hidden = reviewStatus.value !== 'needs_revision';
            targets.disabled = targets.hidden;
        }
        document.querySelector('#public-note').required = ['needs_revision', 'rejected'].includes(reviewStatus.value) || reviewStatus.dataset.reopenReason === '1';
    };
    reviewStatus.addEventListener('change', updateReview);
    updateReview();
}

const vendorAdminForm = document.querySelector('[data-vendor-admin-form]');
if (vendorAdminForm) {
    const list = vendorAdminForm.querySelector('[data-vendor-admin-products]');
    const template = vendorAdminForm.querySelector('[data-vendor-admin-template]');
    const add = vendorAdminForm.querySelector('[data-vendor-admin-add]');
    const message = vendorAdminForm.querySelector('[data-vendor-admin-message]');
    let next = Math.max(-1, ...[...list.querySelectorAll('input[name$="[id]"]')].map(input => Number(input.name.match(/products\[(\d+)\]/)?.[1] || 0))) + 1;
    const update = () => { add.disabled = list.children.length >= 10; };
    add.addEventListener('click', () => {
        if (list.children.length >= 10) return;
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__SLOT__', String(next++)));
        message.textContent = 'Produk baru ditambahkan. Lengkapi data dan fotonya.';
        update();
    });
    list.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-vendor-admin-remove]');
        if (!remove) return;
        if (list.children.length <= 1) {
            message.textContent = 'Pengajuan harus memiliki minimal satu produk.';
            return;
        }
        remove.closest('[data-vendor-admin-product]').remove();
        message.textContent = 'Produk dikeluarkan dari formulir. Perubahan berlaku setelah disimpan.';
        update();
    });
    update();
}

const newPassword = document.querySelector('#new-password');
const confirmPassword = document.querySelector('#password-confirm');
if (newPassword && confirmPassword) {
    const checkPassword = () => confirmPassword.setCustomValidity(newPassword.value === confirmPassword.value ? '' : 'Konfirmasi kata sandi tidak sama.');
    newPassword.addEventListener('input', checkPassword);
    confirmPassword.addEventListener('input', checkPassword);
}

if (adminMenu && sidebar) {
    const mobile = window.matchMedia('(max-width: 800px)');
    const updateMenu = (open) => {
        adminMenu.hidden = !mobile.matches;
        adminMenu.setAttribute('aria-expanded', String(open));
        sidebar.hidden = mobile.matches && !open;
    };

    updateMenu(false);
    mobile.addEventListener('change', () => updateMenu(false));
    adminMenu.addEventListener('click', () => updateMenu(sidebar.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && !sidebar.hidden) {
            updateMenu(false);
            adminMenu.focus();
        }
    });
}

document.querySelectorAll('[data-selection]').forEach((form) => {
    const boxes = [...form.querySelectorAll('[data-select-item]')];
    const all = form.querySelector('[data-select-all] input');
    const button = form.querySelector('[data-delete-selected]');
    const update = () => {
        const count = boxes.filter((box) => box.checked).length;
        all.checked = count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
        button.disabled = count === 0;
        button.textContent = count ? `Hapus ${count} ${form.dataset.selection} yang dipilih` : 'Hapus yang dipilih';
    };
    form.querySelector('[data-select-all]').hidden = false;
    all.addEventListener('change', () => {
        boxes.forEach((box) => { box.checked = all.checked; });
        update();
    });
    boxes.forEach((box) => box.addEventListener('change', update));
    // The browser may restore earlier choices when returning to this page.
    window.addEventListener('pageshow', update);
    update();
});
