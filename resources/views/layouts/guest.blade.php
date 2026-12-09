<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Bank Sampah Sahabat Ibu' }}</title>
    @if (session()->has('clear_form_draft'))
        <meta name="form-draft-clear" content="{{ session('clear_form_draft') }}">
    @endif
    @include('partials.theme-init')
    <link rel="preload" href="{{ asset('assets/fonts/bricolage-grotesque-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/style.css') }}?v=25">
    <link rel="stylesheet" href="{{ asset('assets/tampilan.css') }}?v=7">
    <link rel="stylesheet" href="{{ asset('assets/tema.css') }}?v=6">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body data-view="{{ $dataView ?? 'luar' }}">
    @include('partials.icons')
    @php
        $halamanAutentikasi = request()->routeIs('login', 'register');
        $halamanDaftar = request()->routeIs('register');
        $halamanKebijakan = request()->routeIs('privacy.policy');
        $tanpaHiasan3d = $halamanAutentikasi || $halamanKebijakan || request()->routeIs('profile.complete.*', 'verification.*', 'account.status');
    @endphp

    <header id="top">
        @if (request()->routeIs('profile.complete.form'))
            <div class="brand g">
                <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
                <div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div>
            </div>
            <div class="right">
                @include('partials.theme-toggle')
                @include('partials.wa-admin')
                <form method="POST" action="{{ route('logout') }}" class="blade-m-0">
                    @csrf
                    <button class="g tl blade-bd-0-ff-inherit-fs-inherit" type="submit">Kembali dan keluar</button>
                </form>
            </div>
        @else
            <a class="brand g" href="{{ route('home') }}">
                <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
                <div><b>Sahabat Ibu</b><span>Bank Sampah, Jember</span></div>
            </a>
            <div class="right">
                @include('partials.theme-toggle')
                @include('partials.wa-admin')
                <a class="g tl" href="{{ route('home') }}">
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

    <main class="pgm{{ ($dataView ?? 'luar') !== 'error' && ! $tanpaHiasan3d ? ' pgm-pintu' : '' }}{{ $halamanAutentikasi ? ' auth-page' : '' }}{{ $halamanDaftar ? ' auth-register' : '' }}{{ request()->routeIs('account.status') ? ' status-pendaftaran-page' : '' }}">
        @yield('content')
        @if (($dataView ?? 'luar') !== 'error' && ! $tanpaHiasan3d)
            <div class="guest-3d" data-3d="gerbang" role="button" tabindex="0" aria-label="Pintu 3D interaktif. Klik untuk membuka atau menutup pintu, seret untuk memutar.">
                <span class="guest-3d-ket">Klik atau seret pintu</span>
            </div>
        @endif
    </main>

    @if (($dataView ?? 'luar') !== 'error')
        @unless ($tanpaHiasan3d)
            <script defer src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
            <script>window.KIOS_BASE="{{ asset('components/models') }}/";</script>
            <script defer src="{{ asset('assets/vendor/GLTFLoader.js') }}"></script>
            <script defer src="{{ asset('assets/js/hiasan3d.js') }}?v=12"></script>
        @endunless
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
    <script defer src="{{ asset('assets/js/form-draft.js') }}?v=1"></script>
    <script defer src="{{ asset('assets/js/tema.js') }}?v=1"></script>
</body>
</html>
