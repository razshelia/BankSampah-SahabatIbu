@props(['items' => [], 'satuan' => '', 'judul' => 'Komposisi', 'tengah' => null, 'desimal' => 2, 'hitung' => false])
{{--
    Diagram donat murni CSS. $items: [['label' => ..., 'nilai' => ...], ...]
    Teks lengkap tersedia di legenda (bisa dibaca pembaca layar), diagram hanya hiasan.
--}}
@php
    $warna = ['#6fe0a2', '#f3c64f', '#5ec2e6', '#f08f6b', '#b79cf0', '#e58bb8', '#9ad46a', '#d6d6d6'];
    $data = collect($items)->map(fn ($i) => ['label' => (string) $i['label'], 'nilai' => max(0.0, (float) $i['nilai'])])
        ->filter(fn ($i) => $i['nilai'] > 0)->sortByDesc('nilai')->values();
    if ($data->count() > 7) {
        $sisa = $data->slice(7)->sum('nilai');
        $data = $data->take(7)->push(['label' => 'Lainnya', 'nilai' => $sisa]);
    }
    $total = $data->sum('nilai');
    $akum = 0;
    $irisan = [];
    foreach ($data as $n => $d) {
        $dari = $akum / ($total ?: 1) * 100;
        $akum += $d['nilai'];
        $sampai = $akum / ($total ?: 1) * 100;
        $irisan[] = $warna[$n % count($warna)].' '.round($dari, 2).'% '.round($sampai, 2).'%';
    }
@endphp
<figure class="donat-wrap">
    <figcaption class="donat-judul">{{ $judul }}</figcaption>
    @if ($total > 0)
        <div class="donat" style="background:conic-gradient({{ implode(',', $irisan) }})" role="img"
             aria-label="{{ $judul }}: {{ $data->map(fn ($d) => $d['label'].' '.round($d['nilai'] / $total * 100).' persen')->implode(', ') }}">
            <div class="donat-lubang"><b @if($hitung && $tengah === null) data-hitung="{{ $total }}" data-desimal="{{ $desimal }}" @endif>{{ $tengah ?? number_format($total, $desimal, ',', '.') }}</b><small>{{ $satuan }}</small></div>
        </div>
        <ul class="donat-legenda">
            @foreach ($data as $n => $d)
                <li><i style="background:{{ $warna[$n % count($warna)] }}"></i><span>{{ $d['label'] }}</span>
                    <b @if($hitung) data-hitung="{{ $d['nilai'] / $total * 100 }}" data-desimal="0" data-akhiran="%" @endif>{{ number_format($d['nilai'] / $total * 100, 0) }}%</b></li>
            @endforeach
        </ul>
    @else
        <p class="kosong-visual">Belum ada data untuk ditampilkan.</p>
    @endif
</figure>
