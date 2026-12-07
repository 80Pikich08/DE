'use strict';

const menuButton = document.querySelector('.menu-button');
const menu = document.querySelector('#site-nav');

if (menuButton && menu) {
    function setMenu(open) {
        menuButton.setAttribute('aria-expanded', String(open));
        menu.classList.toggle('is-open', open);
    }

    menuButton.addEventListener('click', () => setMenu(!menu.classList.contains('is-open')));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.classList.contains('is-open')) {
            setMenu(false);
            menuButton.focus();
        }
    });
}

function formatPhone(value) {
    let digits = value.replace(/\D/g, '');
    if (!digits) return '';
    digits = (/^[78]/.test(digits) ? digits.slice(1) : digits).slice(0, 10);
    let phone = '8';
    if (digits.length) phone += '(' + digits.slice(0, 3);
    if (digits.length > 3) phone += ')' + digits.slice(3, 6);
    if (digits.length > 6) phone += '-' + digits.slice(6, 8);
    if (digits.length > 8) phone += '-' + digits.slice(8);
    return phone;
}

for (const field of document.querySelectorAll('[data-phone-mask]')) {
    field.addEventListener('input', () => {
        const masked = formatPhone(field.value);
        if (field.value !== masked) field.value = masked;
    });
    field.addEventListener('paste', event => {
        const value = event.clipboardData?.getData('text');
        if (value) {
            event.preventDefault();
            field.value = formatPhone(value);
        }
    });
}

const carousel = document.querySelector('#portal-slider');
const pause = carousel?.querySelector('.slider-pause');
if (carousel && pause && window.bootstrap) {
    const rotating = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const slider = bootstrap.Carousel.getOrCreateInstance(carousel, { interval: 5000, pause: false });
    function setRotation(run) {
        if (run) slider.cycle();
        else slider.pause();
        pause.setAttribute('aria-pressed', String(!run));
        pause.setAttribute('aria-label', run ? 'Пауза' : 'Продолжить слайдер');
    }
    setRotation(rotating);
    pause.addEventListener('click', () => setRotation(pause.getAttribute('aria-pressed') === 'true'));
}

const type = document.querySelector('#document_type_id');
const hint = document.querySelector('#document-type-hint');
if (type && hint) {
    function showHint() {
        hint.textContent = type.selectedOptions[0]?.dataset.hint ?? '';
        hint.hidden = !hint.textContent;
    }
    showHint();
    type.addEventListener('change', showHint);
}

for (const button of document.querySelectorAll('.notice-dismiss')) {
    button.addEventListener('click', () => button.closest('.notice')?.remove());
}
