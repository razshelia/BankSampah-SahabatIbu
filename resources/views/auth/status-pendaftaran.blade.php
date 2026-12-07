@extends('layouts.guest', ['title' => 'Status pendaftaran · Bank Sampah Sahabat Ibu', 'dataView' => 'scan'])

@section('content')
<section class="box g">
    <small class="kick">Status pendaftaran</small>

    @if($user->status === \App\Models\User::STATUS_MENUNGGU)
        <h1>Langkah 2 dari 2: menunggu persetujuan pengurus</h1>
        <p class="lead">Halo, <b>{{ $user->name }}</b> ({{ $user->email }}). Alamat email Ibu sudah terverifikasi.</p>
        <span class="pill">Menunggu</span>

        <ol class="verify-steps" aria-label="Tahap pendaftaran">
            <li class="verify-step is-done">
                <span class="verify-step-num" aria-hidden="true">&#10003;</span>
                <div>
                    <strong>Langkah 1 dari 2: cek email Ibu</strong>
                    <small>Email Ibu sudah terkonfirmasi.</small>
                </div>
            </li>
            <li class="verify-step is-active">
                <span class="verify-step-num" aria-hidden="true">2</span>
                <div>
                    <strong>Langkah 2 dari 2: menunggu persetujuan pengurus</strong>
                    <small>Pengurus memeriksa data sebelum akun diaktifkan.</small>
                </div>
            </li>
        </ol>

        <h2>Sambil menunggu, Ibu bisa:</h2>
        <ul>
            <li>Menghubungi pengurus jika perlu bantuan</li>
            <li>Melengkapi data atau mengganti kata sandi</li>
            <li>Keluar dari akun dan kembali lagi nanti untuk melihat status</li>
        </ul>

        <p class="lead blade-mt-14px" >
            Ibu bisa mulai menyetor dan mengajukan penarikan setelah akun disetujui.
        </p>
    @elseif($user->status === \App\Models\User::STATUS_DITOLAK)
        <h1>Pendaftaran belum disetujui</h1>
        <p class="lead">Halo, <b>{{ $user->name }}</b> ({{ $user->email }}).</p>
        <span class="pill no">Ditolak</span>

        @if($user->alasan_penolakan)
            <div  class="blade-error-alert-compact" >
                <b>Catatan dari pengurus:</b><br>
                {{ $user->alasan_penolakan }}
            </div>
        @endif

        <p class="lead blade-mt-14px" >
            Hubungi pengurus RT/RW jika Ibu ingin menanyakan keputusan ini.
        </p>

        <h2>Perbaiki data dan ajukan ulang</h2>
        <p class="lead">Perbarui nama, telepon, atau domisili yang perlu dikoreksi. Setelah dikirim, status pendaftaran kembali menunggu pemeriksaan pengurus.</p>

        <form class="f" method="POST" action="{{ route('account.status.resubmit') }}" novalidate>
            @csrf
            <label for="name">
                Nama lengkap
                <input id="name" name="name" type="text" autocomplete="name" value="{{ old('name', $user->name) }}" maxlength="100" required>
                @error('name')<span class="err blade-d-block" data-validation-error-for="name" >{{ $message }}</span>@enderror
            </label>

            <label for="email">
                Email akun
                <input id="email" type="email" value="{{ $user->email }}" readonly disabled>
                <small>Email akun tidak dapat diubah dari halaman ini.</small>
            </label>

            <label for="telepon">
                Telepon / WhatsApp
                <input id="telepon" name="telepon" type="tel" autocomplete="tel" value="{{ old('telepon', $nasabah?->telepon) }}" maxlength="20" pattern="[0-9+]+" data-validation-pattern-message="Gunakan angka dan tanda + saja. Hapus spasi atau tanda hubung." required>
                @error('telepon')<span class="err blade-d-block" data-validation-error-for="telepon" >{{ $message }}</span>@enderror
            </label>

            @include('partials.alamat-fields', ['nasabah' => $nasabah])

            <button class="btn" type="submit">Simpan perbaikan dan ajukan ulang</button>
        </form>
    @else
        <h1>Akun {{ ucfirst($user->status) }}</h1>
        <p class="lead">Halo, <b>{{ $user->name }}</b>.</p>
        <span class="pill {{ $user->status === \App\Models\User::STATUS_AKTIF ? 'ok' : 'no' }}">{{ ucfirst($user->status) }}</span>
    @endif

    <div class="row blade-mt-20px" >
        <form method="POST" action="{{ route('logout') }}"  class="blade-m-0" >
            @csrf
            <button class="btn o" type="submit">Keluar</button>
        </form>
    </div>
</section>
@endsection
