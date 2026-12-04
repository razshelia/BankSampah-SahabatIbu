@extends('layouts.app', ['title' => 'Setoran · Bank Sampah Sahabat Ibu', 'dataView' => 'timbang', 'pageTitle' => 'Setoran Sampah'])

@section('content')
<small class="kick">Setoran</small>
<h1>Daftar <em>setoran</em></h1>

<div class="row blade-mb-16px" >
    <a href="{{ route('admin.setoran.create') }}" class="btn sm blade-td-none" >+ Catat setoran</a>
</div>

<form class="f frow blade-mb-20px" method="GET" action="{{ route('admin.setoran.index') }}" >
    <label>
        Nasabah
        <select name="nasabah_id">
            <option value="">Semua nasabah</option>
            @foreach($nasabahList as $n)
                <option value="{{ $n->id }}" {{ request('nasabah_id') == $n->id ? 'selected' : '' }}>
                    {{ $n->nomor_nasabah }} · {{ $n->user->name }}
                </option>
            @endforeach
        </select>
    </label>

    <label>
        Dari tanggal
        <input name="start_date" type="date" value="{{ request('start_date') }}">
    </label>

    <label>
        Sampai tanggal
        <input name="end_date" type="date" value="{{ request('end_date') }}">
    </label>

    <label>
        Status
        <select name="status">
            <option value="">Semua status</option>
            <option value="berhasil" {{ request('status') === 'berhasil' ? 'selected' : '' }}>Berhasil</option>
            <option value="dibatalkan" {{ request('status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
        </select>
    </label>

    <label>
        Jenis sampah
        <select name="jenis_sampah_id">
            <option value="">Semua jenis sampah</option>
            @foreach($jenisSampahList as $jenis)
                <option value="{{ $jenis->id }}" {{ (string) request('jenis_sampah_id') === (string) $jenis->id ? 'selected' : '' }}>
                    {{ $jenis->nama }}
                </option>
            @endforeach
        </select>
    </label>

    <button class="btn sm" type="submit">Filter</button>
    @if(request('nasabah_id') || request('start_date') || request('end_date') || request('status') || request('jenis_sampah_id'))
        <a href="{{ route('admin.setoran.index') }}" class="btn o sm blade-td-none" >Reset</a>
    @endif
</form>

@include('partials.cari-tabel', ['placeholder' => 'Cari kode, nama, atau nomor nasabah...'])
<div class="tbl" data-cari="server">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal</th>
                <th>Nasabah</th>
                <th>Jenis sampah</th>
                <th>Total berat</th>
                <th>Nilai (Rp)</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transaksiList as $setoran)
                <tr>
                    <td><b>{{ $setoran->kode }}</b></td>
                    <td>{{ $setoran->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $setoran->nasabah->user->name ?? '-' }}</td>
                    <td>
                        @forelse($setoran->detailSetoran as $detail)
                            <span class="pill blade-d-inline-block-m-2px" >
                                {{ $detail->jenisSampah->nama ?? '-' }}
                            </span>
                        @empty
                            -
                        @endforelse
                    </td>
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
                        <div class="row blade-g-6px" >
                            <a href="{{ route('admin.setoran.show', $setoran) }}" class="btn o sm blade-td-none" >Detail</a>

                            @if($setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL)
                                <button class="btn o sm" type="button" onclick="bukaModalBatal({{ $setoran->id }}, '{{ addslashes($setoran->kode) }}', '{{ addslashes($setoran->nasabah->user->name ?? '') }}')">
                                    Batalkan
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada transaksi setoran yang cocok.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="admin-pagination">
    {{ $transaksiList->links() }}
</div>

<dialog id="modal-batal">
    <form method="POST" id="form-batal" class="f blade-minw-320px" >
        @csrf
        <input type="hidden" name="setoran_id" id="setoran-batal-id" value="{{ old('setoran_id') }}">
        <input type="hidden" name="setoran_batal_label" id="setoran-batal-label" value="{{ old('setoran_batal_label') }}">
        <h3>Batalkan Setoran</h3>
        <p class="lead blade-mb-12px" id="ket-setoran-batal" ></p>
        <p  class="blade-fs-12px-c-var-mu-mb-12px" >
            Pembatalan akan mengurangi saldo nasabah sebesar nilai setoran ini.
        </p>

        <label for="alasan_pembatalan">
            Alasan pembatalan (wajib)
            <input id="alasan_pembatalan" name="alasan_pembatalan" type="text" maxlength="255" required value="{{ old('alasan_pembatalan') }}" placeholder="Contoh: Kesalahan timbang atau permintaan nasabah">
            @error('alasan_pembatalan')<span class="err" data-validation-error-for="alasan_pembatalan">{{ $message }}</span>@enderror
        </label>

        <div class="row blade-mt-14px-g-8px" >
            <button class="btn blade-bg-dc2626-bc-b91c1c" type="submit" >Batalkan setoran</button>
            <button class="btn o" type="button" onclick="document.getElementById('modal-batal').close()">Tutup</button>
        </div>
    </form>
</dialog>

<script>
    function bukaModalBatal(id, kode, nama) {
        const modal = document.getElementById('modal-batal');
        const form = document.getElementById('form-batal');
        document.getElementById('ket-setoran-batal').textContent = kode + ' · ' + nama;
        document.getElementById('setoran-batal-id').value = id;
        document.getElementById('setoran-batal-label').value = kode + ' · ' + nama;
        form.action = "{{ url('admin/setoran') }}/" + id + "/batalkan";
        modal.showModal();
    }
</script>
@if($errors->has('alasan_pembatalan') && old('setoran_id'))
    <script>
        window.onAppPageReady(() => {
            const id = Number(document.getElementById('setoran-batal-id').value);
            if (!Number.isInteger(id) || id < 1) return;
            document.getElementById('ket-setoran-batal').textContent = document.getElementById('setoran-batal-label').value;
            document.getElementById('form-batal').action = "{{ url('admin/setoran') }}/" + id + "/batalkan";
            document.getElementById('modal-batal').showModal();
        });
    </script>
@endif
@endsection
