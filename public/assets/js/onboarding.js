/* Halaman onboarding: gerak masuk halus tanpa menyembunyikan isi halaman, kartu fitur tombol "?", transisi 3D, pintu 3D. */
(function () {
    'use strict';

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var AM_OUT = 'cubic-bezier(.42,0,0,1)';
    var AM_TAIL = 'cubic-bezier(.42,0,.356,1)';
    var root = document.documentElement;
    var hidup = !reduced.matches && typeof Element.prototype.animate === 'function';

    function $(s, c) { return (c || document).querySelector(s); }
    function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

    /* ---------- gerak masuk (tetap tampil walau belum tergulir) ---------- */
    function masuk(el, delay, dur, jarak) {
        if (!el || el.classList.contains('masuk')) { return; }
        el.classList.add('masuk');
        if (!hidup) { return; }
        el.animate([
            { opacity: .35, transform: 'translateY(' + (jarak || 24) + 'px)' },
            { opacity: 1, transform: 'none' }
        ], { duration: dur || 650, delay: delay || 0, easing: AM_OUT, fill: 'backwards' });
    }

    function pantau() {
        var daftar = $$('[data-in]');
        if (!('IntersectionObserver' in window)) { daftar.forEach(function (e) { e.classList.add('masuk'); }); return; }
        var io = new IntersectionObserver(function (es) {
            var batch = es.filter(function (e) { return e.isIntersecting; });
            batch.forEach(function (e, i) {
                masuk(e.target, i * 90, 620);
                io.unobserve(e.target);
            });
        }, { threshold: .08 });
        daftar.forEach(function (e) { io.observe(e); });
    }

    /* ---------- tombol "?" dan kartu fitur ---------- */
    function fitur() {
        var tombol = $('#tanda'), panel = $('#fitur'), pemicu = $('[data-tanya-trigger]'), petunjuk = $('[data-tanya-petunjuk]');
        if (!tombol || !panel) { return; }
        var kartu = $$('.onb-fitur-kartu', panel);
        var terbuka = !panel.hidden, tutupTimer = 0;

        function perbaruiTeks() {
            if (petunjuk) {
                petunjuk.textContent = terbuka ? 'Klik lagi untuk menyembunyikan' : 'Klik untuk melihat 5 layanan utama';
            }
        }

        function buka() {
            clearTimeout(tutupTimer);
            terbuka = true;
            panel.hidden = false;
            tombol.setAttribute('aria-expanded', 'true');
            root.classList.add('fitur-buka');
            perbaruiTeks();
            if (!hidup) { return; }
            kartu.forEach(function (k, i) {
                k.getAnimations().forEach(function (a) { a.cancel(); });
                k.animate([
                    { opacity: 0, transform: 'translateY(18px) scale(.96)' },
                    { opacity: 1, transform: 'none' }
                ], { duration: 480, delay: i * 55, easing: AM_OUT, fill: 'backwards' });
            });
        }

        function tutup() {
            if (!terbuka) { return; }
            terbuka = false;
            tombol.setAttribute('aria-expanded', 'false');
            perbaruiTeks();
            if (!hidup) { root.classList.remove('fitur-buka'); panel.hidden = true; return; }
            kartu.forEach(function (k, i) {
                k.animate([
                    { opacity: 1, transform: 'none' },
                    { opacity: 0, transform: 'translateY(12px) scale(.97)' }
                ], { duration: 220, delay: (kartu.length - 1 - i) * 30, easing: AM_TAIL, fill: 'forwards' });
            });
            tutupTimer = setTimeout(function () {
                kartu.forEach(function (k) { k.getAnimations().forEach(function (a) { a.cancel(); }); });
                root.classList.remove('fitur-buka');
                if (!terbuka) { panel.hidden = true; }
            }, 220 + kartu.length * 30 + 30);
        }

        root.classList.toggle('fitur-buka', terbuka);
        perbaruiTeks();
        (pemicu || tombol).addEventListener('click', function (e) {
            if (pemicu && e.target === tombol) { return; }
            terbuka ? tutup() : buka();
        });
        if (pemicu) {
            tombol.addEventListener('click', function () { terbuka ? tutup() : buka(); });
        }
    }

    /* ---------- mesin info 3D: ketuk untuk mengeluarkan Info Sahabat Ibu ---------- */
    function infoDispenser() {
        var stage = $('[data-info-panggung]');
        var mesin = $('.onb-sambung', stage);
        var tombol = $('[data-info-buka]', stage);
        var teksTombol = $('[data-info-tombol-teks]', stage);
        var tutupBtn = $('[data-info-tutup]', stage);
        if (!stage) { return; }
        var terbuka = false;

        function bukaInfo(picuMesin) {
            if (!terbuka) {
                terbuka = true;
                stage.classList.add('info-terbuka');
                if (tombol) { tombol.setAttribute('aria-expanded', 'true'); }
                if (teksTombol) { teksTombol.textContent = 'Ketuk mesin untuk info lain'; }
            }
            if (picuMesin && window.Hiasan3D && window.Hiasan3D.ketukSambung) {
                window.Hiasan3D.ketukSambung();
            }
        }

        function tutupInfo() {
            if (!terbuka) { return; }
            terbuka = false;
            stage.classList.remove('info-terbuka');
            if (tombol) { tombol.setAttribute('aria-expanded', 'false'); }
            if (teksTombol) { teksTombol.textContent = 'Ketuk mesin untuk buka Info Sahabat Ibu'; }
            if (window.Hiasan3D && window.Hiasan3D.resetSambung) {
                window.Hiasan3D.resetSambung();
            }
        }

        if (mesin) {
            mesin.addEventListener('model3d:klik', function () { bukaInfo(false); });
        }
        if (tombol) {
            tombol.addEventListener('click', function () { bukaInfo(true); });
        }
        if (tutupBtn) {
            tutupBtn.addEventListener('click', tutupInfo);
        }
        $$('a[href="#info"]').forEach(function (link) {
            link.addEventListener('click', function () { bukaInfo(true); });
        });
        if (window.location.hash === '#info') {
            bukaInfo(false);
        }
    }

    /* ---------- sudut halus model 3D saat halaman digulir ---------- */
    function transisi() {
        var stage = $('.onb-info-panggung');
        if (!stage) { return; }
        var ticking = false;

        function ukur() {
            ticking = false;
            var mulai = window.innerHeight * .85;
            var akhir = -window.innerHeight * .25;
            var posisi = stage.getBoundingClientRect().top;
            var p = Math.max(0, Math.min(1, (mulai - posisi) / (mulai - akhir)));
            if (window.Hiasan3D) { window.Hiasan3D.transisi(p); }
        }

        function jadwalkan() {
            if (ticking) { return; }
            ticking = true;
            requestAnimationFrame(ukur);
        }

        window.addEventListener('scroll', jadwalkan, { passive: true });
        window.addEventListener('resize', jadwalkan);
        ukur();
    }

    /* ---------- pintu 3D membuka saat Ibu mendekati tombol masuk ---------- */
    function pintu() {
        var kotak = $('.onb-pintu');
        if (!kotak) { return; }
        var buka = function () { if (window.Hiasan3D) { window.Hiasan3D.pintu(kotak, true); } };
        var tutup = function () { if (window.Hiasan3D) { window.Hiasan3D.pintu(kotak, false); } };
        $$('[data-pintu]').forEach(function (a) {
            a.addEventListener('pointerenter', buka);
            a.addEventListener('pointerleave', tutup);
            a.addEventListener('focus', buka);
            a.addEventListener('blur', tutup);
            a.addEventListener('pointerdown', buka);
        });
    }

    /* ---------- label petunjuk pada kotak 3D hilang setelah dicoba ---------- */
    document.addEventListener('model3d:klik', function (e) {
        var kotak = e.target.closest ? e.target.closest('.kotak-3d') : null;
        var l = kotak && kotak.querySelector('.onb-label');
        if (l) { l.classList.add('selesai'); }
    });

    function mulai() {
        if (hidup) { root.classList.add('gerak'); }
        pantau(); fitur(); infoDispenser(); transisi(); pintu();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', mulai); } else { mulai(); }
})();
