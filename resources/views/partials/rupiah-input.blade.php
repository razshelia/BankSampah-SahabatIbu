{{--
    Isian nominal rupiah dengan pintasan (hanya angka, tidak bisa minus).
    Tampil sebagai layar angka + papan tombol (gaya panel alat, lihat public/assets/alat.css).
    Variabel: $id, $name, $label, $step (kelipatan tombol +/−), $max (opsional, nilai pintasan maksimum), $value (opsional),
              $placeholder (opsional), $maxLabel (opsional, teks tombol "isi maksimum"),
              $draf (opsional: kunci alat 3D yang ikut menampilkan angka ini, mis. 'capit').
    Setiap perubahan mengirim event 'rupiah' (detail = angka) yang ditangkap public/assets/js/sinkron.js.
--}}
@php
    $rpValue = old($name, $value ?? '');
    $rpStep = (int) ($step ?? 1000);
    $rpDecimals = ! empty($decimals);
@endphp
<div class="rp-field">
    <label for="{{ $id }}">{{ $label }}</label>
    <div data-rupiah data-nama="{{ $id }}" data-step="{{ $rpStep }}" @if($rpDecimals) data-decimals="2" @endif @if(!empty($max)) data-max="{{ (int) $max }}" @endif @if(!empty($draf)) data-draf="{{ $draf }}" @endif  class="blade-d-grid-g-12px" >
        <div class="rp-lcd">
            <input id="{{ $id }}" class="rp-input" name="{{ $name }}" type="text" inputmode="{{ $rpDecimals ? 'decimal' : 'numeric' }}" pattern="{{ $rpDecimals ? '[0-9]+([.,][0-9]{1,2})?' : '[0-9]*' }}" data-min-value="1" autocomplete="off" maxlength="12" required
                   placeholder="{{ $placeholder ?? '0' }}" value="{{ $rpValue }}">
        </div>
        <div class="rp-papan">
            <button type="button" class="key p" data-aksi="kurang" aria-label="Kurangi {{ number_format($rpStep, 0, ',', '.') }}">−</button>
            <button type="button" class="key p" data-aksi="tambah" aria-label="Tambah {{ number_format($rpStep, 0, ',', '.') }}">+</button>
            <button type="button" class="key y" data-aksi="nol2" aria-label="Tambah dua angka nol">00</button>
            <button type="button" class="key y" data-aksi="nol3" aria-label="Tambah tiga angka nol">000</button>
            @if(!empty($max))
                <button type="button" class="key g" data-aksi="max">{{ $maxLabel ?? 'Maksimum' }}</button>
            @endif
            <button type="button" class="key rp-hapus" data-aksi="hapus">Hapus</button>
        </div>
        <output class="sr" data-tampil aria-live="polite"></output>
        <small>Gunakan tombol + atau − untuk mengubah jumlah sebesar Rp {{ number_format($rpStep, 0, ',', '.') }}. Jumlah tidak bisa kurang dari 0.</small>
    </div>
</div>
@error($name)
    <span class="err blade-d-block" data-validation-error-for="{{ $name }}" >{{ $message }}</span>
@enderror
@once
    @push('scripts')
    <script>
    (function () {
        function fmt(n) { return 'Rp ' + n.toLocaleString('id-ID'); }
        document.querySelectorAll('[data-rupiah]').forEach(function (w) {
            var inp = w.querySelector('input'), tampil = w.querySelector('[data-tampil]');
            var step = parseInt(w.dataset.step, 10) || 1000;
            var max = w.dataset.max ? parseInt(w.dataset.max, 10) : null;
            var decimals = w.dataset.decimals === '2';
            function nilai() {
                var value = inp.value;
                if (decimals) value = value.replace(',', '.');
                return (decimals ? parseFloat(value) : parseInt(value || '0', 10)) || 0;
            }
            function tulis(n) {
                n = Math.max(0, decimals ? Math.round(n * 100) / 100 : Math.floor(n));
                inp.value = n > 0 ? String(n) : '';
                tampil.textContent = n > 0 ? fmt(n) : '';
                w.dispatchEvent(new CustomEvent('rupiah', { bubbles: true, detail: n }));
            }
            inp.addEventListener('input', function () {
                if (decimals) {
                    var raw = inp.value.replace(/[^\d.,]/g, '');
                    var separator = raw.search(/[.,]/);
                    if (separator >= 0) {
                        var integer = raw.slice(0, separator).replace(/[.,]/g, '') || '0';
                        var fraction = raw.slice(separator + 1).replace(/[.,]/g, '').slice(0, 2);
                        inp.value = integer + raw.charAt(separator) + fraction;
                    } else {
                        inp.value = raw;
                    }
                    var amount = nilai();
                    tampil.textContent = amount > 0 ? fmt(amount) : '';
                    w.dispatchEvent(new CustomEvent('rupiah', { bubbles: true, detail: amount }));
                } else {
                    var digits = inp.value.replace(/\D+/g, '').replace(/^0+/, '');
                    tulis(digits === '' ? 0 : parseInt(digits, 10));
                }
            });
            inp.addEventListener('blur', function () {
                if (decimals && /[.,]$/.test(inp.value)) {
                    inp.value = inp.value.slice(0, -1);
                    var amount = nilai();
                    tampil.textContent = amount > 0 ? fmt(amount) : '';
                    w.dispatchEvent(new CustomEvent('rupiah', { bubbles: true, detail: amount }));
                }
            });
            // Prevent signs and letters; allow one decimal separator only for decimal fields.
            inp.addEventListener('keydown', function (e) {
                if (e.key.length !== 1 || e.ctrlKey || e.metaKey) return;
                if (/[0-9]/.test(e.key)) return;
                if (decimals && /[.,]/.test(e.key) && !/[.,]/.test(inp.value)) return;
                e.preventDefault();
            });
            w.addEventListener('click', function (e) {
                var b = e.target.closest('[data-aksi]');
                if (!b) return;
                var v = nilai(), a = b.dataset.aksi;
                if (a === 'tambah') tulis((Math.floor(v / step) + 1) * step);
                else if (a === 'kurang') tulis(Math.max(0, (Math.ceil(v / step) - 1) * step));
                else if (a === 'nol2') { if (v > 0) tulis(v * 100); }
                else if (a === 'nol3') { if (v > 0) tulis(v * 1000); }
                else if (a === 'max' && max !== null) tulis(max);
                else if (a === 'hapus') tulis(0);
                inp.focus();
            });
            tampil.textContent = nilai() > 0 ? fmt(nilai()) : '';
        });
    })();
    </script>
    @endpush
@endonce
