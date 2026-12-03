/* Tab panel, bayangan kolom tabel lengket, dan hitung naik angka. Tanpa pustaka. */
(function () {
    'use strict';
    const kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function pasangTab(root) {
        if (root.dataset.tabSiap) return;
        const panel = Array.prototype.filter.call(root.children, function (el) { return el.hasAttribute('data-tab'); });
        if (panel.length < 2) return;
        root.dataset.tabSiap = '1';

        const bar = document.createElement('div');
        bar.className = 'tab-bar';
        bar.setAttribute('role', 'tablist');
        const seri = 't' + Math.random().toString(36).slice(2, 7);
        const tombol = [];

        panel.forEach(function (p, i) {
            const id = (p.getAttribute('data-tab-id') || String(i)).replace(/[^a-z0-9_-]/gi, '');
            p.classList.add('tab-panel');
            p.setAttribute('role', 'tabpanel');
            p.id = seri + '-p-' + id;
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'tab-btn';
            b.id = seri + '-b-' + id;
            b.setAttribute('role', 'tab');
            b.setAttribute('aria-controls', p.id);
            b.dataset.id = id;
            b.appendChild(document.createTextNode(p.getAttribute('data-tab')));
            const n = p.getAttribute('data-tab-n');
            if (n !== null && n !== '') {
                const s = document.createElement('span');
                s.className = 'tab-n';
                s.setAttribute('data-hitung', n);
                s.textContent = n;
                b.appendChild(s);
            }
            p.setAttribute('aria-labelledby', b.id);
            b.addEventListener('click', function () { pilih(i, true); });
            b.addEventListener('keydown', function (e) {
                const k = e.key;
                let j = i;
                if (k === 'ArrowRight') j = (i + 1) % panel.length;
                else if (k === 'ArrowLeft') j = (i - 1 + panel.length) % panel.length;
                else if (k === 'Home') j = 0;
                else if (k === 'End') j = panel.length - 1;
                else return;
                e.preventDefault();
                pilih(j, true);
                tombol[j].focus();
            });
            tombol.push(b);
            bar.appendChild(b);
        });
        root.insertBefore(bar, panel[0]);

        function pilih(idx, simpan) {
            panel.forEach(function (p, i) {
                const on = i === idx;
                p.hidden = !on;
                tombol[i].setAttribute('aria-selected', on ? 'true' : 'false');
                tombol[i].tabIndex = on ? 0 : -1;
            });
            if (simpan && window.history && history.replaceState) {
                try { history.replaceState(null, '', location.pathname + location.search + '#tab-' + tombol[idx].dataset.id); } catch (e) { /* abaikan */ }
            }
            window.dispatchEvent(new Event('resize'));
            ukurTabel();
        }

        let awal = 0, ketemu = false;
        panel.forEach(function (p, i) { if (!ketemu && p.getAttribute('data-aktif') === '1') { awal = i; ketemu = true; } });
        if (!ketemu) {
            const h = (location.hash || '').replace(/^#tab-/, '');
            tombol.forEach(function (b, i) { if (!ketemu && h && b.dataset.id === h) { awal = i; ketemu = true; } });
        }
        pilih(awal, false);
    }

    function ukurTabel() {
        document.querySelectorAll('#isi .tbl').forEach(function (w) {
            if (w.dataset.geserSiap !== '1') {
                w.dataset.geserSiap = '1';
                w.addEventListener('scroll', function () { w.classList.toggle('geser', w.scrollLeft > 2); }, { passive: true });
            }
            w.classList.toggle('geser', w.scrollLeft > 2);
        });
    }

    function hitungNaik() {
        if (kurangiGerak) return;
        document.querySelectorAll('[data-hitung]:not([data-hitung-siap])').forEach(function (el) {
            el.setAttribute('data-hitung-siap', '1');
            const tujuan = parseFloat(el.getAttribute('data-hitung'));
            if (!isFinite(tujuan)) return;
            const des = parseInt(el.getAttribute('data-desimal') || '0', 10) || 0;
            const awalan = el.getAttribute('data-awalan') || '';
            const akhiran = el.getAttribute('data-akhiran') || '';
            const teksAsli = el.textContent;
            let mulai = null;
            const dur = 900;
            function langkah(t) {
                if (mulai === null) mulai = t;
                const r = Math.min(1, (t - mulai) / dur);
                const e = 1 - Math.pow(1 - r, 3);
                el.textContent = awalan + (tujuan * e).toLocaleString('id-ID', { minimumFractionDigits: des, maximumFractionDigits: des }) + akhiran;
                if (r < 1) requestAnimationFrame(langkah); else el.textContent = teksAsli;
            }
            requestAnimationFrame(langkah);
        });
    }

    function animasiKatalog() {
        document.querySelectorAll('.katalog-animasi:not([data-animasi-katalog-siap])').forEach(function (grid) {
            grid.setAttribute('data-animasi-katalog-siap', '1');
            if (kurangiGerak) return;

            Array.prototype.forEach.call(grid.querySelectorAll('[data-harga-target]'), function (harga) {
                const target = parseFloat(harga.getAttribute('data-harga-target'));
                const desimal = parseInt(harga.getAttribute('data-harga-decimals') || '0', 10);
                const targetSen = Math.round(target * 100);
                if (!isFinite(target) || target <= 0 || !Number.isSafeInteger(targetSen)) return;

                const satuan = harga.getAttribute('data-satuan') || '';
                const format = new Intl.NumberFormat('id-ID', {
                    minimumFractionDigits: desimal,
                    maximumFractionDigits: desimal,
                });
                const jumlahLangkah = Math.ceil(targetSen / 10000);
                const durasi = Math.min(3900, Math.max(500, Math.round(350 + target * 0.35)));
                let mulai = null;
                harga.textContent = 'Rp ' + format.format(0) + '/' + satuan;

                function hitungHarga(waktu) {
                    if (mulai === null) mulai = waktu;
                    const progres = Math.min(1, (waktu - mulai) / durasi);
                    const langkahSelesai = Math.floor(progres * jumlahLangkah);
                    const nilaiSen = progres === 1 ? targetSen : Math.min(targetSen, langkahSelesai * 10000);
                    harga.textContent = 'Rp ' + format.format(nilaiSen / 100) + '/' + satuan;
                    if (progres < 1) requestAnimationFrame(hitungHarga);
                }

                requestAnimationFrame(hitungHarga);
            });

            Array.prototype.forEach.call(grid.querySelectorAll('.garis polyline'), function (garis) {
                const panjang = garis.getTotalLength();
                garis.style.strokeDasharray = String(panjang);
                garis.style.strokeDashoffset = String(panjang);
                garis.animate(
                    [{ strokeDashoffset: String(panjang) }, { strokeDashoffset: '0' }],
                    { duration: 2000, easing: 'ease-in-out', fill: 'forwards' }
                );
            });
        });
    }

    function mulai() {
        document.querySelectorAll('[data-tabs]').forEach(pasangTab);
        ukurTabel();
        hitungNaik();
        animasiKatalog();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai);
    else mulai();
    document.addEventListener('app:page-ready', mulai);
    window.addEventListener('resize', ukurTabel);
})();
