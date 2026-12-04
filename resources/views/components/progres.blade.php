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
    $nilaiDecimal = (string) $nilai;
    $maksDecimal = (string) $maks;
    $persen = '0.00';
    if (bccomp($maksDecimal, '0', 2) > 0) {
        $persen = bcmul(bcdiv($nilaiDecimal, $maksDecimal, 6), '100', 2);
    }
    if (bccomp($persen, '0', 2) < 0) {
        $persen = '0.00';
    } elseif (bccomp($persen, '100', 2) > 0) {
        $persen = '100.00';
    }
    $persenBulat = \App\Models\Nasabah::decimalRound($persen, 0);
    $persenSatuDesimal = \App\Models\Nasabah::decimalRound($persen, 1);
@endphp
<div class="progres {{ $warna }}">
    <div class="progres-atas"><span>{{ $label }}</span><b
        @if ($hitung !== null)
            data-hitung="{{ $hitung }}" data-desimal="{{ $hitungDesimal }}"
            data-awalan="{{ $hitungAwalan }}" data-akhiran="{{ $hitungAkhiran }}"
        @endif
    >{{ $teks ?? $persenBulat.'%' }}</b></div>
    <div class="progres-jalur" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persenBulat }}">
        <i style="--p:{{ $persenSatuDesimal }}%"></i>
    </div>
</div>
