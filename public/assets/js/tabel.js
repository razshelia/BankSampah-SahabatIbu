/* Pencarian tabel. */
(function () {
    'use strict';

    const SVG_NS = 'http://www.w3.org/2000/svg';
    let seq = 0;

    function norm(s) {
        s = String(s || '').toLowerCase();
        return s.normalize ? s.normalize('NFD').replace(/[̀-ͯ]/g, '') : s;
    }

    function pasang(wrap) {
        if (wrap.dataset.cari || wrap.dataset.cariOk) return;
        const tabel = wrap.querySelector('table');
        if (!tabel || !tabel.tBodies.length) return;
        wrap.dataset.cariOk = '1';

        const id = 'cari-lokal-' + (++seq);
        const kotak = document.createElement('div');
        kotak.className = 'cari-tabel cari-lokal';
        kotak.setAttribute('role', 'search');

        const label = document.createElement('label');
        label.className = 'sr';
        label.htmlFor = id;
        label.textContent = 'Cari di tabel';

        const ikon = document.createElementNS(SVG_NS, 'svg');
        ikon.setAttribute('class', 'i');
        ikon.setAttribute('aria-hidden', 'true');
        const pakai = document.createElementNS(SVG_NS, 'use');
        pakai.setAttribute('href', '#i-search');
        ikon.appendChild(pakai);

        const input = document.createElement('input');
        input.type = 'search';
        input.id = id;
        input.maxLength = 80;
        input.placeholder = 'Cari di tabel...';
        input.autocomplete = 'off';
        input.setAttribute('enterkeyhint', 'search');

        const tombol = document.createElement('button');
        tombol.className = 'btn sm';
        tombol.type = 'button';
        tombol.textContent = 'Cari';

        const info = document.createElement('span');
        info.className = 'cari-info';
        info.setAttribute('aria-live', 'polite');

        kotak.appendChild(label);
        kotak.appendChild(ikon);
        kotak.appendChild(input);
        kotak.appendChild(tombol);
        kotak.appendChild(info);
        wrap.parentNode.insertBefore(kotak, wrap);

        function baris() {
            return Array.prototype.filter.call(tabel.tBodies[0].rows, function (r) {
                // Baris status tabel.
                return !(r.cells.length === 1 && r.cells[0].colSpan > 1);
            });
        }

        function saring() {
            const q = norm(input.value.trim());
            const semua = baris();
            let tampil = 0;
            semua.forEach(function (r) {
                const cocok = !q || norm(r.textContent).indexOf(q) !== -1;
                r.hidden = !cocok;
                if (cocok) tampil++;
            });
            info.textContent = !q || !semua.length ? ''
                : (tampil ? tampil + ' dari ' + semua.length + ' baris' : 'Tidak ada baris yang cocok');
            info.classList.toggle('kosong', !!q && semua.length > 0 && tampil === 0);
        }

        input.addEventListener('input', saring);
        tombol.addEventListener('click', saring);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && input.value) { input.value = ''; saring(); }
        });
    }

    /* Label kolom tabel. */
    function beriLabel(wrap) {
        const tabel = wrap.querySelector('table');
        if (!tabel || !tabel.tHead || !tabel.tHead.rows.length) return;
        const kepala = Array.prototype.map.call(
            tabel.tHead.rows[tabel.tHead.rows.length - 1].cells,
            function (th) { return th.textContent.replace(/\s+/g, ' ').trim(); }
        );
        Array.prototype.forEach.call(tabel.querySelectorAll('tbody tr, tfoot tr'), function (tr) {
            if (tr.cells.length !== kepala.length) return;
            Array.prototype.forEach.call(tr.cells, function (td, i) {
                if (kepala[i] && !td.hasAttribute('data-label')) td.setAttribute('data-label', kepala[i]);
            });
        });
    }

    function mulai() {
        Array.prototype.forEach.call(document.querySelectorAll('.tbl'), function (wrap) {
            beriLabel(wrap);
            pasang(wrap);
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai);
    else mulai();
    document.addEventListener('app:page-ready', mulai);
})();
