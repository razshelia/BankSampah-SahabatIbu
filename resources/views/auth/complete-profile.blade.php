@extends('layouts.guest', ['title' => 'Lengkapi data · Bank Sampah Sahabat Ibu', 'dataView' => 'scan'])

@section('content')
<section class="box g">
    <small class="kick">Akun Google</small>
    <h1>Lengkapi <em>data Ibu</em></h1>
    <p class="lead"><b>{{ $user->name }}</b>, lengkapi nomor telepon dan alamat agar pengurus dapat memeriksa pendaftaran Ibu.</p>

    <form class="f" method="POST" action="{{ route('profile.complete.store') }}" data-form-draft="complete-profile" novalidate>
        @csrf

        <label for="telepon">
            Telepon
            <input id="telepon" name="telepon" type="tel" autocomplete="tel" value="{{ old('telepon') }}" maxlength="20" pattern="[0-9+]+" data-validation-pattern-message="Gunakan angka dan tanda + saja. Hapus spasi atau tanda hubung." required autofocus>
            @error('telepon')<span class="err blade-d-block" data-validation-error-for="telepon" >{{ $message }}</span>@enderror
        </label>

        @include('partials.alamat-fields')

        <label class="ck" for="persetujuan_privasi">
            <input id="persetujuan_privasi" name="persetujuan_privasi" type="checkbox" value="1" {{ old('persetujuan_privasi') ? 'checked' : '' }} required>
            <span>Saya menyetujui pemrosesan data pribadi saya sesuai <a class="lk" href="{{ route('privacy.policy') }}" target="_blank" rel="noopener">Kebijakan Privasi</a>.</span>
        </label>
        @error('persetujuan_privasi')<span class="err blade-d-block" data-validation-error-for="persetujuan_privasi" >{{ $message }}</span>@enderror

        <button class="btn" type="submit">Simpan dan lanjutkan</button>
    </form>
</section>
@endsection
