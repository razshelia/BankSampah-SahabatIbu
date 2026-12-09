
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
