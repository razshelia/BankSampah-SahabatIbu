@extends('layouts.app', ['title' => 'Detail Setoran ' . $setoran->kode . ' · Bank Sampah Sahabat Ibu', 'dataView' => 'timbang', 'pageTitle' => 'Detail Transaksi Setoran'])

@section('content')
<small class="kick">Setoran</small>
<h1>Detail setoran <em>{{ $setoran->kode }}</em></h1>
<p class="lead">
    Status: <span class="pill {{ $setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL ? 'ok' : 'no' }}">{{ ucfirst($setoran->status) }}</span>
    · Tanggal: <b>{{ $setoran->tanggal->format('d/m/Y H:i') }}</b>
</p>

<div class="kpi blade-mb-24px" >
    <div class="g">
        <small>Nasabah</small>
        <b>{{ $setoran->nasabah->user->name ?? '-' }}</b>
    </div>
    <div class="g">
        <small>Nomor nasabah</small>
        <b>{{ $setoran->nasabah->nomor_nasabah ?? '-' }}</b>
    </div>
    <div class="g">
        <small>Total berat</small>
        <b>{{ \App\Models\Nasabah::decimalFormat($setoran->total_berat, 2, ',', '.') }} kg</b>
    </div>
    <div class="g">
        <small>Nilai setoran</small>
        <b>Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}</b>
    </div>
</div>

@if($setoran->status === \App\Models\TransaksiSetoran::STATUS_DIBATALKAN)
    <div  class="blade-error-alert" >
        <b>Setoran dibatalkan</b><br>
        Dibatalkan oleh: <b>{{ $setoran->dibatalkanOleh?->name ?? 'Pengurus' }}</b> pada {{ $setoran->dibatalkan_pada?->format('d/m/Y H:i') }}<br>
        Alasan: <em>{{ $setoran->alasan_pembatalan }}</em>
    </div>
@endif

<h2>Rincian sampah</h2>
<div class="tbl">
    <table>
        <thead>
            <tr>
                <th>Jenis sampah</th>
                <th>Harga per satuan saat setoran</th>
                <th>Berat</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($setoran->detail as $detail)
                <tr>
                    <td><b>{{ $detail->jenisSampah->nama ?? '-' }}</b></td>
                    <td>Rp {{ \App\Models\Nasabah::decimalFormat($detail->harga_per_kg, 2, ',', '.') }} / {{ $detail->jenisSampah->satuan ?? 'kg' }}</td>
                    <td>{{ \App\Models\Nasabah::decimalFormat($detail->berat_kg, 2, ',', '.') }} {{ $detail->jenisSampah->satuan ?? 'kg' }}</td>
                    <td><b>Rp {{ \App\Models\Nasabah::decimalFormat($detail->subtotal, 2, ',', '.') }}</b></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr  class="blade-bt-1px-solid-var-bd-fw-bold" >
                <td colspan="2">Total</td>
                <td>{{ \App\Models\Nasabah::decimalFormat($setoran->total_berat, 2, ',', '.') }} kg</td>
                <td>Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>

<div class="row blade-mt-24px-g-8px" >
    <a href="{{ route('admin.setoran.index') }}" class="btn o sm blade-td-none" >&larr; Kembali ke daftar setoran</a>
    
    @if($setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL)
        <button class="btn o sm blade-bc-ef4444-c-fca5a5" type="button" onclick="document.getElementById('modal-batal').showModal()" >
            Batalkan setoran
        </button>
    @endif
</div>

@if($setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL)
    <dialog id="modal-batal">
        <form method="POST" action="{{ route('admin.setoran.batalkan', $setoran) }}" class="f blade-minw-320px" >
            @csrf
            <h3>Batalkan Setoran</h3>
            <p class="lead blade-mb-12px" >{{ $setoran->kode }} · {{ $setoran->nasabah->user->name ?? '' }}</p>
            <p  class="blade-fs-12px-c-var-mu-mb-12px" >
                Pembatalan akan mengurangi saldo nasabah sebesar Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}.
            </p>

            <label for="alasan_pembatalan">
                Alasan pembatalan (wajib)
                <input id="alasan_pembatalan" name="alasan_pembatalan" type="text" maxlength="255" value="{{ old('alasan_pembatalan') }}" required placeholder="Contoh: Kesalahan timbangan">
                @error('alasan_pembatalan')<span class="err" data-validation-error-for="alasan_pembatalan">{{ $message }}</span>@enderror
            </label>

            <div class="row blade-mt-14px-g-8px" >
                <button class="btn blade-bg-dc2626-bc-b91c1c" type="submit" >Batalkan setoran</button>
                <button class="btn o" type="button" onclick="document.getElementById('modal-batal').close()">Tutup</button>
            </div>
        </form>
    </dialog>
    @if($errors->has('alasan_pembatalan'))
        <script>window.onAppPageReady(() => document.getElementById('modal-batal').showModal());</script>
    @endif
@endif
@endsection
