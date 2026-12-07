@extends('layouts.guest', ['title' => 'Cek email Ibu · Bank Sampah Sahabat Ibu', 'dataView' => 'luar'])

@section('content')
<section class="box g verify-box">
    <small class="kick">Konfirmasi email</small>
    <h1>Langkah 1 dari 2: <em>cek email Ibu</em></h1>
    <p class="lead">Kirim tautan konfirmasi ke alamat email <b>{{ $user->email }}</b>, lalu periksa kotak masuk atau folder spam dan tekan tombol konfirmasi di dalam pesan.</p>
    @if (session('verification_message'))
        <div class="verify-delivery-message verify-delivery-{{ session('verification_message_type', 'success') }}" role="{{ session('verification_message_type') === 'error' ? 'alert' : 'status' }}">
            {{ session('verification_message') }}
        </div>
    @endif

    <ol class="verify-steps" aria-label="Tahap pendaftaran">
        <li class="verify-step is-active">
            <span class="verify-step-num" aria-hidden="true">1</span>
            <div>
                <strong>Langkah 1 dari 2: cek email Ibu</strong>
                <small>Tekan tautan konfirmasi di email untuk membuktikan alamat email ini milik Ibu.</small>
            </div>
        </li>
        <li class="verify-step">
            <span class="verify-step-num" aria-hidden="true">2</span>
            <div>
                <strong>Langkah 2 dari 2: menunggu persetujuan pengurus</strong>
                <small>Setelah email terkonfirmasi, pengurus memeriksa data Ibu lalu mengaktifkan akun.</small>
            </div>
        </li>
    </ol>

    <div class="verify-actions">
        <p class="sub verify-resend-intro">Belum menerima email verifikasi? Kirim ulang tautannya di sini.</p>
        <form method="POST" action="{{ route('verification.send') }}" class="blade-m-0">
            @csrf
            <button
                type="submit"
                id="btn-kirim-ulang"
                class="btn verify-btn-full"
                data-cooldown="{{ max(0, (int) ($cooldownSeconds ?? 0)) }}"
                @if(($cooldownSeconds ?? 0) > 0) disabled @endif
            >
                @if(($cooldownSeconds ?? 0) > 0)
                    Kirim ulang email verifikasi ({{ (int) $cooldownSeconds }} detik)
                @else
                    Kirim ulang email verifikasi
                @endif
            </button>
        </form>
        <p id="verify-cooldown-note" class="sub verify-cooldown-note" aria-live="polite" @if(($cooldownSeconds ?? 0) <= 0) hidden @endif>
            Tunggu <span id="verify-cooldown-sec">{{ max(0, (int) ($cooldownSeconds ?? 0)) }}</span> detik sebelum mengirim ulang.
        </p>
    </div>

    @if(is_null($user->google_id) && $user->status === \App\Models\User::STATUS_MENUNGGU)
        <div class="verify-change-wrap">
            <p class="sub verify-change-toggle">
                Salah ketik alamat email?
                <a class="lk" href="#ganti-email" id="toggle-ganti-email" aria-expanded="{{ $errors->has('email') ? 'true' : 'false' }}" aria-controls="form-ganti-email">Ganti alamat email</a>
            </p>
            <form
                id="form-ganti-email"
                class="f verify-change-form"
                method="POST"
                action="{{ route('verification.email.update') }}"
                novalidate
                @unless($errors->has('email')) hidden @endunless
            >
                @csrf
                <label for="email-baru">
                    Alamat email baru
                    <input id="email-baru" name="email" type="email" autocomplete="email" value="{{ old('email', $user->email) }}" maxlength="255" required>
                    @error('email')<span class="err blade-d-block" data-validation-error-for="email">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="btn o verify-btn-full">Simpan email baru dan kirim tautan</button>
            </form>
        </div>
    @endif

    <div class="row blade-mt-20px">
        <form method="POST" action="{{ route('logout') }}" class="blade-m-0">
            @csrf
            <button class="btn o" type="submit">Keluar</button>
        </form>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.getElementById('btn-kirim-ulang');
    var note = document.getElementById('verify-cooldown-note');
    var secEl = document.getElementById('verify-cooldown-sec');
    if (btn) {
        var remaining = Number(btn.getAttribute('data-cooldown') || '0');
        if (remaining > 0) {
            var timer = window.setInterval(function () {
                remaining -= 1;
                if (remaining <= 0) {
                    window.clearInterval(timer);
                    btn.disabled = false;
                    btn.textContent = 'Kirim ulang email verifikasi';
                    if (note) { note.hidden = true; }
                    return;
                }
                btn.textContent = 'Kirim ulang email verifikasi (' + remaining + ' detik)';
                if (secEl) { secEl.textContent = String(remaining); }
            }, 1000);
        }
    }

    var toggle = document.getElementById('toggle-ganti-email');
    var form = document.getElementById('form-ganti-email');
    if (toggle && form) {
        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            var isHidden = form.hidden;
            form.hidden = !isHidden;
            toggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            if (isHidden) {
                var input = document.getElementById('email-baru');
                if (input) { input.focus(); input.select(); }
            }
        });
    }
});
</script>
@endsection
