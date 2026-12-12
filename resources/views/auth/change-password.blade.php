@extends('layouts.guest', ['title' => 'Ganti kata sandi · Bank Sampah Sahabat Ibu', 'dataView' => 'scan'])

@section('content')
<section class="box g">
    <small class="kick">Keamanan akun</small>
    <h1>Ganti <em>kata sandi</em></h1>
    <p class="lead">
        {{ $isMustChange ? 'Untuk melindungi akun, buat kata sandi baru sebelum melanjutkan.' : 'Gunakan kata sandi baru untuk akun Ibu.' }}
    </p>

    <form class="f" method="POST" action="{{ route('password.change.update') }}" novalidate>
        @csrf

        @if(! $isMustChange)
            <label for="current_password"  class="blade-pos-relative" >
                Kata sandi lama
                <span class="pw-wrap blade-d-block-pos-relative" >
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required  class="blade-pr-44px-w-100-box-border-box" >
                    <button type="button" onclick="togglePw('current_password','icon-cp-cur')" aria-label="Tampilkan"  class="blade-password-toggle" >
                        <svg class="i blade-w-20px-h-20px" id="icon-cp-cur" ><use href="#i-eye"/></svg>
                    </button>
                </span>
                @error('current_password')<span class="err blade-d-block" data-validation-error-for="current_password" >{{ $message }}</span>@enderror
            </label>
        @endif

        <label for="password"  class="blade-pos-relative" >
            Kata sandi baru (minimal 10 karakter, berisi huruf dan angka)
            <span class="pw-wrap blade-d-block-pos-relative" >
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" pattern="(?=.*[A-Za-z])(?=.*[0-9]).+" data-validation-pattern-message="Tambahkan minimal satu huruf dan satu angka." required autofocus  class="blade-pr-44px-w-100-box-border-box" >
                <button type="button" onclick="togglePw('password','icon-cp-new')" aria-label="Tampilkan"  class="blade-password-toggle" >
                    <svg class="i blade-w-20px-h-20px" id="icon-cp-new" ><use href="#i-eye"/></svg>
                </button>
            </span>
            @error('password')<span class="err blade-d-block" data-validation-error-for="password" >{{ $message }}</span>@enderror
        </label>

        <label for="password_confirmation"  class="blade-pos-relative" >
            Ketik ulang kata sandi baru
            <span class="pw-wrap blade-d-block-pos-relative" >
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" data-match="password" required  class="blade-pr-44px-w-100-box-border-box" >
                <button type="button" onclick="togglePw('password_confirmation','icon-cp-conf')" aria-label="Tampilkan"  class="blade-password-toggle" >
                    <svg class="i blade-w-20px-h-20px" id="icon-cp-conf" ><use href="#i-eye"/></svg>
                </button>
            </span>
        </label>

        <button class="btn" type="submit">Simpan dan lanjut</button>
    </form>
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
