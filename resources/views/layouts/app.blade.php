<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Portal Bank Sampah Sahabat Ibu' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}?v=23">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('assets/alat.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('assets/layar-penuh.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('assets/visual.css') }}?v=7">
    <script>
        window.onAppPageReady = function (callback) {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', callback, { once: true });
                return;
            }
            callback();
        };
    </script>
</head>
<body data-view="{{ $dataView ?? 'home' }}" data-role="{{ auth()->user()->role }}">
    @include('partials.icons')

    <header id="top">
        <div class="crumb g">
            <button class="burger" onclick="toggleSide(true)" aria-label="Buka menu">
                <svg class="i"><use href="#i-menu"/></svg>
            </button>
            <div>
                <b>{{ $pageTitle ?? 'Dashboard' }}</b>
                <small>{{ auth()->user()->role === 'admin' ? 'Pengurus' : 'Nasabah' }} · Sahabat Ibu</small>
            </div>
        </div>
        <div class="right">
            <div class="bal g">
                @if(auth()->user()->role === 'admin')
                    <small>Pengajuan menunggu</small>
                    <b data-hitung="{{ $jumlahPenarikanMenunggu }}">{{ $jumlahPenarikanMenunggu }}</b>
                @else
                    <small>Saldo tersedia</small>
                    <b data-hitung="{{ auth()->user()->nasabah?->saldo_tersedia ?? 0 }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat(auth()->user()->nasabah?->saldo_tersedia ?? 0, 0, ',', '.') }}</b>
                @endif
            </div>
            <button type="button" id="lihat" class="header-icon" onclick="toggleLihat()" aria-label="Lihat ruangan penuh" aria-pressed="false" data-tooltip="Lihat ruangan penuh">
                <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <g class="icon-expand"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/></g>
                    <g class="icon-compress"><path d="M8 3v3a2 2 0 0 1-2 2H3M21 8h-3a2 2 0 0 1-2-2V3M3 16h3a2 2 0 0 1 2 2v3M16 21v-3a2 2 0 0 1 2-2h3"/></g>
                </svg>
            </button>
            @include('partials.wa-admin')
        </div>
    </header>

    <aside id="side" class="g" aria-label="Menu utama">
        <a class="brand blade-td-none" href="{{ url('/') }}" >
            <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
            <div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div>
        </a>
        <nav id="keys" aria-label="Menu">
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-home"/></svg><span class="t">Dashboard</span>
                </a>
                <a href="{{ route('admin.nasabah.index') }}" class="{{ request()->routeIs('admin.nasabah.index') || request()->routeIs('admin.nasabah.edit') || request()->routeIs('admin.nasabah.create') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-users"/></svg><span class="t">Pendaftar &amp; nasabah</span>
                </a>
                <a href="{{ route('admin.katalog.index') }}" class="{{ request()->routeIs('admin.katalog.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-tag"/></svg><span class="t">Katalog sampah</span>
                </a>
                <a href="{{ route('admin.setoran.index') }}" class="{{ request()->routeIs('admin.setoran.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-scale"/></svg><span class="t">Setoran</span>
                </a>
                <a href="{{ route('admin.penarikan.index') }}" class="{{ request()->routeIs('admin.penarikan.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-cash"/></svg><span class="t">Penarikan dana</span>
                </a>
                <a href="{{ route('admin.laporan.index') }}" class="{{ request()->routeIs('admin.laporan.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-receipt"/></svg><span class="t">Laporan</span>
                </a>
                <a href="{{ route('admin.profile.show') }}" class="{{ request()->routeIs('admin.profile.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-user"/></svg><span class="t">Profil &amp; aktivitas</span>
                </a>
            @else
                <a href="{{ route('nasabah.dashboard') }}" class="{{ request()->routeIs('nasabah.dashboard') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-home"/></svg><span class="t">Dashboard</span>
                </a>
                <a href="{{ route('nasabah.setoran.index') }}" class="{{ request()->routeIs('nasabah.setoran.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-scale"/></svg><span class="t">Riwayat setoran</span>
                </a>
                <a href="{{ route('nasabah.penarikan.index') }}" class="{{ request()->routeIs('nasabah.penarikan.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-cash"/></svg><span class="t">Penarikan dana</span>
                </a>
                <a href="{{ route('nasabah.katalog.index') }}" class="{{ request()->routeIs('nasabah.katalog.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-tag"/></svg><span class="t">Katalog sampah</span>
                </a>
                <a href="{{ route('nasabah.profile.show') }}" class="{{ request()->routeIs('nasabah.profile.*') ? 'on' : '' }}">
                    <svg class="i"><use href="#i-user"/></svg><span class="t">Profil</span>
                </a>
            @endif

            <small class="gl">Lainnya</small>
            <a href="{{ route('garasi') }}" class="{{ request()->routeIs('garasi') ? 'on' : '' }}">
                <svg class="i"><use href="#i-door"/></svg><span class="t">Coba kios arcade 3D</span>
            </a>
            <form method="POST" action="{{ route('logout') }}" id="form-logout"  class="blade-m-0" >
                @csrf
                <button type="submit" class="keluar blade-w-100-bg-transparent-bd-0-ta-left-p-0" >
                    <svg class="i"><use href="#i-key"/></svg><span class="t">Keluar</span>
                </button>
            </form>
        </nav>
        <button class="fold" id="fold" onclick="toggleSide()" aria-label="Ciutkan atau perluas menu">
            <svg class="i"><use href="#i-chev"/></svg><span class="t">Ciutkan menu</span>
        </button>
    </aside>
    <div id="scrim" onclick="toggleSide(false)"></div>

    @if(session('success'))
        <div id="toast" class="on" role="status" aria-live="polite">
            {{ session('success') }}
        </div>
    @elseif(session('error'))
        <div id="toast" class="on toast-error" role="status" aria-live="polite">
            {{ session('error') }}
        </div>
    @elseif(session('warning'))
        <div id="toast" class="on toast-warning" role="status" aria-live="polite">
            {{ session('warning') }}
        </div>
    @elseif(session('info'))
        <div id="toast" class="on toast-info" role="status" aria-live="polite">
            {{ session('info') }}
        </div>
    @else
        <div id="toast" role="status" aria-live="polite"></div>
    @endif

    <main class="pgm top">
        <section class="box isi-lebar g {{ request()->routeIs('admin.dashboard', 'nasabah.dashboard') ? 'dashboard-ringkas' : '' }}" id="isi">
            @yield('content')
        </section>
    </main>

    <script id="garasi-data" type="application/json">{!! json_encode($garasiData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script>window.GARASI = JSON.parse(document.getElementById('garasi-data').textContent);</script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
    <script>window.KIOS_BASE="{{ asset('components/models') }}/";</script>
    <script defer src="{{ asset('assets/vendor/GLTFLoader.js') }}"></script>
    <script defer src="{{ asset('assets/js/kios3d.js') }}?v=4"></script>
    <script defer src="{{ asset('assets/js/inti.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/ruangan.js') }}"></script>
    <script defer src="{{ asset('assets/js/alat.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/pintu.js') }}"></script>
    <script defer src="{{ asset('assets/js/aksi.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/latar.js') }}?v=6"></script>
    <script defer src="{{ asset('assets/js/sinkron.js') }}?v=2"></script>
    <button type="button" id="pusat" aria-label="Kembalikan sudut pandang ruangan">Pusatkan ruangan</button>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" integrity="sha384-g4NTh/Iv5PPU4xPyhEWqPcwtNXOvdaDI8LLnyYfyNZOjKJeYQyjzQ9X5275eBjpt" crossorigin="anonymous"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" integrity="sha384-Z3REaz79l2IaAZqJsSABtTbhjgOUYyV3p90XNnAPCSHg3EMTz1fouunq9WZRtj3d" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js" integrity="sha384-eD5ubmuCcvTdCADWuSchJYE7wcj2nzNr0itbrh6w/KJyBiltSZ8w3VFRBSWu5YQ8" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js" integrity="sha384-lFfU+kVPBF9H3h8c1O+KQNuTRX7dilL8RZiy/kxQiYulHvYCHv4z+eba37GD2qTC" crossorigin="anonymous"></script>
    <script defer src="{{ asset('assets/js/gerak.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/kilau-kartu.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/menu.js') }}"></script>
    <script defer src="{{ asset('assets/js/tabel.js') }}?v=2"></script>
    <script defer src="{{ asset('assets/js/visual.js') }}?v=3"></script>
    <script defer src="{{ asset('assets/js/validasi-form.js') }}?v=7"></script>
    <script>
        function toggleLihat() {
            const on = document.documentElement.classList.toggle('lihat');
            const b = document.getElementById('lihat');
            const label = on ? 'Kembali ke halaman' : 'Lihat ruangan penuh';
            b.setAttribute('aria-label', label);
            b.dataset.tooltip = label;
            b.setAttribute('aria-pressed', on);
            window.dispatchEvent(new Event('resize'));
        }
        function toggleSide(open) {
            const side = document.getElementById('side');
            const scrim = document.getElementById('scrim');
            if (typeof open === 'boolean') {
                side.classList.toggle('open', open);
                scrim.classList.toggle('on', open);
            } else {
                side.classList.toggle('open');
                scrim.classList.toggle('on');
            }
        }

        window.onAppPageReady(() => {
            const t = document.getElementById('toast');
            if (t && t.classList.contains('on')) {
                setTimeout(() => t.classList.remove('on'), 5000);
            }
        });
    </script>
    <div id="page-scripts" hidden>@stack('scripts')</div>
    <script defer src="{{ asset('assets/js/navigasi-aplikasi.js') }}?v=2"></script>
    <script>
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    </script>
</body>
</html>
