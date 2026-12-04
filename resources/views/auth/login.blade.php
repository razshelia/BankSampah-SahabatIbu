@extends('layouts.guest', ['title' => 'Masuk · Bank Sampah Sahabat Ibu', 'dataView' => 'luar'])

@section('content')
<section class="box g">
    <small class="kick">Masuk</small>
    <h1>Senang bertemu lagi, <em>Ibu</em></h1>
    <p class="lead">Masuk dengan email atau akun Google.</p>

    <a href="{{ route('auth.google') }}" class="btn o blade-link-centered" >
        <svg class="i blade-w-18px-h-18px" ><use href="#i-google"/></svg>
        Lanjut dengan Google
    </a>

    <div class="sep">atau</div>

    <form class="f" method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <label for="email">
            Email
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email', $preferredEmail ?? '') }}" maxlength="255" required autofocus>
            @error('email')
                <span class="err blade-d-block" data-validation-error-for="email" >{{ $message }}</span>
            @enderror
        </label>

        <label class="ck" for="remember_email">
            <input id="remember_email" name="remember_email" type="checkbox" value="1" {{ old('remember_email', ! empty($preferredEmail)) ? 'checked' : '' }}>
            Simpan email di perangkat ini
        </label>

        <label class="ck" for="remember">
            <input id="remember" name="remember" type="checkbox" value="1" {{ old('remember') ? 'checked' : '' }}>
            Ingat Saya
        </label>

        <label for="password"  class="blade-pos-relative" >
            Kata sandi
            <span class="pw-wrap blade-d-block-pos-relative" >
                <input id="password" name="password" type="password" autocomplete="current-password" required  class="blade-pr-44px-w-100-box-border-box" >
                <button type="button" class="pw-eye blade-password-toggle" onclick="togglePw('password','icon-pw-login')" aria-label="Tampilkan kata sandi" >
                    <svg class="i blade-w-20px-h-20px" id="icon-pw-login" ><use href="#i-eye"/></svg>
                </button>
            </span>
            @error('password')
                <span class="err blade-d-block" data-validation-error-for="password" >{{ $message }}</span>
            @enderror
        </label>

        <button class="btn" type="submit">Masuk</button>
    </form>

    <script>
    function togglePw(inputId, iconId) {
        var inp = document.getElementById(inputId);
        var ico = document.getElementById(iconId);
        if (!inp || !ico) return;
        if (inp.type === 'password') {
            inp.type = 'text';
            ico.querySelector('use').setAttribute('href', '#i-eye-off');
        } else {
            inp.type = 'password';
            ico.querySelector('use').setAttribute('href', '#i-eye');
        }
    }
    </script>

    <p class="sub">
        <a class="lk" href="{{ route('password.forgot.form') }}">Lupa kata sandi?</a>
    </p>

    <div class="ajak" role="region" aria-labelledby="ajak-judul">
        <span class="ajak-teks">
            <b id="ajak-judul">Belum punya akun?</b>
            <small>Datanya diperiksa pengurus dulu sebelum akun aktif.</small>
        </span>
        <a class="ajak-tombol" href="{{ route('register') }}">Daftar</a>
    </div>
</section>
@endsection
