{{--
    Kotak cari untuk tabel yang datanya dibagi per halaman (pencarian dijalankan di server,
    jadi mencakup semua halaman). Tabel tanpa halaman memakai pencarian di browser (tabel.js).

    Pakai:  @include('partials.cari-tabel', ['placeholder' => 'Cari kode atau nama...'])
    Opsi :  'cariParam' => nama parameter query (default 'q')
            'cariHlm' => nama parameter halaman yang direset saat mencari (default 'page')
--}}
@php
    $cariParam = $cariParam ?? 'q';
    $cariHlm = $cariHlm ?? 'page';
    $cariNilai = request()->query($cariParam);
    $cariNilai = is_string($cariNilai) ? mb_substr($cariNilai, 0, 80) : '';
    $cariJaga = collect(request()->except([$cariParam, $cariHlm]))->filter(fn ($v) => is_scalar($v));
    $cariId = 'cari-'.$cariParam;
@endphp
<form class="cari-tabel" method="GET" action="{{ url()->current() }}" role="search">
    @foreach ($cariJaga as $k => $v)
        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
    @endforeach
    <label class="sr" for="{{ $cariId }}">Cari di tabel</label>
    <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
    <input id="{{ $cariId }}" name="{{ $cariParam }}" type="search" value="{{ $cariNilai }}" maxlength="80"
           placeholder="{{ $placeholder ?? 'Cari di tabel...' }}" autocomplete="off" enterkeyhint="search">
    <button class="btn sm" type="submit">Cari</button>
    @if ($cariNilai !== '')
        <a class="btn o sm" href="{{ url()->current() }}{{ $cariJaga->isNotEmpty() ? '?'.http_build_query($cariJaga->all()) : '' }}">Hapus</a>
    @endif
</form>
