{{--
    Badan alat: bungkus form/isi halaman dalam satu kartu kaca dengan papan nama.
    Pemakaian:
        <x-alat tool="capit" plat="Penarikan dana">
            <x-slot:layar> ...isi layar LCD... </x-slot:layar>
            ...isian dan tombol (slot utama)...
            <x-slot:nampan> ...keterangan di nampan bawah... </x-slot:nampan>
        </x-alat>
    tool : scan | rak | timbang | capit | struk | riwayat (menentukan model 3D hiasan di menu samping)
    plat : tulisan di papan nama
--}}
@props(['tool', 'plat'])
<section {{ $attributes->merge(['class' => 'alat', 'data-alat' => $tool, 'aria-label' => $plat]) }}>
    <header class="alat-plat">
        <h2>{{ $plat }}</h2>
    </header>
    @isset($layar)
        <div class="layar" aria-live="polite">{{ $layar }}</div>
    @endisset
    <div class="alat-badan">{{ $slot }}</div>
    @isset($nampan)
        <div class="nampan">{{ $nampan }}</div>
    @endisset
</section>
