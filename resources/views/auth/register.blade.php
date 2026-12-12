@extends('layouts.guest', ['title' => 'Daftar · Bank Sampah Sahabat Ibu', 'dataView' => 'luar'])

@section('content')
<section class="box g register-box">
    <small class="kick">Pendaftaran nasabah</small>
    <h1>Daftar jadi <em>nasabah</em></h1>
    <p class="lead">Setelah mendaftar, pengurus akan memeriksa data Ibu sebelum akun bisa digunakan.</p>

    <a href="{{ route('auth.google') }}" class="btn o blade-link-centered" >
        <svg class="i blade-w-18px-h-18px" ><use href="#i-google"/></svg>
        Lanjut dengan Google
    </a>

    <div class="sep">atau</div>

    <form class="f register-form" method="POST" action="{{ route('register') }}" data-form-draft="register" novalidate>
        @csrf
        <div class="register-kolom">
            <label for="name">
                Nama lengkap
                <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name') }}" maxlength="100" required>
                @error('name')<span class="err blade-d-block" data-validation-error-for="name">{{ $message }}</span>@enderror
            </label>

            <label for="email">
                Email
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="255" required>
                @error('email')<span class="err blade-d-block" data-validation-error-for="email">{{ $message }}</span>@enderror
            </label>

            @include('partials.alamat-fields')
        </div>

        <div class="register-kolom">
            <label for="telepon">
                Telepon
                <input id="telepon" name="telepon" type="tel" autocomplete="tel" value="{{ old('telepon') }}" maxlength="20" pattern="[0-9+]+" data-validation-pattern-message="Gunakan angka dan tanda + saja. Hapus spasi atau tanda hubung." required>
                @error('telepon')<span class="err blade-d-block" data-validation-error-for="telepon">{{ $message }}</span>@enderror
            </label>

            <label for="password" class="blade-pos-relative">
                Kata sandi (minimal 10 karakter, berisi huruf dan angka)
                <span class="pw-wrap blade-d-block-pos-relative">
                    <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" pattern="(?=.*[A-Za-z])(?=.*[0-9]).+" data-validation-pattern-message="Tambahkan minimal satu huruf dan satu angka." required class="blade-pr-44px-w-100-box-border-box">
                    <button type="button" class="pw-eye blade-password-toggle" onclick="togglePw('password','icon-pw-reg')" aria-label="Tampilkan kata sandi">
                        <svg class="i blade-w-20px-h-20px" id="icon-pw-reg"><use href="#i-eye"/></svg>
                    </button>
                </span>
                @error('password')<span class="err blade-d-block" data-validation-error-for="password">{{ $message }}</span>@enderror
            </label>

            <label for="password_confirmation" class="blade-pos-relative">
                Ulangi kata sandi
                <span class="pw-wrap blade-d-block-pos-relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" data-match="password" required class="blade-pr-44px-w-100-box-border-box">
                    <button type="button" class="pw-eye blade-password-toggle" onclick="togglePw('password_confirmation','icon-pw-conf')" aria-label="Tampilkan ulangi kata sandi">
                        <svg class="i blade-w-20px-h-20px" id="icon-pw-conf"><use href="#i-eye"/></svg>
                    </button>
                </span>
            </label>

            <label class="ck" for="persetujuan_privasi">
                <input id="persetujuan_privasi" name="persetujuan_privasi" type="checkbox" value="1" {{ old('persetujuan_privasi') ? 'checked' : '' }} required>
                <span>Saya menyetujui pemrosesan data pribadi saya sesuai <a class="lk" href="{{ route('privacy.policy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.</span>
            </label>
            @error('persetujuan_privasi')<span class="err blade-d-block" data-validation-error-for="persetujuan_privasi">{{ $message }}</span>@enderror

            <x-turnstile />

            <button class="btn" type="submit">Daftar</button>
        </div>
    </form>

    <div class="ajak" role="region" aria-labelledby="ajak-judul">
        <span class="ajak-teks">
            <b id="ajak-judul">Sudah punya akun?</b>
            <small>Masuk untuk melihat saldo dan riwayat setoran.</small>
        </span>
        <a class="ajak-tombol" href="{{ route('login') }}">Masuk</a>
    </div>
</section>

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
@endsection
