@extends('layouts.app', ['title' => 'Riwayat Setoran · Bank Sampah Sahabat Ibu', 'dataView' => 'riwayat', 'pageTitle' => 'Riwayat Setoran Sampah'])

@section('content')
<small class="kick">Riwayat</small>
<h1>Riwayat <em>setoran sampah</em></h1>
<p class="lead">Lihat semua setoran yang sudah tercatat.</p>

<form method="GET" action="{{ route('nasabah.setoran.index') }}">
    <x-alat tool="riwayat" plat="Buku Tabungan">
        <x-slot:layar>
            <small>Catatan yang tampil</small>
            <b class="angka">{{ $transaksiList->total() }} setoran</b>
        </x-slot:layar>

        <div class="frow baris-filter">
            <label>
                Dari tanggal
                <input name="start_date" type="date" value="{{ request('start_date') }}">
            </label>
            <label>
                Sampai tanggal
                <input name="end_date" type="date" value="{{ request('end_date') }}">
            </label>
            <div class="deret">
                <button class="key g" type="submit">Terapkan</button>
                @if(request('start_date') || request('end_date'))
                    <a href="{{ route('nasabah.setoran.index') }}" class="key p">Reset</a>
                @endif
            </div>
        </div>
    </x-alat>
</form>

@include('partials.cari-tabel', ['placeholder' => 'Cari kode setoran...'])
<div class="tbl" data-cari="server">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Total berat</th>
                <th>Nilai (Rp)</th>
                <th>Status</th>
                <th>Detail</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksiList as $setoran)
                <tr>
                    <td><b>{{ $setoran->kode }}</b></td>
                    <td>{{ $setoran->tanggal->format('d/m/Y') }}</td>
                    <td>{{ \App\Models\Nasabah::decimalFormat($setoran->total_berat, 2, ',', '.') }} kg</td>
                    <td>Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}</td>
                    <td>
                        <span class="pill {{ $setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL ? 'ok' : 'no' }}">
                            {{ ucfirst($setoran->status) }}
                        </span>
                        @if($setoran->status === \App\Models\TransaksiSetoran::STATUS_DIBATALKAN && $setoran->alasan_pembatalan)
                            <small  class="blade-c-var-mu-d-block" >Alasan: {{ $setoran->alasan_pembatalan }}</small>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('nasabah.setoran.show', $setoran) }}" class="btn o sm blade-td-none" >Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Tidak ada setoran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="admin-pagination">
    {{ $transaksiList->links() }}
</div>
@endsection
