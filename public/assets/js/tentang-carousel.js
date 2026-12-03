(function () {
    'use strict';

    const carousel = document.querySelector('[data-tentang-carousel]');
    if (!carousel) return;

    const slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-tentang-slide]'));
    const previous = carousel.querySelector('[data-tentang-sebelumnya]');
    const next = carousel.querySelector('[data-tentang-berikutnya]');
    const status = carousel.querySelector('[data-tentang-status]');
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let active = 0;
    let timer = null;
    let inView = false;

    if (slides.length < 2 || !previous || !next || !status) return;

    function loadPhoto(index) {
        const image = slides[index].querySelector('img[data-src]');
        if (!image) return;
        image.setAttribute('src', image.getAttribute('data-src'));
        image.removeAttribute('data-src');
    }

    function show(index) {
        active = (index + slides.length) % slides.length;
        slides.forEach(function (slide, position) {
            const selected = position === active;
            slide.classList.toggle('is-active', selected);
            slide.setAttribute('aria-hidden', selected ? 'false' : 'true');
        });
        status.textContent = 'Foto ' + (active + 1) + ' dari ' + slides.length;
        loadPhoto(active);
        loadPhoto((active + 1) % slides.length);
    }

    function stop() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    function start() {
        stop();
        if (reducedMotion || document.hidden || !inView) return;
        timer = window.setInterval(function () {
            show(active + 1);
        }, 6000);
    }

    previous.addEventListener('click', function () {
        show(active - 1);
    });
    next.addEventListener('click', function () {
        show(active + 1);
    });
    carousel.addEventListener('mouseenter', stop);
    carousel.addEventListener('mouseleave', start);
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', function (event) {
        if (!carousel.contains(event.relatedTarget)) start();
    });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stop();
        else start();
    });

    show(0);
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            inView = entries[0].isIntersecting;
            if (inView) start();
            else stop();
        }, { threshold: 0.15 });
        observer.observe(carousel);
    } else {
        inView = true;
        start();
    }
})();
