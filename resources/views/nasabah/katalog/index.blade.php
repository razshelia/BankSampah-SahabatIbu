@extends('layouts.app', ['title' => 'Katalog Sampah · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Katalog Sampah'])

@section('content')
<small class="kick">Katalog sampah</small>
<h1>Harga sampah <em>hari ini</em></h1>
<p class="lead">Harga beli untuk setiap satuan sampah yang diterima. Tanda panah menunjukkan harga naik atau turun dibanding harga sebelumnya.</p>

@php
    $berharga = $katalog->filter(fn ($j) => $j->harga_berlaku && bccomp((string) $j->harga_berlaku->harga_per_kg, '0', 2) > 0);
    $termahal = $berharga->reduce(fn ($top, $j) => ! $top || bccomp((string) $j->harga_berlaku->harga_per_kg, (string) $top->harga_berlaku->harga_per_kg, 2) > 0 ? $j : $top);
@endphp

<x-alat tool="rak" plat="Daftar Harga">
    <x-slot:layar>
        <small>Harga beli, berlaku hari ini</small>
        @if($katalog->count())
            <b class="angka kecil">{{ $katalog->count() }} jenis sampah diterima</b>
        @else
            <b class="angka kecil kuning">Harga belum tersedia</b>
        @endif
    </x-slot:layar>
    <p  class="blade-m-0-fw-700-fs-17px" >Nilai setoran dihitung dari berat sampah dan harga yang berlaku saat ditimbang.</p>
</x-alat>

@if($katalog->count())
    <form class="cari-tabel cari-lokal blade-mt-18px" role="search"  id="form-cari-jenis">
        <label class="sr" for="cari-jenis">Cari jenis sampah</label>
        <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
        <input id="cari-jenis" type="search" maxlength="80" placeholder="Cari jenis sampah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="jenis-grid katalog-animasi" id="jenis-grid">
        @foreach($katalog->sortBy('nama') as $item)
            @php $harga = (string) ($item->harga_berlaku?->harga_per_kg ?? '0.00'); @endphp
            <article class="jenis-kartu g" data-nama="{{ mb_strtolower($item->nama) }}">
                <span class="nama">{{ $item->nama }}</span>
                @if($harga > 0)
                    <div class="harga" data-harga-target="{{ \App\Models\Nasabah::decimalFixed($harga, 2) }}" data-harga-decimals="0" data-satuan="{{ $item->satuan }}">Rp {{ \App\Models\Nasabah::decimalFormat($harga, 0, ',', '.') }}/{{ $item->satuan }}</div>
                    <div class="meta">
                        Berlaku sejak {{ $item->harga_berlaku->berlaku_mulai->format('d/m/Y') }}
                        @if(($item->selisih_harga ?? null) !== null && bccomp((string) $item->selisih_harga, '0', 2) !== 0)
                            @php $hargaNaik = bccomp((string) $item->selisih_harga, '0', 2) > 0; @endphp
                            · <span class="tren {{ $hargaNaik ? 'naik' : 'turun' }}">{{ $hargaNaik ? '▲ naik ' : '▼ turun ' }}Rp {{ \App\Models\Nasabah::decimalFormat(ltrim((string) $item->selisih_harga, '-'), 0, ',', '.') }}</span>
                        @else
                            · harga tetap
                        @endif
                    </div>
                    <x-garis-harga :titik="$item->titik_harga ?? []" :nama="$item->nama" />
                    @if($termahal && $termahal->id === $item->id)
                        <span class="pill ok blade-js-start" >Harga tertinggi</span>
                    @endif
                @else
                    <div class="harga belum">Belum ditetapkan</div>
                    <div class="meta">Tanyakan harga ke pengurus.</div>
                @endif
            </article>
        @endforeach
    </div>
    <p class="cari-info" id="jenis-kosong" hidden>Tidak ada jenis sampah yang cocok.</p>
@endif

<p class="lead blade-mt-20px-fs-15px" >
    Harga dapat berubah sewaktu-waktu. Setoran dihitung menggunakan harga yang berlaku saat sampah ditimbang.
</p>

@push('scripts')
<script>
    window.onAppPageReady(() => {
        const cari = document.getElementById('cari-jenis');
        const grid = document.getElementById('jenis-grid');
        const kosong = document.getElementById('jenis-kosong');
        if (!grid) { return; }

        if (!cari) { return; }
        const filterKartu = () => {
            const q = cari.value.trim().toLowerCase();
            let n = 0;
            grid.querySelectorAll('.jenis-kartu').forEach((k) => {
                const ok = !q || (k.dataset.nama || '').includes(q);
                k.hidden = !ok;
                if (ok) { n++; }
            });
            if (kosong) { kosong.hidden = n !== 0; }
        };
        cari.addEventListener('input', filterKartu);
        document.getElementById('form-cari-jenis').addEventListener('submit', (e) => {
            e.preventDefault();
            filterKartu();
        });
    });
</script>
@endpush
@endsection
