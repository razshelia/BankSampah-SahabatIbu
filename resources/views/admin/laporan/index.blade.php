@extends('layouts.app', ['title' => 'Laporan Rekapitulasi · Bank Sampah Sahabat Ibu', 'dataView' => 'riwayat', 'pageTitle' => 'Laporan Operasional'])

@section('content')
<small class="kick">Laporan</small>
<h1>Laporan <em>kegiatan</em></h1>

<form class="f frow blade-mb-20px" method="GET" action="{{ route('admin.laporan.index') }}" >
    <label>
        Dari tanggal
        <input name="start_date" type="date" value="{{ $startDate }}">
    </label>
    <label>
        Sampai tanggal
        <input name="end_date" type="date" value="{{ $endDate }}">
    </label>
    <button class="btn sm" type="submit">Terapkan</button>
</form>

<div class="kpi">
    <div class="g">
        <small>Total setoran</small>
        <b>Rp {{ \App\Models\Nasabah::decimalFormat($rekap['total_setoran'] ?? 0, 2, ',', '.') }}</b>
    </div>
    <div class="g">
        <small>Transaksi setoran</small>
        <b>{{ $rekap['jumlah_setoran'] ?? 0 }}</b>
    </div>
    <div class="g">
        <small>Total berat sampah</small>
        <b>{{ \App\Models\Nasabah::decimalFormat($rekap['total_berat'] ?? 0, 2, ',', '.') }} kg</b>
    </div>
    <div class="g">
        <small>Dana dicairkan</small>
        <b>Rp {{ \App\Models\Nasabah::decimalFormat($rekap['total_penarikan'] ?? 0, 0, ',', '.') }}</b>
    </div>
</div>

@php
    $totalSetoranRp = (string) ($rekap['total_setoran'] ?? '0');
    $totalCair = (string) ($rekap['total_penarikan'] ?? '0');
    $top = collect($rekapNasabah)->sort(
        fn ($a, $b) => bccomp((string) ($b->total_nilai ?? 0), (string) ($a->total_nilai ?? 0), 2)
    )->take(5)->values();
    $topMaks = (string) ($top->first()->total_nilai ?? '1.00');
    if (bccomp($topMaks, '1.00', 2) < 0) $topMaks = '1.00';
    $maksDana = bccomp($totalSetoranRp, $totalCair, 2) >= 0 ? $totalSetoranRp : $totalCair;
    if (bccomp($maksDana, '1.00', 2) < 0) $maksDana = '1.00';
@endphp
<div class="dash">
    <section class="kartu g s4">
        <x-donat judul="Berat sampah per jenis" satuan="kg" :items="collect($rekapJenis)->map(fn ($r) => ['label' => $r->jenis_nama, 'nilai' => $r->total_berat])->all()" />
    </section>
    <section class="kartu g s4">
        <h3>Nasabah dengan setoran terbesar</h3>
        <p class="sub">5 teratas pada periode ini</p>
        @forelse($top as $n)
            <x-progres :label="$n->nama_nasabah" :nilai="$n->total_nilai ?? 0" :maks="$topMaks" :teks="'Rp '.\App\Models\Nasabah::decimalFormat($n->total_nilai ?? 0, 0, ',', '.')" />
        @empty
            <p class="kosong-visual">Belum ada data untuk ditampilkan.</p>
        @endforelse
    </section>
    <section class="kartu g s4">
        <h3>Setoran dan dana dicairkan</h3>
        <p class="sub">Dana yang sudah keluar dibanding nilai setoran</p>
        <x-progres label="Nilai setoran" :nilai="$totalSetoranRp" :maks="$maksDana" :teks="'Rp '.\App\Models\Nasabah::decimalFormat($totalSetoranRp, 0, ',', '.')" />
        <x-progres label="Dana dicairkan" :nilai="$totalCair" :maks="$maksDana" :teks="'Rp '.\App\Models\Nasabah::decimalFormat($totalCair, 0, ',', '.')" warna="kuning" />
    </section>
</div>

<div class="row noprint blade-m-20px-0-g-8px" >
    <a href="{{ route('admin.laporan.export.setoran', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn sm blade-td-none" >
        Unduh Excel setoran (.xlsx)
    </a>
    <a href="{{ route('admin.laporan.export.penarikan', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn sm blade-td-none" >
        Unduh Excel penarikan (.xlsx)
    </a>
    <a href="{{ route('admin.laporan.cetak', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="btn o sm blade-td-none" >
        Cetak laporan
    </a>
</div>

<div class="tabs" data-tabs>
    <section data-tab="Per jenis sampah" data-tab-id="jenis">
    <h2>Rekap per jenis sampah</h2>
    <form class="cari-tabel cari-lokal" role="search" data-laporan-cari>
        <label class="sr" for="cari-rekap-jenis">Cari jenis sampah</label>
        <svg class="i cari-icon-laporan blade-search-icon" aria-hidden="true" viewBox="0 0 24 24" >
            <circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/>
            <path d="M20 20l-4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <input id="cari-rekap-jenis" type="search" maxlength="80" placeholder="Cari jenis sampah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="tbl" data-cari="manual">
        <table>
            <thead>
                <tr>
                    <th>Jenis sampah</th>
                    <th>Total berat</th>
                    <th>Nilai setoran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapJenis as $item)
                    <tr data-laporan-baris>
                        <td><b>{{ $item->jenis_nama }}</b></td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($item->total_berat, 2, ',', '.') }} {{ $item->jenis_satuan ?? 'kg' }}</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($item->total_nilai, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr data-laporan-kosong><td colspan="3">Tidak ada data setoran pada periode ini.</td></tr>
                @endforelse
                <tr data-laporan-tidak-cocok hidden><td colspan="3">Tidak ada jenis sampah yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
    <section data-tab="Per nasabah" data-tab-id="nasabah">
    <h2>Rekap setoran per nasabah</h2>
    <form class="cari-tabel cari-lokal" role="search" data-laporan-cari>
        <label class="sr" for="cari-rekap-nasabah">Cari nasabah</label>
        <svg class="i cari-icon-laporan blade-search-icon" aria-hidden="true" viewBox="0 0 24 24" >
            <circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/>
            <path d="M20 20l-4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <input id="cari-rekap-nasabah" type="search" maxlength="80" placeholder="Cari nomor atau nama nasabah..." autocomplete="off" enterkeyhint="search">
        <button class="btn sm" type="submit">Cari</button>
    </form>
    <div class="tbl" data-cari="manual">
        <table>
            <thead>
                <tr>
                    <th>Nomor nasabah</th>
                    <th>Nama nasabah</th>
                    <th>Jumlah setoran</th>
                    <th>Total berat</th>
                    <th>Total nilai setoran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapNasabah as $nasabah)
                    <tr data-laporan-baris>
                        <td>{{ $nasabah->nomor_nasabah }}</td>
                        <td><b>{{ $nasabah->nama_nasabah }}</b></td>
                        <td>{{ $nasabah->jumlah_setoran }}</td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($nasabah->total_berat, 2, ',', '.') }} kg</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($nasabah->total_nilai, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr data-laporan-kosong><td colspan="5">Tidak ada setoran berhasil per nasabah pada periode ini.</td></tr>
                @endforelse
                <tr data-laporan-tidak-cocok hidden><td colspan="5">Tidak ada nasabah yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
    <section data-tab="Transaksi setoran" data-tab-id="setoran" data-aktif="{{ (request()->hasAny(['q_setoran','setoran_page'])) ? '1' : '' }}">
    <h2>Transaksi setoran pada periode ini</h2>
    @include('partials.cari-tabel', ['cariParam' => 'q_setoran', 'cariHlm' => 'setoran_page', 'placeholder' => 'Cari kode atau nama nasabah...'])
    <div class="tbl" data-cari="server">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Nasabah</th>
                    <th>Total berat</th>
                    <th>Nilai (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($setoranList as $s)
                    <tr>
                        <td><b>{{ $s->kode }}</b></td>
                        <td>{{ $s->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $s->nasabah->user->name ?? '-' }}</td>
                        <td>{{ \App\Models\Nasabah::decimalFormat($s->total_berat, 2, ',', '.') }} kg</td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($s->total_nilai, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada transaksi setoran pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">
        {{ $setoranList->links() }}
    </div>
    </section>
    <section data-tab="Penarikan dicairkan" data-tab-id="penarikan" data-aktif="{{ (request()->hasAny(['q_penarikan','penarikan_page'])) ? '1' : '' }}">
    <h2>Penarikan dana dicairkan pada periode ini</h2>
    @include('partials.cari-tabel', ['cariParam' => 'q_penarikan', 'cariHlm' => 'penarikan_page', 'placeholder' => 'Cari kode atau nama nasabah...'])
    <div class="tbl" data-cari="server">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Dicairkan</th>
                    <th>Nasabah</th>
                    <th>Metode</th>
                    <th>Jumlah (Rp)</th>
                    <th>Catatan atau referensi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penarikanList as $p)
                    <tr>
                        <td><b>{{ $p->kode }}</b></td>
                        <td>{{ $p->dicairkan_pada?->format('d/m/Y H:i') ?? '-' }}</td>
                        <td>{{ $p->nasabah->user->name ?? '-' }}</td>
                        <td>
                            <span class="pill {{ $p->metode === 'transfer' ? 'ok' : '' }}">
                                {{ ucfirst($p->metode ?? 'tunai') }}
                            </span>
                        </td>
                        <td><b>Rp {{ \App\Models\Nasabah::decimalFormat($p->nominal, 0, ',', '.') }}</b></td>
                        <td>{{ $p->catatan_referensi ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada penarikan dicairkan pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">
        {{ $penarikanList->links() }}
    </div>
    </section>
</div>

@push('scripts')
<script>
    window.onAppPageReady(() => {
        document.querySelectorAll('[data-laporan-cari]').forEach((form) => {
            const input = form.querySelector('input[type="search"]');
            const section = form.closest('section');
            const rows = section.querySelectorAll('[data-laporan-baris]');
            const empty = section.querySelector('[data-laporan-kosong]');
            const noMatch = section.querySelector('[data-laporan-tidak-cocok]');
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
