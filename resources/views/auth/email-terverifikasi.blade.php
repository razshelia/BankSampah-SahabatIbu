@extends('layouts.guest', ['title' => 'Email terverifikasi · Bank Sampah Sahabat Ibu', 'dataView' => 'luar'])

@section('content')
<section class="box g verify-box">
    <small class="kick">Konfirmasi email</small>
    <h1>Email Ibu <em>sudah terverifikasi</em></h1>

    @if($status === \App\Models\User::STATUS_AKTIF)
        <p class="lead">Akun Ibu sudah aktif. Masuk dengan email dan kata sandi Ibu untuk mulai memakai Bank Sampah Sahabat Ibu.</p>
    @else
        <p class="lead">Terima kasih. Pengurus akan memeriksa data Ibu, lalu mengaktifkan akun. Masuk lagi nanti untuk melihat statusnya.</p>
    @endif

    <ol class="verify-steps" aria-label="Tahap pendaftaran">
        <li class="verify-step is-done">
            <span class="verify-step-num" aria-hidden="true">&#10003;</span>
            <div>
                <strong>Langkah 1 dari 2: cek email Ibu</strong>
                <small>Email Ibu sudah terkonfirmasi.</small>
            </div>
        </li>
        <li class="verify-step {{ $status === \App\Models\User::STATUS_AKTIF ? 'is-done' : 'is-active' }}">
            <span class="verify-step-num" aria-hidden="true">{!! $status === \App\Models\User::STATUS_AKTIF ? '&#10003;' : '2' !!}</span>
            <div>
                <strong>Langkah 2 dari 2: persetujuan pengurus</strong>
                <small>{{ $status === \App\Models\User::STATUS_AKTIF ? 'Pengurus sudah mengaktifkan akun Ibu.' : 'Pengurus memeriksa data sebelum akun diaktifkan.' }}</small>
            </div>
        </li>
    </ol>

    <div class="verify-actions">
        <a class="btn verify-btn-full" href="{{ route('login') }}">Masuk ke akun</a>
    </div>
</section>
@endsection
