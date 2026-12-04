@props(['items' => [], 'judul' => 'Grafik', 'awalan' => '', 'akhiran' => '', 'desimal' => 0, 'tinggi' => 150, 'hitung' => false])
{{-- Diagram batang vertikal murni CSS. $items: [['label' => 'Nov', 'nilai' => 1000], ...] --}}
@php
    $data = collect($items)->map(function ($i) {
        $nilai = (string) $i['nilai'];
        return [
            'label' => (string) $i['label'],
            'nilai' => bccomp($nilai, '0', 2) > 0 ? $nilai : '0.00',
        ];
    });
    $maks = $data->reduce(
        fn (string $maks, $d): string => bccomp($d['nilai'], $maks, 2) > 0 ? $d['nilai'] : $maks,
        '1.00'
    );
    $total = $data->reduce(fn (string $sum, $d): string => bcadd($sum, $d['nilai'], 2), '0.00');
    $format = fn ($v) => $awalan.\App\Models\Nasabah::decimalFormat($v, $desimal, ',', '.').$akhiran;
@endphp
<figure class="batang-wrap">
    <figcaption class="donat-judul">{{ $judul }}</figcaption>
    @if (bccomp($total, '0', 2) > 0)
        <div class="batang" style="--tinggi:{{ (int) $tinggi }}px" role="img"
             aria-label="{{ $judul }}: {{ $data->map(fn ($d) => $d['label'].' '.$format($d['nilai']))->implode(', ') }}">
            @foreach ($data as $n => $d)
                <div class="batang-kolom {{ $loop->last ? 'akhir' : '' }}">
                    <span class="batang-nilai" @if($hitung && bccomp($d['nilai'], '0', 2) > 0) data-hitung="{{ $d['nilai'] }}" data-awalan="{{ $awalan }}" data-akhiran="{{ $akhiran }}" data-desimal="{{ $desimal }}" @endif>{{ bccomp($d['nilai'], '0', 2) > 0 ? $format($d['nilai']) : '' }}</span>
                    <i style="--h:{{ \App\Models\Nasabah::decimalRound(bcmul(bcdiv($d['nilai'], $maks, 6), '100', 2), 1) }}%;--n:{{ $n }}"></i>
                    <small>{{ $d['label'] }}</small>
                </div>
            @endforeach
        </div>
    @else
        <p class="kosong-visual">Belum ada data untuk ditampilkan.</p>
    @endif
</figure>
