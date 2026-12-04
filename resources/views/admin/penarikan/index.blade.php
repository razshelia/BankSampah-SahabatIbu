@extends('layouts.app', ['title' => 'Kelola Penarikan Dana · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Kelola Penarikan Dana'])

@section('content')
<small class="kick">Penarikan dana</small>
<h1>Pengajuan <em>penarikan dana</em></h1>
<p class="lead">Periksa pengajuan, lalu setujui atau tolak. Setelah dana diterima nasabah, tandai pengajuan sebagai dicairkan.</p>

@php
    $statusTombol = [
        '' => 'Semua',
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'dicairkan' => 'Dicairkan',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];
@endphp
<x-alat tool="capit" plat="Penarikan">
    <x-slot:layar>
        <div class="baris">
            <div>
                <small>Pengajuan yang tampil</small>
                <b class="angka">{{ $penarikanList->total() }}</b>
            </div>
            <div class="kanan">
                <small>Status yang dipilih</small>
                <b class="angka kecil kuning">{{ $statusTombol[(string) request('status')] ?? 'Semua' }}</b>
            </div>
        </div>
    </x-slot:layar>

    <div>
        <p  class="blade-fw-800-fs-17px-m-0-0-10px" >Pilih status untuk menyaring daftar</p>
        <div class="deret" role="group" aria-label="Saring menurut status">
            @foreach($statusTombol as $nilai => $nama)
                <a href="{{ route('admin.penarikan.index', $nilai === '' ? [] : ['status' => $nilai]) }}"
                   class="key sm {{ (string) request('status') === (string) $nilai ? 'on' : 'p' }}"
                   @if((string) request('status') === (string) $nilai) aria-current="true" @endif>{{ $nama }}</a>
            @endforeach
        </div>
    </div>

    <x-slot:nampan>
        <p>Setujui pengajuan jika datanya sesuai. Setelah uang tunai diserahkan atau transfer dikirim, tandai pengajuan sebagai dicairkan.</p>
    </x-slot:nampan>
</x-alat>

@include('partials.cari-tabel', ['placeholder' => 'Cari kode, nama, atau nomor nasabah...'])
<div class="tbl" data-cari="server">
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Diajukan</th>
                <th>Nasabah</th>
                <th>Cara dan tujuan</th>
                <th>Nominal</th>
                <th>Status</th>
                <th>Diproses oleh</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($penarikanList as $penarikan)
                <tr>
                    <td><b>{{ $penarikan->kode }}</b></td>
                    <td>{{ $penarikan->diajukan_pada->format('d/m/Y H:i') }}</td>
                    <td>{{ $penarikan->nasabah->user->name ?? '-' }}</td>
                    <td>
                        @if($penarikan->metode === 'transfer')
                            <span class="pill ok">Transfer</span>
                            <div class="penarikan-transfer-info">
                                <b>{{ $penarikan->nama_bank }}</b><br>
                                <span class="penarikan-rekening">{{ $penarikan->nomor_rekening }}</span>
                                <button type="button" class="btn o sm salin-rekening" onclick="salinTeks('{{ addslashes($penarikan->nomor_rekening) }}', this)">
                                    📋 Salin
                                </button><br>
                                <small  class="blade-op-0-8" >a.n. {{ $penarikan->nama_pemilik }}</small>
                            </div>
                        @else
                            <span class="pill">Tunai</span>
                        @endif
                    </td>
                    <td>
                        <b>Rp {{ \App\Models\Nasabah::decimalFormat($penarikan->nominal, 0, ',', '.') }}</b>
                        <button type="button" class="btn o sm salin-nominal" onclick="salinTeks('{{ (int)$penarikan->nominal }}', this)">
                            📋 Salin jumlah
                        </button>
                    </td>
                    <td>
                        <span class="pill {{ in_array($penarikan->status, [\App\Models\PenarikanDana::STATUS_DICAIRKAN, \App\Models\PenarikanDana::STATUS_DISETUJUI], true) ? 'ok' : ($penarikan->status === \App\Models\PenarikanDana::STATUS_MENUNGGU ? '' : 'no') }}">
                            {{ ucfirst($penarikan->status) }}
                        </span>
                        @if($penarikan->alasan_penolakan)
                            <small  class="blade-c-var-mu-d-block" >Alasan: {{ $penarikan->alasan_penolakan }}</small>
                        @elseif($penarikan->status === \App\Models\PenarikanDana::STATUS_DICAIRKAN && $penarikan->catatan_referensi)
                            <small  class="blade-c-var-green-d-block" >Referensi: {{ $penarikan->catatan_referensi }}</small>
                        @endif
                    </td>
                    <td>{{ $penarikan->pemroses->name ?? '-' }}</td>
                    <td>
                        <div class="row blade-g-6px" >
                            @if($penarikan->status === \App\Models\PenarikanDana::STATUS_MENUNGGU)
                                <form method="POST" action="{{ route('admin.penarikan.setujui', $penarikan) }}"  class="blade-m-0" >
                                    @csrf
                                    <button class="btn sm" type="submit">Setujui</button>
                                </form>

                                <button id="tolak-penarikan-{{ $penarikan->id }}" class="btn o sm" type="button" data-id="{{ $penarikan->id }}" data-kode="{{ $penarikan->kode }}" data-nama="{{ $penarikan->nasabah->user->name ?? '' }}" data-nominal="Rp {{ \App\Models\Nasabah::decimalFormat($penarikan->nominal, 0, ',', '.') }}" onclick="bukaModalTolakDariTombol(this)">
                                    Tolak
                                </button>
                            @elseif($penarikan->status === \App\Models\PenarikanDana::STATUS_DISETUJUI)
                                <button id="cairkan-penarikan-{{ $penarikan->id }}" class="btn sm" type="button" data-id="{{ $penarikan->id }}" data-kode="{{ $penarikan->kode }}" data-nama="{{ $penarikan->nasabah->user->name ?? '' }}" data-nominal="Rp {{ \App\Models\Nasabah::decimalFormat($penarikan->nominal, 0, ',', '.') }}" data-nominal-raw="{{ (int)$penarikan->nominal }}" data-metode="{{ $penarikan->metode }}" data-bank="{{ $penarikan->nama_bank ?? '' }}" data-rekening="{{ $penarikan->nomor_rekening ?? '' }}" data-pemilik="{{ $penarikan->nama_pemilik ?? '' }}" onclick="bukaModalCairkanDariTombol(this)">
                                    {{ $penarikan->metode === 'transfer' ? 'Konfirmasi transfer' : 'Konfirmasi pembayaran tunai' }}
                                </button>
                            @else
                                <span  class="blade-c-var-mu-fs-12px" >Selesai</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada pengajuan penarikan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="admin-pagination">
    {{ $penarikanList->links() }}
</div>

<dialog id="modal-cairkan-penarikan" class="dlg-alat">
    <x-alat tool="capit" plat="Konfirmasi Pencairan">
        <x-slot:layar>
            <small>Pengajuan yang dicairkan</small>
            <b class="angka kecil kuning" id="ket-cairkan-penarikan">-</b>
        </x-slot:layar>
        <form method="POST" id="form-cairkan-penarikan" class="form-penarikan">
            @csrf
            <input type="hidden" name="cairkan_penarikan_id" id="cairkan-penarikan-id" value="{{ old('cairkan_penarikan_id') }}">
            <div id="cairkan-info-transfer" class="penarikan-info blade-d-none" >
                <div  class="blade-flex-row" >
                    <span  class="blade-op-0-75" >Tujuan transfer:</span>
                    <span class="pill ok blade-fs-11px" >Transfer</span>
                </div>
                <div  class="blade-mb-8px" >
                    <b id="cairkan-bank">-</b> · <span id="cairkan-pemilik">-</span>
                </div>
                <div  class="blade-d-flex-ai-center-g-8px-mb-8px" >
                    <code id="cairkan-rek"  class="blade-status-badge" >-</code>
                    <button type="button" class="btn o sm blade-fs-13px"  onclick="salinTeks(document.getElementById('cairkan-rek').textContent, this)">
                        📋 Salin nomor rekening
                    </button>
                </div>
                <div  class="blade-d-flex-ai-center-g-8px" >
                    <span  class="blade-op-0-75" >Nominal:</span>
                    <b id="cairkan-nom">-</b>
                    <button type="button" class="btn o sm blade-fs-13px"  id="btn-salin-nom-modal">
                        📋 Salin jumlah
                    </button>
                </div>
            </div>

            <div id="cairkan-info-tunai" class="penarikan-info blade-d-none" >
                <span class="pill">Tunai</span>
                <p  class="blade-m-8px-0-0" >Pastikan uang sudah diserahkan kepada nasabah.</p>
            </div>

            <label for="catatan_referensi">
                Nomor bukti atau catatan (opsional)
                <input id="catatan_referensi" name="catatan_referensi" type="text" maxlength="255" value="{{ old('catatan_referensi') }}" placeholder="Contoh: Nomor referensi transfer atau lokasi serah terima">
                @error('catatan_referensi')<span class="err" data-validation-error-for="catatan_referensi">{{ $message }}</span>@enderror
            </label>

            <div class="deret">
                <button class="key g besar" type="submit">Tandai sudah dicairkan</button>
                <button class="key p" type="button" onclick="document.getElementById('modal-cairkan-penarikan').close()">Batal</button>
            </div>
        </form>
    </x-alat>
</dialog>

<dialog id="modal-tolak-penarikan" class="dlg-alat">
    <x-alat tool="capit" plat="Tolak Pengajuan">
        <x-slot:layar>
            <small>Pengajuan yang ditolak</small>
            <b class="angka kecil kuning" id="ket-tolak-penarikan">-</b>
        </x-slot:layar>
        <form method="POST" id="form-tolak-penarikan" class="form-penarikan">
            @csrf
            <input type="hidden" name="tolak_penarikan_id" id="tolak-penarikan-id" value="{{ old('tolak_penarikan_id') }}">
            <small>Jika ditolak, dana yang ditahan akan kembali ke saldo tersedia nasabah.</small>
            <label for="alasan_penolakan">
                Alasan penolakan (wajib)
                <input id="alasan_penolakan" name="alasan_penolakan" type="text" maxlength="255" value="{{ old('alasan_penolakan') }}" required placeholder="Contoh: Kas fisik belum tersedia hari ini">
                @error('alasan_penolakan')<span class="err" data-validation-error-for="alasan_penolakan">{{ $message }}</span>@enderror
            </label>
            <div class="deret">
                <button class="key r besar" type="submit">Tolak pengajuan</button>
                <button class="key p" type="button" onclick="document.getElementById('modal-tolak-penarikan').close()">Batal</button>
            </div>
        </form>
    </x-alat>
</dialog>

<script>
    function salinTeks(teks, btn) {
        if (!teks) return;
        navigator.clipboard.writeText(teks).then(() => {
            const orig = btn.textContent;
            btn.textContent = '✓ Tersalin';
            btn.style.borderColor = 'var(--green)';
            setTimeout(() => {
                btn.textContent = orig;
                btn.style.borderColor = '';
            }, 2000);
        }).catch(() => {
            prompt('Salin teks ini:', teks);
        });
    }

    function bukaModalCairkan(id, kode, nama, nominalFormatted, rawNominal, metode, bank, rek, pemilik) {
        const modal = document.getElementById('modal-cairkan-penarikan');
        const form = document.getElementById('form-cairkan-penarikan');
        document.getElementById('cairkan-penarikan-id').value = id;
        document.getElementById('ket-cairkan-penarikan').textContent = `${kode} · ${nama} · ${nominalFormatted}`;
        form.action = "{{ url('admin/penarikan') }}/" + id + "/cairkan";

        const infoTransfer = document.getElementById('cairkan-info-transfer');
        const infoTunai = document.getElementById('cairkan-info-tunai');
        const btnSalinNom = document.getElementById('btn-salin-nom-modal');

        if (metode === 'transfer') {
            infoTransfer.style.display = 'block';
            infoTunai.style.display = 'none';
            document.getElementById('cairkan-bank').textContent = bank;
            document.getElementById('cairkan-rek').textContent = rek;
            document.getElementById('cairkan-pemilik').textContent = 'a.n. ' + pemilik;
            document.getElementById('cairkan-nom').textContent = nominalFormatted;
            btnSalinNom.onclick = function() { salinTeks(rawNominal, this); };
        } else {
            infoTransfer.style.display = 'none';
            infoTunai.style.display = 'block';
        }

        document.getElementById('catatan_referensi').value = '';
        modal.showModal();
    }

    function bukaModalCairkanDariTombol(button) {
        bukaModalCairkan(
            Number(button.dataset.id),
            button.dataset.kode,
            button.dataset.nama,
            button.dataset.nominal,
            button.dataset.nominalRaw,
            button.dataset.metode,
            button.dataset.bank,
            button.dataset.rekening,
            button.dataset.pemilik
        );
    }

    function bukaModalTolak(id, kode, nama, nominal) {
        const modal = document.getElementById('modal-tolak-penarikan');
        const form = document.getElementById('form-tolak-penarikan');
        document.getElementById('tolak-penarikan-id').value = id;
        document.getElementById('ket-tolak-penarikan').textContent = `${kode} · ${nama} · ${nominal}`;
        form.action = "{{ url('admin/penarikan') }}/" + id + "/tolak";
        modal.showModal();
    }

    function bukaModalTolakDariTombol(button) {
        bukaModalTolak(Number(button.dataset.id), button.dataset.kode, button.dataset.nama, button.dataset.nominal);
    }
</script>
@if($errors->has('catatan_referensi') && old('cairkan_penarikan_id'))
    <script>
        window.onAppPageReady(() => {
            const id = Number(document.getElementById('cairkan-penarikan-id').value);
            const button = Number.isInteger(id) && id > 0 ? document.getElementById('cairkan-penarikan-' + id) : null;
            if (!button) return;
            bukaModalCairkan(id, button.dataset.kode, button.dataset.nama, button.dataset.nominal, button.dataset.nominalRaw, button.dataset.metode, button.dataset.bank, button.dataset.rekening, button.dataset.pemilik);
            document.getElementById('catatan_referensi').value = @json(old('catatan_referensi'));
        });
    </script>
@elseif($errors->has('alasan_penolakan') && old('tolak_penarikan_id'))
    <script>
        window.onAppPageReady(() => {
            const id = Number(document.getElementById('tolak-penarikan-id').value);
            const button = Number.isInteger(id) && id > 0 ? document.getElementById('tolak-penarikan-' + id) : null;
            if (!button) return;
            bukaModalTolak(id, button.dataset.kode, button.dataset.nama, button.dataset.nominal);
            document.getElementById('alasan_penolakan').value = @json(old('alasan_penolakan'));
        });
    </script>
@endif
@endsection
