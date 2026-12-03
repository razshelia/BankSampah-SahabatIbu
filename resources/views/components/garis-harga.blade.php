@props(['titik' => [], 'nama' => ''])
{{-- Grafik garis mini pergerakan harga. Tidak tampil bila datanya kurang dari dua. --}}
@php
    $titik = array_values($titik);
    $n = count($titik);
@endphp
@if ($n >= 2)
    @php
        $min = min($titik);
        $rentang = max(0.0001, max($titik) - $min);
        $pts = collect($titik)->map(fn ($v, $i) => round($i / ($n - 1) * 96 + 2, 1).','.round(28 - ($v - $min) / $rentang * 24, 1));
        $akhir = explode(',', $pts->last());
    @endphp
    <svg class="garis" viewBox="0 0 100 32" preserveAspectRatio="none" role="img" aria-label="Pergerakan {{ $n }} harga terakhir {{ $nama }}">
        <polyline points="{{ $pts->implode(' ') }}"/><circle cx="{{ $akhir[0] }}" cy="{{ $akhir[1] }}" r="2.6"/>
    </svg>
@endif
