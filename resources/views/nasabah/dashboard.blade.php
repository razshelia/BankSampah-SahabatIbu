@extends('layouts.app', ['title' => 'Ringkasan Nasabah · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Ringkasan nasabah'])

@section('content')
<small class="kick">Dashboard</small>
<h1>Halo, <em>{{ $user->name }}</em></h1>
<p class="lead">Nomor nasabah: <b>{{ $nasabah->nomor_nasabah }}</b></p>
@if(session('auth.logged_in_at'))
    <p class="sub">Sesi masuk aktif sejak {{ \Illuminate\Support\Carbon::parse(session('auth.logged_in_at'))->format('d/m/Y H:i') }}</p>
@endif

<x-alat tool="scan" plat="Cek saldo">
    <x-slot:layar>
        <small>Saldo tersedia</small>
        <b class="angka" data-hitung="{{ $nasabah->saldo_tersedia }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($nasabah->saldo_tersedia, 0, ',', '.') }}</b>
        <div class="kisi blade-mt-14px" >
            <div>
                <small>Sedang ditahan</small>
                <b class="angka kecil kuning" data-hitung="{{ $nasabah->saldo_ditahan }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($nasabah->saldo_ditahan, 0, ',', '.') }}</b>
            </div>
            <div>
                <small>Total berat setoran</small>
                <b class="angka kecil" data-hitung="{{ $totalBeratSetoran }}" data-desimal="2" data-akhiran=" kg">{{ \App\Models\Nasabah::decimalFormat($totalBeratSetoran, 2, ',', '.') }} kg</b>
            </div>
            <div>
                <small>Total setoran</small>
                <b class="angka kecil" data-hitung="{{ $totalNilaiSetoran }}" data-desimal="2" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($totalNilaiSetoran, 2, ',', '.') }}</b>
            </div>
        </div>
    </x-slot:layar>

    <div class="deret">
        <a href="{{ route('nasabah.penarikan.index') }}" class="key r besar">Ajukan penarikan</a>
        <a href="{{ route('nasabah.setoran.index') }}" class="key p">Riwayat setoran</a>
        <a href="{{ route('nasabah.katalog.index') }}" class="key p">Harga hari ini</a>
    </div>
</x-alat>

@php
    $totalSaldo = (string) $nasabah->saldo;
    $ditahan = (string) $nasabah->saldo_ditahan;
    $saldoTersedia = bcsub($totalSaldo, $ditahan, 2);
    if (bccomp($saldoTersedia, '0', 2) < 0) $saldoTersedia = '0.00';
    $rataRataSetoran = $jumlahTransaksiSetoran > 0
        ? \App\Models\Nasabah::decimalRound(bcdiv((string) $totalNilaiSetoran, (string) $jumlahTransaksiSetoran, 4), 2)
        : '0.00';
@endphp
<div class="dash">
    <section class="kartu g s6">
        <h3>Saldo saya</h3>
        <p class="sub">Total saldo: <span data-hitung="{{ $totalSaldo }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($totalSaldo, 0, ',', '.') }}</span></p>
        <x-progres label="Tersedia untuk ditarik" :nilai="$saldoTersedia" :maks="$totalSaldo"
                   :teks="'Rp '.\App\Models\Nasabah::decimalFormat($saldoTersedia, 0, ',', '.')" :hitung="$saldoTersedia" hitung-awalan="Rp " />
        <x-progres label="Sedang ditahan" :nilai="$ditahan" :maks="$totalSaldo"
                   :teks="'Rp '.\App\Models\Nasabah::decimalFormat($ditahan, 0, ',', '.')" :hitung="$ditahan" hitung-awalan="Rp " warna="kuning" />
        <dl class="mini-stat">
            <div><dt>Kali setor</dt><dd data-hitung="{{ $jumlahTransaksiSetoran }}">{{ $jumlahTransaksiSetoran }}</dd></div>
            <div><dt>Total berat</dt><dd data-hitung="{{ $totalBeratSetoran }}" data-desimal="2" data-akhiran=" kg">{{ \App\Models\Nasabah::decimalFormat($totalBeratSetoran, 2, ',', '.') }} kg</dd></div>
            <div><dt>Rata-rata setoran</dt><dd data-hitung="{{ $rataRataSetoran }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($rataRataSetoran, 0, ',', '.') }}</dd></div>
            <div><dt>Setor terakhir</dt><dd>{{ $setoranTerbaru->first()?->tanggal?->format('d/m/Y') ?? '-' }}</dd></div>
        </dl>
    </section>
    <section class="kartu g s6">
        <x-donat judul="Sampah yang pernah saya setor" satuan="kg" :hitung="true" :items="$rekapJenis->map(fn ($r) => ['label' => $r->nama, 'nilai' => $r->total_berat])->all()" />
    </section>
    <section class="kartu g">
        <x-batang judul="Nilai setoran saya 6 bulan terakhir" awalan="Rp " tinggi="120" :hitung="true" :items="collect($grafikBulan)->map(fn ($b) => ['label' => $b['label'], 'nilai' => $b['nilai']])->all()" />
    </section>
</div>

<div class="tabs" data-tabs>
    <section data-tab="Setoran terbaru" data-tab-id="setoran" data-tab-n="{{ $setoranTerbaru->count() }}">
    <h2>Setoran terbaru</h2>
    <div class="tbl">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Total berat</th>
                    <th>Nilai (Rp)</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setoranTerbaru as $setoran)
                    <tr>
                        <td><b>{{ $setoran->kode }}</b></td>
                        <td>{{ $setoran->tanggal->format('d/m/Y') }}</td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($setoran->total_berat, 2, ',', '.') }} kg</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}</td>
                        <td>
                            <span class="pill {{ $setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL ? 'ok' : 'no' }}">
                                {{ ucfirst($setoran->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('nasabah.setoran.show', $setoran) }}" class="btn o sm blade-td-none" >Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada setoran yang tercatat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </section>
    <section data-tab="Penarikan aktif" data-tab-id="penarikan" data-tab-n="{{ $penarikanAktif->count() }}">
    <h2>Pengajuan penarikan aktif</h2>
    @if($penarikanAktif->isNotEmpty())
        <div class="tbl">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Diajukan</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penarikanAktif as $tarik)
                        <tr>
                            <td><b>{{ $tarik->kode }}</b></td>
                            <td>{{ $tarik->diajukan_pada->format('d/m/Y H:i') }}</td>
                            <td><b>Rp {{ \App\Models\Nasabah::decimalFormat($tarik->nominal, 0, ',', '.') }}</b></td>
                            <td>
                                <span class="pill {{ $tarik->status === \App\Models\PenarikanDana::STATUS_DISETUJUI ? 'ok' : '' }}">
                                    {{ ucfirst($tarik->status) }}
                                </span>
                                @if($tarik->status === \App\Models\PenarikanDana::STATUS_DISETUJUI)
                                    <small class="withdrawal-status-note">Menunggu pengurus menyelesaikan pengajuan.</small>
                                @endif
                            </td>
                            <td>
                                @if($tarik->status === \App\Models\PenarikanDana::STATUS_MENUNGGU)
                                    <button
                                        class="btn o sm"
                                        type="button"
                                        data-id="{{ $tarik->id }}"
                                        data-kode="{{ $tarik->kode }}"
                                        data-nominal="Rp {{ \App\Models\Nasabah::decimalFormat($tarik->nominal, 0, ',', '.') }}"
                                        onclick="bukaModalBatalkanPenarikan(this)">
                                        Batalkan
                                    </button>
                                @elseif($tarik->metode === 'transfer')
                                    <small class="withdrawal-status-note">Sedang diproses untuk transfer</small>
                                @else
                                    <small class="withdrawal-status-note">Silakan temui pengurus untuk menerima uang</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="lead">Belum ada pengajuan penarikan yang aktif.</p>
    @endif
    </section>
</div>
@include('nasabah.partials.modal-batalkan-penarikan')
@endsection
