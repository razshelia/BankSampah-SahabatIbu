(function () {
    'use strict';

    var sumber = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

    function gambar() {
        if (!window.turnstile) {
            return;
        }
        document.querySelectorAll('[data-turnstile]').forEach(function (kotak) {
            if (kotak.dataset.sudahDigambar) {
                return;
            }
            kotak.dataset.sudahDigambar = '1';
            window.turnstile.render(kotak, {
                sitekey: kotak.dataset.sitekey,
                language: 'id',
                theme: 'auto'
            });
        });
    }

    if (window.turnstile) {
        gambar();
        return;
    }

    var skrip = document.querySelector('script[data-turnstile-api]');
    if (!skrip) {
        skrip = document.createElement('script');
        skrip.src = sumber;
        skrip.async = true;
        skrip.setAttribute('data-turnstile-api', '1');
        document.head.appendChild(skrip);
    }
    skrip.addEventListener('load', gambar);
})();
