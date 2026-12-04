{{-- Pagination ringkas: tombol kecil, nomor halaman dengan jendela sempit. --}}
@if ($paginator->hasPages())
    @php
        $now = $paginator->currentPage();
        $last = $paginator->lastPage();
        $nomor = collect([1, $last, $now - 1, $now, $now + 1])
            ->filter(fn ($n) => $n >= 1 && $n <= $last)
            ->unique()->sort()->values();
    @endphp
    <nav class="pg" role="navigation" aria-label="Navigasi halaman">
        <p class="pg-info">
            @if ($paginator->firstItem())
                {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
            @else
                {{ $paginator->count() }} data
            @endif
        </p>
        <ul class="pg-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="pg-b mati" aria-disabled="true" aria-label="Halaman sebelumnya">&lsaquo;</span>
                @else
                    <a class="pg-b" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">&lsaquo;</a>
                @endif
            </li>
            @php $prev = 0; @endphp
            @foreach ($nomor as $n)
                @if ($n - $prev > 1)
                    <li><span class="pg-b titik" aria-hidden="true">&hellip;</span></li>
                @endif
                <li>
                    @if ($n === $now)
                        <span class="pg-b on" aria-current="page">{{ $n }}</span>
                    @else
                        <a class="pg-b" href="{{ $paginator->url($n) }}" aria-label="Ke halaman {{ $n }}">{{ $n }}</a>
                    @endif
                </li>
                @php $prev = $n; @endphp
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a class="pg-b" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">&rsaquo;</a>
                @else
                    <span class="pg-b mati" aria-disabled="true" aria-label="Halaman berikutnya">&rsaquo;</span>
                @endif
            </li>
        </ul>
        @if ($last > 5)
            @php
                $nama = $paginator->getPageName();
                $jaga = collect(request()->except([$nama]))->filter(fn ($v) => is_scalar($v));
            @endphp
            <form class="pg-loncat" method="GET" action="{{ url()->current() }}">
                @foreach ($jaga as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label for="loncat-{{ $nama }}">Ke halaman</label>
                <input id="loncat-{{ $nama }}" name="{{ $nama }}" type="number" min="1" max="{{ $last }}" inputmode="numeric" required placeholder="{{ $now }}">
                <button class="pg-b" type="submit" aria-label="Pergi ke halaman yang diisi">&rsaquo;</button>
            </form>
        @endif
    </nav>
@endif
