@extends('layouts.guest', ['title' => 'Tautan tidak berlaku · Bank Sampah Sahabat Ibu', 'dataView' => 'luar'])

@section('content')
<section class="box g verify-box">
    <small class="kick">Konfirmasi email</small>
    <h1>Tautan konfirmasi <em>sudah tidak berlaku</em></h1>
    <p class="lead">Tautan di email berlaku {{ $durasi }} sejak dikirim. Tautan yang terpotong saat disalin juga ditolak. Ibu bisa meminta tautan baru dengan tiga langkah ini.</p>

    <ol class="verify-steps" aria-label="Cara meminta tautan baru">
        <li class="verify-step is-active">
            <span class="verify-step-num" aria-hidden="true">1</span>
            <div><strong>Masuk</strong><small>Pakai email dan kata sandi yang Ibu daftarkan.</small></div>
        </li>
        <li class="verify-step">
            <span class="verify-step-num" aria-hidden="true">2</span>
            <div><strong>Tekan "Kirim ulang email verifikasi"</strong><small>Tombolnya ada di halaman cek email.</small></div>
        </li>
        <li class="verify-step">
            <span class="verify-step-num" aria-hidden="true">3</span>
            <div><strong>Buka email terbaru</strong><small>Tekan tombol konfirmasi di email yang paling baru.</small></div>
        </li>
    </ol>

    <div class="verify-actions">
        @auth
            <a class="btn verify-btn-full" href="{{ route('verification.notice') }}">Kirim tautan baru</a>
        @else
            <a class="btn verify-btn-full" href="{{ route('login') }}">Masuk untuk meminta tautan baru</a>
        @endauth
    </div>
</section>
@endsection
