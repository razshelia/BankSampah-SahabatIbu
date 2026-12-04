@extends('layouts.app', ['title' => 'Ringkasan Pengurus · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Ringkasan pengurus'])

@section('content')
<small class="kick">Beranda pengurus</small>
<h1>Ringkasan <em>bank sampah</em></h1>
@if(session('auth.logged_in_at'))
    <p class="sub">Sesi masuk aktif sejak {{ \Illuminate\Support\Carbon::parse(session('auth.logged_in_at'))->format('d/m/Y H:i') }}</p>
@endif

<div class="kpi-ikon">
    <div class="g">
        <span class="ik"><svg aria-hidden="true"><use href="#i-users"/></svg></span>
        <small>Nasabah aktif</small>
        <b data-hitung="{{ $totalNasabahAktif }}">{{ $totalNasabahAktif }}</b>
    </div>
    <div class="g">
        <span class="ik"><svg aria-hidden="true"><use href="#i-scale"/></svg></span>
        <small>Total setoran</small>
        <b data-hitung="{{ $totalSetoranSukses }}" data-desimal="2" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($totalSetoranSukses, 2, ',', '.') }}</b>
        <span class="sub" data-hitung="{{ $totalBeratSukses }}" data-desimal="2" data-akhiran=" kg terkumpul">{{ \App\Models\Nasabah::decimalFormat($totalBeratSukses, 2, ',', '.') }} kg terkumpul</span>
    </div>
    <div class="g kuning">
        <span class="ik"><svg aria-hidden="true"><use href="#i-cash"/></svg></span>
        <small>Penarikan menunggu</small>
        <b data-hitung="{{ $totalPenarikanMenunggu }}">{{ $totalPenarikanMenunggu }}</b>
    </div>
    <div class="g kuning">
        <span class="ik"><svg aria-hidden="true"><use href="#i-hourglass"/></svg></span>
        <small>Pendaftar menunggu</small>
        <b data-hitung="{{ $totalPendaftarMenunggu }}">{{ $totalPendaftarMenunggu }}</b>
    </div>
</div>

<div class="row blade-mb-12px" >
    <a href="{{ route('admin.setoran.create') }}" class="btn sm blade-td-none" >+ Catat setoran</a>
    <a href="{{ route('admin.nasabah.create') }}" class="btn o sm blade-td-none" >+ Tambah nasabah</a>
</div>

@php
    $totalDana = (string) $totalSaldoTersimpan;
    $saldoBebas = bcsub($totalDana, (string) $totalSaldoDitahan, 2);
    if (bccomp($saldoBebas, '0', 2) < 0) $saldoBebas = '0.00';
    $maksSaldo = bccomp($totalDana, '1.00', 2) > 0 ? $totalDana : '1.00';
    $jumlahTarik = array_sum($statusPenarikan);
    $labelStatus = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'dicairkan' => 'Dicairkan', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
    $warnaStatus = ['menunggu' => 'kuning', 'disetujui' => 'biru', 'dicairkan' => 'hijau', 'ditolak' => 'merah', 'dibatalkan' => 'merah'];
@endphp
<div class="dash">
    <section class="kartu g s8">
        <x-batang judul="Nilai setoran 6 bulan terakhir" awalan="Rp " tinggi="120" :hitung="true" :items="collect($grafikBulan)->map(fn ($b) => ['label' => $b['label'], 'nilai' => $b['nilai']])->all()" />
    </section>
    <section class="kartu g s4">
        <x-donat judul="Sampah terkumpul per jenis" satuan="kg" :hitung="true" :items="$rekapSampah->map(fn ($r) => ['label' => $r->nama, 'nilai' => $r->total_berat])->all()" />
    </section>
    <section class="kartu g s6">
        <h3>Dana nasabah</h3>
        <p class="sub">Saldo tersimpan: <span data-hitung="{{ $totalDana }}" data-awalan="Rp ">Rp {{ \App\Models\Nasabah::decimalFormat($totalDana, 0, ',', '.') }}</span></p>
        <x-progres label="Saldo ditahan untuk penarikan" :nilai="$totalSaldoDitahan" :maks="$maksSaldo"
                   :teks="'Rp '.\App\Models\Nasabah::decimalFormat($totalSaldoDitahan, 0, ',', '.')" :hitung="$totalSaldoDitahan" hitung-awalan="Rp " warna="kuning" />
        <x-progres label="Saldo bebas" :nilai="$saldoBebas" :maks="$maksSaldo"
                   :teks="'Rp '.\App\Models\Nasabah::decimalFormat($saldoBebas, 0, ',', '.')" :hitung="$saldoBebas" hitung-awalan="Rp " />
        <p class="sub blade-mt-12px" >Dana untuk pengajuan yang masih diproses ditahan sementara; saldo tersedia berasal dari setoran berhasil dikurangi penarikan yang sudah dicairkan.</p>
    </section>
    <section class="kartu g s6">
        <h3>Status pengajuan penarikan</h3>
        <p class="sub"><span data-hitung="{{ $jumlahTarik }}">{{ $jumlahTarik }}</span> pengajuan seluruhnya</p>
        @foreach ($labelStatus as $kode => $nama)
            <x-progres :label="$nama" :nilai="$statusPenarikan[$kode] ?? 0" :maks="max(1, $jumlahTarik)"
                       :teks="($statusPenarikan[$kode] ?? 0).' pengajuan'" :hitung="$statusPenarikan[$kode] ?? 0" hitung-akhiran=" pengajuan" :warna="$warnaStatus[$kode]" />
        @endforeach
    </section>
</div>

<div class="tabs" data-tabs>
    <section data-tab="Setoran terbaru" data-tab-id="setoran" data-tab-n="{{ $setoranTerbaru->count() }}">
    <h2>Setoran terbaru</h2>
    <form class="cari-tabel cari-lokal" role="search" data-dashboard-cari>
        <label class="sr" for="cari-setoran-terbaru">Cari setoran terbaru</label>
        <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
        <input id="cari-setoran-terbaru" type="search" maxlength="80" placeholder="Cari kode atau nama nasabah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="tbl" data-cari="manual">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Nasabah</th>
                    <th>Total berat</th>
                    <th>Nilai</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setoranTerbaru as $setoran)
                    <tr data-dashboard-baris>
                        <td><b>{{ $setoran->nomor_setoran }}</b></td>
                        <td>{{ $setoran->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $setoran->nasabah->user->name ?? '-' }}</td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($setoran->total_berat, 2, ',', '.') }} kg</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($setoran->total_nilai, 2, ',', '.') }}</td>
                        <td>
                            <span class="pill {{ $setoran->status === \App\Models\TransaksiSetoran::STATUS_BERHASIL ? 'ok' : 'no' }}">
                                {{ ucfirst($setoran->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.setoran.show', $setoran) }}" class="btn o sm blade-td-none" >Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr data-dashboard-kosong><td colspan="7">Belum ada transaksi setoran.</td></tr>
                @endforelse
                <tr data-dashboard-tidak-cocok hidden><td colspan="7">Tidak ada setoran yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
    <section data-tab="Penarikan terbaru" data-tab-id="penarikan" data-tab-n="{{ $penarikanTerbaru->count() }}">
    <h2>Penarikan terbaru</h2>
    <form class="cari-tabel cari-lokal" role="search" data-dashboard-cari>
        <label class="sr" for="cari-penarikan-terbaru">Cari penarikan terbaru</label>
        <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
        <input id="cari-penarikan-terbaru" type="search" maxlength="80" placeholder="Cari kode atau nama nasabah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="tbl" data-cari="manual">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Diajukan</th>
                    <th>Nasabah</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penarikanTerbaru as $penarikan)
                    <tr data-dashboard-baris>
                        <td><b>{{ $penarikan->nomor_penarikan }}</b></td>
                        <td>{{ $penarikan->diajukan_pada->format('d/m/Y H:i') }}</td>
                        <td>{{ $penarikan->nasabah->user->name ?? '-' }}</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($penarikan->nominal, 0, ',', '.') }}</td>
                        <td>
                            <span class="pill {{ in_array($penarikan->status, [\App\Models\PenarikanDana::STATUS_DICAIRKAN, \App\Models\PenarikanDana::STATUS_DISETUJUI], true) ? 'ok' : ($penarikan->status === \App\Models\PenarikanDana::STATUS_MENUNGGU ? '' : 'no') }}">
                                {{ ucfirst($penarikan->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.penarikan.index') }}" class="btn o sm blade-td-none" >Kelola</a>
                        </td>
                    </tr>
                @empty
                    <tr data-dashboard-kosong><td colspan="6">Belum ada pengajuan penarikan dana.</td></tr>
                @endforelse
                <tr data-dashboard-tidak-cocok hidden><td colspan="6">Tidak ada penarikan yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
    <section data-tab="Rekap per jenis" data-tab-id="rekap" data-tab-n="{{ $rekapSampah->count() }}">
    <h2>Sampah terkumpul per jenis</h2>
    <form class="cari-tabel cari-lokal" role="search" data-dashboard-cari>
        <label class="sr" for="cari-rekap-sampah">Cari jenis sampah</label>
        <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
        <input id="cari-rekap-sampah" type="search" maxlength="80" placeholder="Cari jenis sampah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="tbl" data-cari="manual">
        <table>
            <thead>
                <tr>
                    <th>Jenis</th>
                    <th>Berat terkumpul</th>
                    <th>Nilai setoran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapSampah as $rekap)
                    <tr data-dashboard-baris>
                        <td><b>{{ $rekap->nama }}</b></td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($rekap->total_berat, 2, ',', '.') }} {{ $rekap->satuan ?? 'kg' }}</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($rekap->total_nilai, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr data-dashboard-kosong><td colspan="3">Belum ada data sampah terkumpul.</td></tr>
                @endforelse
                <tr data-dashboard-tidak-cocok hidden><td colspan="3">Tidak ada jenis sampah yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
</div>

@push('scripts')
<script>
    window.onAppPageReady(() => {
        document.querySelectorAll('[data-dashboard-cari]').forEach((form) => {
            const input = form.querySelector('input[type="search"]');
            const section = form.closest('section');
            const rows = section.querySelectorAll('[data-dashboard-baris]');
            const empty = section.querySelector('[data-dashboard-kosong]');
            const noMatch = section.querySelector('[data-dashboard-tidak-cocok]');
            const filterRows = () => {
                const query = input.value.trim().toLowerCase();
                let visible = 0;
                rows.forEach((row) => {
                    const match = !query || row.textContent.toLowerCase().includes(query);
                    row.hidden = !match;
                    if (match) { visible++; }
                });
                if (empty) { empty.hidden = query !== ''; }
                if (noMatch) { noMatch.hidden = query === '' || visible !== 0; }
            };

            input.addEventListener('input', filterRows);
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                filterRows();
            });
        });
    });
</script>
@endpush
@endsection
