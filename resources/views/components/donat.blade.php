@props(['items' => [], 'satuan' => '', 'judul' => 'Komposisi', 'tengah' => null, 'desimal' => 2, 'hitung' => false])
{{--
    Diagram donat murni CSS. $items: [['label' => ..., 'nilai' => ...], ...]
    Teks lengkap tersedia di legenda (bisa dibaca pembaca layar), diagram hanya hiasan.
--}}
@php
    $warna = ['#6fe0a2', '#f3c64f', '#5ec2e6', '#f08f6b', '#b79cf0', '#e58bb8', '#9ad46a', '#d6d6d6'];
    $data = collect($items)->map(function ($i) {
        $nilai = (string) $i['nilai'];
        return [
            'label' => (string) $i['label'],
            'nilai' => bccomp($nilai, '0', 2) > 0 ? $nilai : '0.00',
        ];
    })->filter(fn ($i) => bccomp($i['nilai'], '0', 2) > 0)
        ->sort(fn ($a, $b) => bccomp($b['nilai'], $a['nilai'], 2))->values();
    if ($data->count() > 7) {
        $sisa = $data->slice(7)->reduce(fn (string $sum, $i): string => bcadd($sum, $i['nilai'], 2), '0.00');
        $data = $data->take(7)->push(['label' => 'Lainnya', 'nilai' => $sisa]);
    }
    $total = $data->reduce(fn (string $sum, $i): string => bcadd($sum, $i['nilai'], 2), '0.00');
    $akum = '0.00';
    $irisan = [];
    $persentase = fn (string $nilai, int $skala = 0): string => \App\Models\Nasabah::decimalRound(
        bcmul(bcdiv($nilai, $total, 6), '100', 4),
        $skala
    );
    foreach ($data as $n => $d) {
        $dari = $persentase($akum, 2);
        $akum = bcadd($akum, $d['nilai'], 2);
        $sampai = $persentase($akum, 2);
        $irisan[] = $warna[$n % count($warna)].' '.$dari.'% '.$sampai.'%';
    }
@endphp
<figure class="donat-wrap">
    <figcaption class="donat-judul">{{ $judul }}</figcaption>
    @if (bccomp($total, '0', 2) > 0)
        <div class="donat" style="background:conic-gradient({{ implode(',', $irisan) }})" role="img"
             aria-label="{{ $judul }}: {{ $data->map(fn ($d) => $d['label'].' '.$persentase($d['nilai']).' persen')->implode(', ') }}">
            <div class="donat-lubang"><b @if($hitung && $tengah === null) data-hitung="{{ $total }}" data-desimal="{{ $desimal }}" @endif>{{ $tengah ?? \App\Models\Nasabah::decimalFormat($total, $desimal, ',', '.') }}</b><small>{{ $satuan }}</small></div>
        </div>
        <ul class="donat-legenda">
            @foreach ($data as $n => $d)
                <li><i style="background:{{ $warna[$n % count($warna)] }}"></i><span>{{ $d['label'] }}</span>
                    <b @if($hitung) data-hitung="{{ $persentase($d['nilai']) }}" data-desimal="0" data-akhiran="%" @endif>{{ $persentase($d['nilai']) }}%</b></li>
            @endforeach
        </ul>
    @else
        <p class="kosong-visual">Belum ada data untuk ditampilkan.</p>
    @endif
</figure>
