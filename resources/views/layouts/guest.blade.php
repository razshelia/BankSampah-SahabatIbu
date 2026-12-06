<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Bank Sampah Sahabat Ibu' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@300;400;500;600;700;800;900&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}?v=24">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body data-view="{{ $dataView ?? 'luar' }}">
    @include('partials.icons')

    <header id="top">
        @if (request()->routeIs('profile.complete.form'))
            <div class="brand g">
                <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
                <div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div>
            </div>
            <div class="right">
                @include('partials.wa-admin')
                <form method="POST" action="{{ route('logout') }}" class="blade-m-0">
                    @csrf
                    <button class="g tl blade-bd-0-ff-inherit-fs-inherit" type="submit">Kembali dan keluar</button>
                </form>
            </div>
        @else
            <a class="brand g" href="{{ url('/') }}">
                <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
                <div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div>
            </a>
            <div class="right">
                @include('partials.wa-admin')
                <a class="g tl" href="{{ url('/') }}">
                    <svg class="i"><use href="#i-home"/></svg> Kembali ke beranda
                </a>
            </div>
        @endif
    </header>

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
    @elseif(session('status'))
        <div id="toast" class="on" role="status" aria-live="polite">
            {{ session('status') }}
        </div>
    @else
        <div id="toast" role="status" aria-live="polite"></div>
    @endif

    <main class="pgm">
        @yield('content')
    </main>

    @if (($dataView ?? 'luar') !== 'error')
        <script defer src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
        <script>window.KIOS_BASE="{{ asset('components/models') }}/";</script>
        <script defer src="{{ asset('assets/vendor/GLTFLoader.js') }}"></script>
        <script defer src="{{ asset('assets/js/kios3d.js') }}?v=4"></script>
        <script defer src="{{ asset('assets/js/inti.js') }}?v=2"></script>
        <script defer src="{{ asset('assets/js/ruangan.js') }}"></script>
        <script defer src="{{ asset('assets/js/alat.js') }}?v=2"></script>
        <script defer src="{{ asset('assets/js/pintu.js') }}"></script>
        <script defer src="{{ asset('assets/js/aksi.js') }}?v=2"></script>
        <script defer src="{{ asset('assets/js/latar.js') }}?v=4"></script>
        <script defer src="{{ asset('assets/js/kilau-kartu.js') }}?v=2"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const toast = document.getElementById('toast');
                if (toast && toast.classList.contains('on')) {
                    setTimeout(() => toast.classList.remove('on'), 5000);
                }
            });
        </script>
        <script defer src="{{ asset('assets/js/validasi-form.js') }}?v=7"></script>
    @endif
</body>
</html>
