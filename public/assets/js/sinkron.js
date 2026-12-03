/* Sinkronisasi form 3D. */
(function () {
    'use strict';

    const rp = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
    const alat3d = function () { return window.ALAT || null; };

    // Tombol alat.
    document.addEventListener('click', function (e) {
        const b = e.target.closest ? e.target.closest('.alat .key') : null;
        if (!b || !alat3d()) { return; }
        const a = b.closest('.alat');
        if (a && a.dataset.alat) { alat3d().pulse(a.dataset.alat); }
    });

    // Isian rupiah.
    document.addEventListener('rupiah', function (e) {
        const w = e.target, n = e.detail || 0, id = w.dataset.nama;
        document.querySelectorAll('[data-ikut-rp="' + id + '"]').forEach(function (el) {
            el.textContent = n > 0 ? rp(n) : (el.dataset.kosong || 'Belum diisi');
            el.classList.toggle('kosong', n <= 0);
        });
        if (w.dataset.draf && alat3d()) { alat3d().set(w.dataset.draf, n); }
    });

    // Teks layar form.
    function nilai(scope, nm) {
        const els = scope.querySelectorAll('[name="' + nm + '"]');
        if (!els.length) { return ''; }
        if (els[0].type === 'radio') {
            const c = scope.querySelector('[name="' + nm + '"]:checked');
            return c ? c.value : '';
        }
        return (els[0].value || '').trim();
    }

    function peta(el, v) {
        if (!el.dataset.peta) { return v; }
        let out = v;
        el.dataset.peta.split('|').forEach(function (p) {
            const kv = p.split('=');
            if (kv[0] === v) { out = kv[1]; }
        });
        return out;
    }

    function segarkan(scope) {
        scope.querySelectorAll('[data-ikut]').forEach(function (el) {
            const v = peta(el, nilai(scope, el.dataset.ikut));
            el.textContent = v || el.dataset.kosong || '-';
            el.classList.toggle('kosong', !v);
        });
        scope.querySelectorAll('[data-ikut-alamat]').forEach(function (el) {
            const umum = nilai(scope, 'kategori') === 'umum';
            let t;
            if (umum) {
                t = nilai(scope, 'alamat');
            } else {
                const b = nilai(scope, 'blok'), n = nilai(scope, 'nomor_rumah');
                t = (b || n) ? ('Blok ' + (b || '?') + ' No. ' + (n || '?')) : '';
            }
            el.textContent = t || el.dataset.kosong || 'Alamat belum diisi';
            el.classList.toggle('kosong', !t);
        });
    }

    function pasang() {
        // Sinkronkan nilai awal.
        document.querySelectorAll('[data-rupiah]').forEach(function (w) {
            const i = w.querySelector('input');
            w.dispatchEvent(new CustomEvent('rupiah', { bubbles: true, detail: parseInt((i && i.value) || '0', 10) || 0 }));
        });
        document.querySelectorAll('.alat').forEach(function (scope) {
            if (!scope.querySelector('[data-ikut],[data-ikut-alamat]')) { return; }
            const f = function () { segarkan(scope); };
            scope.addEventListener('input', f);
            scope.addEventListener('change', f);
            f();
        });
    }

    document.addEventListener('app:page-ready', pasang);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasang, { once: true });
    } else {
        pasang();
    }
})();
