@extends('layouts.app', ['title' => 'Detail Setoran ' . $setoran->kode . ' · Bank Sampah Sahabat Ibu', 'dataView' => 'riwayat', 'pageTitle' => 'Detail Setoran Sampah'])

@section('content')
<small class="kick">Riwayat</small>
<h1>Detail setoran <em>{{ $setoran->kode }}</em></h1>
<p class="lead">
    Tanggal: <b>{{ $setoran->tanggal->format('d/m/Y H:i') }}</b> · 
    Status: <span class="pill {{ $setoran->status === 'berhasil' ? 'ok' : 'no' }}">{{ ucfirst($setoran->status) }}</span>
</p>

<div class="kpi blade-mb-24px" >
    <div class="g">
        <small>Total berat</small>
        <b>{{ number_format($setoran->total_berat, 2, ',', '.') }} kg</b>
    </div>
    <div class="g">
        <small>Nilai setoran</small>
        <b>Rp {{ number_format($setoran->total_nilai, 2, ',', '.') }}</b>
    </div>
</div>

@if($setoran->status === 'dibatalkan')
    <div  class="blade-error-alert" >
        <b>Setoran dibatalkan</b><br>
        Setoran ini telah dibatalkan oleh pengurus pada {{ $setoran->dibatalkan_pada?->format('d/m/Y H:i') }}<br>
        Alasan: <em>{{ $setoran->alasan_pembatalan }}</em>
    </div>
@endif

<h2>Rincian sampah yang disetorkan</h2>
<div class="tbl">
    <table>
        <thead>
            <tr>
                <th>Jenis Sampah</th>
                <th>Harga per satuan saat setoran</th>
                <th>Berat</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($setoran->detailSetoran as $detail)
                <tr>
                    <td><b>{{ $detail->jenisSampah->nama ?? '-' }}</b></td>
                    <td>Rp {{ number_format($detail->harga_per_kg, 2, ',', '.') }} / {{ $detail->jenisSampah->satuan ?? 'kg' }}</td>
                    <td>{{ number_format($detail->berat_kg, 2, ',', '.') }} {{ $detail->jenisSampah->satuan ?? 'kg' }}</td>
                    <td><b>Rp {{ number_format($detail->subtotal, 2, ',', '.') }}</b></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr  class="blade-bt-1px-solid-var-bd-fw-bold" >
                <td colspan="2">Total</td>
                <td>{{ number_format($setoran->total_berat, 2, ',', '.') }} kg</td>
                <td>Rp {{ number_format($setoran->total_nilai, 2, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>

<div class="row blade-mt-24px" >
    <a href="{{ route('nasabah.setoran.index') }}" class="btn o sm blade-td-none" >&larr; Kembali ke riwayat setoran</a>
</div>
@endsection
