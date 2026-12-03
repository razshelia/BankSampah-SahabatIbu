@props(['items' => [], 'judul' => 'Grafik', 'awalan' => '', 'akhiran' => '', 'desimal' => 0, 'tinggi' => 150, 'hitung' => false])
{{-- Diagram batang vertikal murni CSS. $items: [['label' => 'Nov', 'nilai' => 1000], ...] --}}
@php
    $data = collect($items)->map(fn ($i) => ['label' => (string) $i['label'], 'nilai' => max(0.0, (float) $i['nilai'])]);
    $maks = max(1.0, (float) $data->max('nilai'));
    $format = fn ($v) => $awalan.number_format($v, $desimal, ',', '.').$akhiran;
@endphp
<figure class="batang-wrap">
    <figcaption class="donat-judul">{{ $judul }}</figcaption>
    @if ($data->sum('nilai') > 0)
        <div class="batang" style="--tinggi:{{ (int) $tinggi }}px" role="img"
             aria-label="{{ $judul }}: {{ $data->map(fn ($d) => $d['label'].' '.$format($d['nilai']))->implode(', ') }}">
            @foreach ($data as $n => $d)
                <div class="batang-kolom {{ $loop->last ? 'akhir' : '' }}">
                    <span class="batang-nilai" @if($hitung && $d['nilai'] > 0) data-hitung="{{ $d['nilai'] }}" data-awalan="{{ $awalan }}" data-akhiran="{{ $akhiran }}" data-desimal="{{ $desimal }}" @endif>{{ $d['nilai'] > 0 ? $format($d['nilai']) : '' }}</span>
                    <i style="--h:{{ round($d['nilai'] / $maks * 100, 1) }}%;--n:{{ $n }}"></i>
                    <small>{{ $d['label'] }}</small>
                </div>
            @endforeach
        </div>
    @else
        <p class="kosong-visual">Belum ada data untuk ditampilkan.</p>
    @endif
</figure>
