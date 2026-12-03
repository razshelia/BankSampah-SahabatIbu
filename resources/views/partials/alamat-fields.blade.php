{{-- Isian alamat nasabah (BR-19). Variabel opsional: $nasabah (untuk nilai awal pada form ubah). --}}
@php
    $nsb = $nasabah ?? null;
    $kat = old('kategori', $nsb->kategori ?? 'warga');
    $blokV = old('blok', $nsb->blok ?? '');
    $noV = old('nomor_rumah', $nsb->nomor_rumah ?? '');
    $alamatV = old('alamat', ($nsb && $nsb->kategori === 'umum') ? $nsb->alamat : '');
@endphp
<fieldset class="alamat-grup blade-bd-0-p-0-m-0-0-14px" data-validation-group="kategori" >
    <legend  class="blade-p-0-mb-6px-fw-700" >Status domisili</legend>
    <label  class="blade-d-flex-ai-center-g-10px-mb-6px" >
        <input type="radio" name="kategori" value="warga" required  class="blade-w-auto-m-0"  {{ $kat === 'warga' ? 'checked' : '' }}>
        <span>Warga Perumahan Taman Gading</span>
    </label>
    <label  class="blade-d-flex-ai-center-g-10px-mb-6px" >
        <input type="radio" name="kategori" value="umum"  class="blade-w-auto-m-0"  {{ $kat === 'umum' ? 'checked' : '' }}>
        <span>Umum (bukan warga Taman Gading)</span>
    </label>
    @error('kategori')<span class="err blade-d-block" data-validation-error-for="kategori" >{{ $message }}</span>@enderror

    <div data-grup="warga"  class="blade-mt-8px" >
        <div  class="blade-d-flex-g-12px" >
            <label for="blok"  class="blade-flex-1" >
                Blok
                <input id="blok" name="blok" type="text" value="{{ $blokV }}" maxlength="10" pattern="[A-Za-z0-9-]+" data-validation-pattern-message="Gunakan huruf, angka, atau tanda minus untuk mengisi blok." placeholder="Contoh: B" autocomplete="off">
                @error('blok')<span class="err blade-d-block" data-validation-error-for="blok" >{{ $message }}</span>@enderror
            </label>
            <label for="nomor_rumah"  class="blade-flex-1" >
                Nomor rumah
                <input id="nomor_rumah" name="nomor_rumah" type="text" value="{{ $noV }}" maxlength="10" pattern="[A-Za-z0-9/-]+" data-validation-pattern-message="Gunakan huruf, angka, garis miring, atau tanda minus." placeholder="Contoh: 12" autocomplete="off">
                @error('nomor_rumah')<span class="err blade-d-block" data-validation-error-for="nomor_rumah" >{{ $message }}</span>@enderror
            </label>
        </div>
        <small  class="blade-c-var-mu-d-block-mt-2px" >Pengurus akan mencocokkan blok dan nomor rumah saat memeriksa pendaftaran.</small>
    </div>

    <div data-grup="umum"  class="blade-mt-8px" >
        <label for="alamat">
            Alamat lengkap
            <input id="alamat" name="alamat" type="text" autocomplete="street-address" value="{{ $alamatV }}" maxlength="255">
            @error('alamat')<span class="err blade-d-block" data-validation-error-for="alamat" >{{ $message }}</span>@enderror
        </label>
        <small  class="blade-c-var-mu-d-block-mt-2px" >Setiap pendaftaran umum akan diperiksa oleh pengurus.</small>
    </div>
</fieldset>
<script>
(function () {
    var f = document.currentScript.closest('form');
    if (!f) return;
    function pasang() {
        var k = (f.querySelector('input[name="kategori"]:checked') || {}).value || 'warga';
        f.querySelectorAll('[data-grup]').forEach(function (g) {
            var on = g.getAttribute('data-grup') === k;
            g.hidden = !on;
            g.querySelectorAll('input').forEach(function (i) { i.disabled = !on; i.required = on; });
        });
    }
    f.querySelectorAll('input[name="kategori"]').forEach(function (r) { r.addEventListener('change', pasang); });
    pasang();
})();
</script>
