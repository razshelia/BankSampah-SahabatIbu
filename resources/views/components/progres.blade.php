@props([
    'label',
    'nilai' => 0,
    'maks' => 100,
    'teks' => null,
    'warna' => 'hijau',
    'hitung' => null,
    'hitungDesimal' => 0,
    'hitungAwalan' => '',
    'hitungAkhiran' => '',
])
{{-- Batang progres. Persentase dibatasi 0-100 agar tidak keluar jalur. --}}
@php
    $persen = (float) $maks > 0 ? max(0, min(100, (float) $nilai / (float) $maks * 100)) : 0;
@endphp
<div class="progres {{ $warna }}">
    <div class="progres-atas"><span>{{ $label }}</span><b
        @if ($hitung !== null)
            data-hitung="{{ $hitung }}" data-desimal="{{ $hitungDesimal }}"
            data-awalan="{{ $hitungAwalan }}" data-akhiran="{{ $hitungAkhiran }}"
        @endif
    >{{ $teks ?? round($persen).'%' }}</b></div>
    <div class="progres-jalur" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ round($persen) }}">
        <i style="--p:{{ round($persen, 1) }}%"></i>
    </div>
</div>
