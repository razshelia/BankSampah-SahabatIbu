@extends('layouts.app', ['title' => 'Katalog Sampah · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Katalog Sampah'])

@section('content')
<small class="kick">Katalog sampah</small>
<h1>Jenis dan harga <em>sampah</em></h1>
<p class="lead">Kelola jenis sampah yang diterima dan harga per satuannya. Setiap harga punya tanggal mulai berlaku, jadi setoran lama tidak ikut berubah.</p>

@php
    $rp = fn ($n) => 'Rp '.\App\Models\Nasabah::decimalFormat($n, 0, ',', '.');
    $bukaTambah = $errors->hasAny(['nama', 'satuan', 'harga_awal']);
    $bukaHarga = $errors->hasAny(['jenis_sampah_id', 'harga_per_kg', 'berlaku_mulai']);
@endphp

<div class="kpi-ikon">
    <div class="g">
        <span class="ik"><svg aria-hidden="true"><use href="#i-tag"/></svg></span>
        <small>Jenis aktif</small>
        <b data-hitung="{{ $ringkasan['aktif'] }}">{{ $ringkasan['aktif'] }}</b>
        <span class="sub">{{ $ringkasan['nonaktif'] }} nonaktif</span>
    </div>
    <div class="g {{ $ringkasan['tanpa_harga'] > 0 ? 'kuning' : '' }}">
        <span class="ik"><svg aria-hidden="true"><use href="#i-hourglass"/></svg></span>
        <small>Belum ada harga</small>
        <b>{{ $ringkasan['tanpa_harga'] }}</b>
        <span class="sub">{{ $ringkasan['tanpa_harga'] > 0 ? 'Perlu diisi sebelum dipakai setoran' : 'Semua jenis aktif sudah berharga' }}</span>
    </div>
    <div class="g">
        <span class="ik"><svg aria-hidden="true"><use href="#i-cash"/></svg></span>
        <small>Harga tertinggi</small>
        <b>{{ $ringkasan['tertinggi'] ? $rp($ringkasan['tertinggi']->harga_berlaku->harga_per_kg) : '-' }}</b>
        <span class="sub">{{ $ringkasan['tertinggi']->nama ?? 'Belum ada data' }}</span>
    </div>
    <div class="g">
        <span class="ik"><svg aria-hidden="true"><use href="#i-scale"/></svg></span>
        <small>Rata-rata harga</small>
        <b>{{ $ringkasan['rata_rata'] !== null ? $rp($ringkasan['rata_rata']) : '-' }}</b>
        <span class="sub">dari jenis yang sudah berharga</span>
    </div>
</div>

<div class="tabs" data-tabs>
    <section data-tab="Daftar sampah" data-tab-id="daftar" data-tab-n="{{ $jenisList->count() }}">
        <form class="cari-tabel cari-lokal" role="search" data-kartu-cari>
            <label class="sr" for="cari-jenis">Cari jenis sampah</label>
            <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
            <input id="cari-jenis" type="search" maxlength="80" placeholder="Cari jenis sampah..." autocomplete="off" enterkeyhint="search">
            <button class="btn sm" type="submit">Cari</button>
        </form>
        <div class="jenis-grid katalog-animasi" id="jenis-grid">
            @forelse($jenisList as $j)
                @php
                    $h = $j->harga_berlaku;
                    $titik = $j->titik_harga ?? [];
                @endphp
                <article class="jenis-kartu g {{ $j->aktif ? '' : 'mati' }}" data-nama="{{ mb_strtolower($j->nama) }}">
                    <div  class="blade-d-flex-jc-space-between-g-8px-ai-start" >
                        <span class="nama">{{ $j->nama }}</span>
                        <span class="pill {{ $j->aktif ? 'ok' : 'no' }}">{{ $j->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    @if($h)
                        <div class="harga" data-harga-target="{{ \App\Models\Nasabah::decimalFixed($h->harga_per_kg, 2) }}" data-harga-decimals="2" data-satuan="{{ $j->satuan }}">Rp {{ \App\Models\Nasabah::decimalFormat($h->harga_per_kg, 2, ',', '.') }}/{{ $j->satuan }}</div>
                        <div class="meta">Berlaku sejak {{ $h->berlaku_mulai->format('d/m/Y') }}
                            @if(($j->selisih_harga ?? null) !== null && $j->selisih_harga != 0)
                                · <span class="tren {{ $j->selisih_harga > 0 ? 'naik' : 'turun' }}">{{ $j->selisih_harga > 0 ? '▲ naik ' : '▼ turun ' }}{{ $rp(abs($j->selisih_harga)) }}</span>
                            @endif
                        </div>
                    @else
                        <div class="harga belum">Belum ada harga</div>
                        <div class="meta">Isi di tab "Ubah harga".</div>
                    @endif
                    <x-garis-harga :titik="$titik" :nama="$j->nama" />
                    <div class="jenis-aksi">
                        <button class="btn o sm" type="button" data-edit-buka aria-expanded="false">Ubah nama</button>
                        <form method="POST" action="{{ route('admin.katalog.jenis.update', $j) }}"  class="blade-m-0" >
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="nama" value="{{ $j->nama }}">
                            <input type="hidden" name="satuan" value="{{ $j->satuan }}">
                            @if(!$j->aktif)
                                <input type="hidden" name="aktif" value="1">
                                <button class="btn o sm" type="submit">Aktifkan</button>
                            @else
                                <button class="btn o sm" type="submit">Nonaktifkan</button>
                            @endif
                        </form>
                    </div>
                    <form class="jenis-edit" method="POST" action="{{ route('admin.katalog.jenis.update', $j) }}" hidden>
                        @csrf
                        @method('PUT')
                        @if($j->aktif)<input type="hidden" name="aktif" value="1">@endif
                        <label>Nama <input name="nama" type="text" maxlength="50" required value="{{ $j->nama }}"></label>
                        <label>Satuan <input name="satuan" type="text" maxlength="10" required value="{{ $j->satuan }}"></label>
                        <button class="btn sm" type="submit">Simpan</button>
                    </form>
                </article>
            @empty
                <p class="kosong-visual">Belum ada jenis sampah. Tambahkan lewat tab "Tambah jenis".</p>
            @endforelse
        </div>
        <p class="cari-info" id="jenis-kosong" hidden>Tidak ada jenis sampah yang cocok.</p>
    </section>

    <section data-tab="Ubah harga" data-tab-id="harga" data-aktif="{{ $bukaHarga ? '1' : '' }}">
        <form method="POST" action="{{ route('admin.katalog.harga.store') }}" id="form-harga">
        @csrf
        <x-alat tool="rak" plat="Katalog Harga">
            <x-slot:layar>
                <small id="lcd-jenis">Harga saat ini</small>
                <b class="angka" id="lcd-lama">-</b>
                <p class="baca">Harga baru: <b id="lcd-baru">belum diisi</b> <span id="lcd-selisih"></span></p>
            </x-slot:layar>

            <label for="jenis_sampah_id">
                Jenis sampah
                <select id="jenis_sampah_id" name="jenis_sampah_id" required>
                    @foreach($jenisList as $j)
                        <option value="{{ $j->id }}" data-nama="{{ $j->nama }}" data-satuan="{{ $j->satuan }}" data-sekarang="{{ \App\Models\Nasabah::decimalFixed($j->harga_berlaku->harga_per_kg ?? 0, 2) }}">{{ $j->nama }} ({{ $j->satuan }})</option>
                    @endforeach
                </select>
                @error('jenis_sampah_id')<span class="err" data-validation-error-for="jenis_sampah_id">{{ $message }}</span>@enderror
            </label>

            @include('partials.rupiah-input', ['id' => 'harga_per_kg', 'name' => 'harga_per_kg', 'label' => '        Harga baru per satuan', 'step' => 500, 'placeholder' => '0', 'decimals' => true])

            <label for="berlaku_mulai">
                Mulai berlaku
                <input id="berlaku_mulai" name="berlaku_mulai" type="date" required value="{{ date('Y-m-d') }}">
                @error('berlaku_mulai')<span class="err" data-validation-error-for="berlaku_mulai">{{ $message }}</span>@enderror
            </label>

            <div class="deret">
                <button class="key g besar" type="submit">Simpan harga</button>
            </div>

            <x-slot:nampan>
                <p>Harga ini digunakan untuk setoran yang ditimbang mulai tanggal tersebut. Setoran sebelumnya tidak berubah.</p>
            </x-slot:nampan>
        </x-alat>
    </form>
    </section>

    <section data-tab="Tambah jenis" data-tab-id="tambah" data-aktif="{{ $bukaTambah ? '1' : '' }}">
        <h2>Tambah jenis sampah</h2>
        <form method="POST" action="{{ route('admin.katalog.jenis.store') }}" novalidate>
            @csrf
            <x-alat tool="rak" plat="Jenis Baru">
                <x-slot:layar>
                    <small>Jenis sampah baru</small>
                    <b class="angka kecil" data-ikut="nama" data-kosong="Belum diisi">Belum diisi</b>
                    <div class="kisi blade-mt-12px" >
                        <div>
                            <small>Satuan</small>
                            <b class="angka kecil kuning" data-ikut="satuan" data-kosong="kg">kg</b>
                        </div>
                        <div>
                            <small>Harga awal</small>
                            <b class="angka kecil kuning" data-ikut="harga_awal" data-kosong="Belum diisi">Belum diisi</b>
                        </div>
                    </div>
                    <p class="baca">
                        Saat ini ada {{ $jenisList->count() }} jenis di katalog.
                        @if($jenisList->isNotEmpty())Terakhir ditambahkan: <b>{{ $jenisList->sortByDesc('id')->first()->nama }}</b>.@endif
                    </p>
                </x-slot:layar>

                <label for="jenis-nama">
                    Nama jenis sampah
                    <input id="jenis-nama" name="nama" type="text" maxlength="50" required value="{{ old('nama') }}" placeholder="Contoh: Kardus" autocomplete="off">
                    @error('nama')<span class="err" data-validation-error-for="nama">{{ $message }}</span>@enderror
                </label>

                <label for="jenis-satuan">
                    Satuan
                    <input id="jenis-satuan" name="satuan" type="text" maxlength="10" required value="{{ old('satuan', 'kg') }}" placeholder="kg" autocomplete="off">
                    @error('satuan')<span class="err" data-validation-error-for="satuan">{{ $message }}</span>@enderror
                </label>

                <label for="jenis-harga">
                    Harga awal per satuan (boleh dikosongkan)
                    <input id="jenis-harga" name="harga_awal" type="text" inputmode="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" maxlength="12" data-validation-pattern-message="Masukkan angka dengan maksimal dua angka di belakang koma." value="{{ old('harga_awal') }}" placeholder="Contoh: 2500" autocomplete="off">
                    @error('harga_awal')<span class="err" data-validation-error-for="harga_awal">{{ $message }}</span>@enderror
                </label>

                <div class="deret">
                    <button class="key g besar" type="submit">Tambah jenis</button>
                </div>

                <x-slot:nampan>
                    <p>Jenis baru langsung <b>aktif</b>. Jika harga awal diisi, harga itu berlaku mulai hari ini dan bisa langsung dipakai pada setoran. Jika dikosongkan, isi harganya di tab <b>Ubah harga</b> sebelum dipakai.</p>
                </x-slot:nampan>
            </x-alat>
        </form>
    </section>

    <section data-tab="Riwayat harga" data-tab-id="riwayat" data-tab-n="{{ $riwayatHargaTerbaru->count() }}">
        <h2>Perubahan harga</h2>
        <form class="cari-tabel cari-lokal" role="search" id="form-cari-riwayat-harga">
            <label class="sr" for="cari-riwayat-harga">Cari riwayat harga</label>
            <svg class="i" aria-hidden="true"><use href="#i-search"/></svg>
            <input id="cari-riwayat-harga" type="search" maxlength="80" placeholder="Cari jenis, harga, atau pengurus..." autocomplete="off" enterkeyhint="search">
            <button class="btn sm" type="submit">Cari</button>
        </form>
    <div class="tbl" data-cari="manual">
        <table id="riwayat-harga-tabel">
            <thead>
                <tr>
                    <th>Jenis sampah</th>
                    <th>Harga per satuan</th>
                    <th>Mulai berlaku</th>
                    <th>Diubah oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatHargaTerbaru as $rh)
                    <tr data-riwayat-harga>
                        <td><b>{{ $rh->jenisSampah->nama ?? '-' }}</b></td>
                        <td>Rp {{ \App\Models\Nasabah::decimalFormat($rh->harga_per_kg, 2, ',', '.') }} / {{ $rh->jenisSampah->satuan ?? 'kg' }}</td>
                        <td>{{ $rh->berlaku_mulai->format('d/m/Y') }}</td>
                        <td>{{ $rh->pembuat->name ?? 'Pengurus' }}</td>
                    </tr>
                @empty
                    <tr data-riwayat-harga-kosong><td colspan="4">Belum ada perubahan harga.</td></tr>
                @endforelse
                <tr id="riwayat-harga-tidak-cocok" hidden><td colspan="4">Tidak ada riwayat harga yang cocok.</td></tr>
            </tbody>
        </table>
    </div>
    </section>
</div>

@push('scripts')
<script>
    window.onAppPageReady(() => {
        const pilih = document.getElementById('jenis_sampah_id');
        const lcdJenis = document.getElementById('lcd-jenis');
        const lcdLama = document.getElementById('lcd-lama');
        const lcdBaru = document.getElementById('lcd-baru');
        const lcdSel = document.getElementById('lcd-selisih');
        const inp = document.getElementById('harga_per_kg');
        const rp = (n) => 'Rp ' + Number(n).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const hargaAwal = document.getElementById('jenis-harga');

        function segarkan() {
            const o = pilih.selectedOptions[0];
            if (!o) { return; }
            const lama = parseFloat(o.dataset.sekarang || '0') || 0;
            const baru = parseFloat(inp.value.replace(',', '.') || '0') || 0;
            const sat = o.dataset.satuan || 'kg';
            lcdJenis.textContent = 'Harga sekarang · ' + o.dataset.nama;
            lcdLama.textContent = lama > 0 ? rp(lama) + '/' + sat : 'Belum diatur';
            lcdBaru.textContent = baru > 0 ? rp(baru) + '/' + sat : 'belum diisi';
            lcdSel.className = '';
            lcdSel.textContent = '';
            if (baru > 0 && lama > 0 && baru !== lama) {
                lcdSel.textContent = (baru > lama ? '▲ naik ' : '▼ turun ') + rp(Math.abs(baru - lama));
                lcdSel.className = baru > lama ? 'ok' : 'merah';
            }
            if (window.ALAT) { window.ALAT.set('rak', { n: o.dataset.nama, h: baru }); }
        }

        pilih.addEventListener('change', segarkan);
        document.getElementById('form-harga').addEventListener('rupiah', segarkan);
        hargaAwal.addEventListener('input', () => {
            const raw = hargaAwal.value.replace(/[^\d.,]/g, '');
            const separator = raw.search(/[.,]/);
            if (separator < 0) {
                hargaAwal.value = raw;
                return;
            }

            const integer = raw.slice(0, separator).replace(/[.,]/g, '') || '0';
            const fraction = raw.slice(separator + 1).replace(/[.,]/g, '').slice(0, 2);
            hargaAwal.value = integer + raw.charAt(separator) + fraction;
        });
        segarkan();
    });
</script>
@endpush
@push('scripts')
<script>
    window.onAppPageReady(() => {
        const form = document.getElementById('form-cari-riwayat-harga');
        const input = document.getElementById('cari-riwayat-harga');
        const rows = document.querySelectorAll('[data-riwayat-harga]');
        const empty = document.querySelector('[data-riwayat-harga-kosong]');
        const noMatch = document.getElementById('riwayat-harga-tidak-cocok');
        if (!form || !input) { return; }

        const filterRiwayat = () => {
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

        input.addEventListener('input', filterRiwayat);
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            filterRiwayat();
        });
    });
</script>
@endpush
@push('scripts')
<script>
    window.onAppPageReady(() => {
        const grid = document.getElementById('jenis-grid');
        if (!grid) { return; }
        const cari = document.getElementById('cari-jenis');
        const kosong = document.getElementById('jenis-kosong');
        const formCari = document.querySelector('[data-kartu-cari]');
        const filterKartu = () => {
            const q = cari.value.trim().toLowerCase();
            let n = 0;
            grid.querySelectorAll('.jenis-kartu').forEach((k) => {
                const ok = !q || (k.dataset.nama || '').includes(q);
                k.hidden = !ok;
                if (ok) { n++; }
            });
            if (kosong) { kosong.hidden = n !== 0; }
        };
        if (cari) {
            cari.addEventListener('input', filterKartu);
        }
        if (formCari) {
            formCari.addEventListener('submit', (e) => {
                e.preventDefault();
                filterKartu();
            });
        }
        grid.addEventListener('click', (e) => {
            const b = e.target.closest('[data-edit-buka]');
            if (!b) { return; }
            const f = b.closest('.jenis-kartu').querySelector('.jenis-edit');
            f.hidden = !f.hidden;
            b.setAttribute('aria-expanded', f.hidden ? 'false' : 'true');
        });
    });
</script>
@endpush
@endsection
