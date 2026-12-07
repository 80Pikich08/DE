'use strict';

document.documentElement.classList.add('js');

const menuButton = document.querySelector('.burger');
const siteNav = document.getElementById('site-nav');

if (menuButton && siteNav) {
    function toggleMenu(open) {
        menuButton.setAttribute('aria-expanded', String(open));
        siteNav.classList.toggle('is-open', open);
    }

    menuButton.addEventListener('click', () => {
        toggleMenu(menuButton.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && siteNav.classList.contains('is-open')) {
            toggleMenu(false);
            menuButton.focus();
        }
    });
}

const carousel = document.querySelector('[data-carousel]');
if (carousel) {
    const slides = Array.from(carousel.querySelectorAll('.slide'));
    const dots = Array.from(carousel.querySelectorAll('[data-slide]'));
    const pauseButton = carousel.querySelector('[data-pause]');
    let active = 0;
    let timer;
    let paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function showSlide(index) {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            slide.classList.toggle('is-active', position === active);
            slide.setAttribute('aria-hidden', String(position !== active));
            dots[position].setAttribute('aria-pressed', String(position === active));
        });
    }

    function resetTimer() {
        clearInterval(timer);
        if (!paused) timer = setInterval(() => showSlide(active + 1), 3000);
        pauseButton.textContent = paused ? 'Продолжить' : 'Пауза';
    }

    for (const button of carousel.querySelectorAll('[data-step]')) {
        button.addEventListener('click', () => {
            showSlide(active + Number(button.dataset.step));
            resetTimer();
        });
    }

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            resetTimer();
        });
    });

    pauseButton.addEventListener('click', () => {
        paused = !paused;
        resetTimer();
    });
    resetTimer();
}

const phone = document.querySelector('[data-phone]');
if (phone) {
    const onlyDigits = (value) => value.replace(/[^0-9]/g, '');

    function formattedPhone(value) {
        const digits = onlyDigits(value).slice(0, 12);
        const prefixLength = Math.max(0, digits.length - 10);
        const prefix = digits.slice(0, prefixLength);
        const national = digits.slice(prefixLength);
        let result = prefix === '' ? '' : prefix === '8' ? '8' : '+' + prefix + ' ';
        if (national.length <= 3) return result + national;
        result += '(' + national.slice(0, 3) + ')' + national.slice(3, 6);
        if (national.length > 6) result += '-' + national.slice(6, 8);
        if (national.length > 8) result += '-' + national.slice(8, 10);
        return result;
    }

    phone.addEventListener('input', () => {
        const value = phone.value;
        const digitCount = onlyDigits(value.slice(0, phone.selectionStart)).length;
        phone.value = formattedPhone(value);
        if (digitCount === 0) {
            phone.setSelectionRange(0, 0);
            return;
        }

        let digitsSeen = 0;
        for (let offset = 0; offset < phone.value.length; offset++) {
            if (/[0-9]/.test(phone.value[offset])) digitsSeen++;
            if (digitsSeen === digitCount) {
                phone.setSelectionRange(offset + 1, offset + 1);
                break;
            }
        }
    });

    phone.addEventListener('keydown', (event) => {
        if (event.key !== 'Backspace' || phone.selectionStart !== phone.selectionEnd) return;
        let caret = phone.selectionStart;
        while (caret > 0 && /[^0-9]/.test(phone.value[caret - 1])) caret--;
        phone.setSelectionRange(caret, caret);
    });

    if (phone.value !== '') phone.value = formattedPhone(phone.value);
}
