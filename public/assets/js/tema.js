(function () {
    'use strict';

    var kunci = 'tema-sahabat-ibu';
    var tombol = document.querySelectorAll('[data-theme-toggle]');

    function temaAktif() {
        return document.documentElement.dataset.tema === 'terang' ? 'terang' : 'gelap';
    }

    function segarkanTombol() {
        var terang = temaAktif() === 'terang';
        tombol.forEach(function (item) {
            var label = terang ? 'Aktifkan tema gelap' : 'Aktifkan tema terang';
            item.setAttribute('aria-label', label);
            item.setAttribute('title', label);
            item.setAttribute('aria-pressed', String(terang));
        });
    }

    tombol.forEach(function (item) {
        item.addEventListener('click', function () {
            var tema = temaAktif() === 'terang' ? 'gelap' : 'terang';
            if (tema === 'terang') {
                document.documentElement.dataset.tema = tema;
            } else {
                delete document.documentElement.dataset.tema;
            }
            try {
                localStorage.setItem(kunci, tema);
            } catch (error) {
                console.warn('Preferensi tema tidak dapat disimpan di browser.', error);
            }
            segarkanTombol();
        });
    });

    segarkanTombol();
})();