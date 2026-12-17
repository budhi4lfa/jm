// A form with invalid input is shown as the result of a POST. Record it as a normal page,
// so the browser's Back button returns to the form instead of asking to resubmit it.
if (document.body.dataset.formPage) history.replaceState(history.state, '', document.body.dataset.formPage);

const navToggle = document.querySelector('.nav-toggle');
const publicNav = document.querySelector('#public-nav');

document.querySelectorAll('.about-hero-photo').forEach(image => {
    const fallback = () => { image.hidden = true; const hero = image.closest('.about-hero'); hero.dataset.aboutBackground = 'auto'; hero.dataset.aboutOverlay = '0'; };
    image.addEventListener('error', fallback);
    if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
});

document.querySelectorAll('.products-section-photo').forEach((image) => {
    const fallback = () => { image.hidden = true; image.closest('.products-section').dataset.productsBackground = 'auto'; };
    image.addEventListener('error', fallback);
    if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) fallback();
});

document.querySelectorAll('.home-promo-card .promo-card-photo').forEach((image) => {
    const fallback = () => { image.hidden = true; image.closest('.home-promo-card').dataset.background = 'auto'; };
    image.addEventListener('error', fallback);
    if (image.complete && image.naturalWidth === 0) fallback();
});

document.querySelectorAll('.category-visual img').forEach((image) => {
    image.addEventListener('error', () => { image.hidden = true; });
    image.addEventListener('load', () => { image.hidden = false; });
    if (image.getAttribute('src') && image.complete && image.naturalWidth === 0) image.hidden = true;
});

// Titles below the fold wait until they are scrolled into view.
if ('IntersectionObserver' in window) {
    const titles = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.remove('is-waiting');
        titles.unobserve(entry.target);
    }), {threshold: .5});
    document.querySelectorAll('.title-reveal').forEach((title) => {
        if (title.getBoundingClientRect().top < window.innerHeight) return;
        title.classList.add('is-waiting');
        titles.observe(title);
    });
}

if (navToggle && publicNav) {
    const mobile = window.matchMedia('(max-width: 780px)');

    const updateNavigation = (expanded) => {
        navToggle.hidden = !mobile.matches;
        navToggle.setAttribute('aria-expanded', String(expanded));
        publicNav.hidden = mobile.matches && !expanded;
    };

    updateNavigation(false);
    mobile.addEventListener('change', () => updateNavigation(false));
    navToggle.addEventListener('click', () => updateNavigation(publicNav.hidden));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && mobile.matches && !publicNav.hidden) {
            updateNavigation(false);
            navToggle.focus();
        }
    });
}

const contactForm = document.querySelector('[data-contact-form]');

if (contactForm) {
    const fields = [...contactForm.querySelectorAll('input[required], textarea[required]')];
    const button = contactForm.querySelector('button[type="submit"]');
    const buttonLabel = contactForm.querySelector('[data-contact-submit-label]');
    contactForm.noValidate = true;
    const validate = (field) => {
        const label = {name: 'nama lengkap', email: 'email', message: 'pesan'}[field.name];
        const length = field.value.trim().length;
        let error = '';
        if (!length) error = `Silakan isi ${label} Anda.`;
        else if (field.validity.typeMismatch) error = 'Masukkan alamat email yang valid, misalnya nama@contoh.com.';
        else if (field.minLength > 0 && length < field.minLength) error = `Isi ${label} minimal ${field.minLength} karakter.`;
        else if (field.value.length > field.maxLength) error = `Isi ${label} maksimal ${field.maxLength} karakter.`;
        const hint = document.getElementById(`${field.id}-error`);
        hint.textContent = error;
        hint.hidden = !error;
        field.setAttribute('aria-invalid', String(Boolean(error)));
        return !error;
    };
    const setSending = (sending) => {
        button.disabled = sending;
        buttonLabel.textContent = sending ? 'Mengirim…' : 'Kirim pesan';
    };
    fields.forEach(field => field.addEventListener('input', () => {
        if (field.getAttribute('aria-invalid') === 'true') validate(field);
    }));
    contactForm.addEventListener('submit', (event) => {
        const invalid = fields.filter(field => !validate(field));
        if (invalid.length) { event.preventDefault(); invalid[0].focus(); return; }
        setSending(true);
    });
    // The browser may restore this page with the button still disabled.
    window.addEventListener('pageshow', () => setSending(false));
    const result = contactForm.querySelector('[data-contact-status]');
    if (result) {
        result.scrollIntoView({block: 'center'});
        result.focus({preventScroll: true});
    }
}
