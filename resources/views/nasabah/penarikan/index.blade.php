@extends('layouts.app', ['title' => 'Penarikan Dana · Bank Sampah Sahabat Ibu', 'dataView' => 'home', 'pageTitle' => 'Penarikan Dana'])

@section('content')
<small class="kick">Penarikan dana</small>
<h1>Ajukan <em>penarikan</em></h1>
<p class="lead">Pilih jumlah dan cara menerima dana: tunai atau transfer.</p>
@if($nasabah->kategori === 'umum' && $batasMaksimalUmum > 0)
    <p class="lead">Batas maksimal penarikan untuk nasabah umum adalah <b>Rp {{ \App\Models\Nasabah::decimalFormat($batasMaksimalUmum, 2, ',', '.') }}</b> per pengajuan.</p>
@endif

<div class="tabs" data-tabs>
    <section data-tab="Ajukan penarikan" data-tab-id="ajukan">
    <x-alat tool="capit" plat="Penarikan dana">
        <x-slot:layar>
            <div class="baris">
                <div>
                    <small>Saldo tersedia</small>
                    <b class="angka">Rp {{ \App\Models\Nasabah::decimalFormat($nasabah->saldo_tersedia, 0, ',', '.') }}</b>
                </div>
                <div class="kanan">
                    <small>Sedang ditahan</small>
                    <b class="angka kecil kuning">Rp {{ \App\Models\Nasabah::decimalFormat($nasabah->saldo_ditahan, 0, ',', '.') }}</b>
                </div>
            </div>
            <p class="baca">Jumlah pengajuan: <b data-ikut-rp="nominal" data-kosong="belum diisi">belum diisi</b> · <span id="preview-metode">Tunai</span></p>
        </x-slot:layar>

        <form method="POST" action="{{ route('nasabah.penarikan.store') }}" id="form-tarik" class="form-penarikan">
            @csrf
            @include('partials.rupiah-input', ['id' => 'nominal', 'name' => 'nominal', 'label' => 'Berapa yang mau diambil?', 'step' => 5000, 'max' => (int) $nasabah->saldo_tersedia, 'maxLabel' => 'Semua saldo', 'draf' => 'capit'])
            <div data-validation-group="metode">
                <label class="penarikan-label">Cara menerima dana</label>
                <div class="metode-pilihan">
                    <label class="metode-kartu">
                        <input class="metode-radio" type="radio" name="metode" value="tunai" id="opt-tunai" required {{ old('metode', 'tunai') === 'tunai' ? 'checked' : '' }} onchange="toggleMetode()">
                        <div>
                            <b class="metode-judul">💵 Tunai</b>
                            <small class="metode-keterangan">Terima uang langsung dari pengurus</small>
                        </div>
                    </label>
                    <label class="metode-kartu">
                        <input class="metode-radio" type="radio" name="metode" value="transfer" id="opt-transfer" {{ old('metode') === 'transfer' ? 'checked' : '' }} onchange="toggleMetode()">
                        <div>
                            <b class="metode-judul">📱 Transfer Bank / E-Wallet</b>
                            <small class="metode-keterangan">Dikirim ke rekening atau e-wallet</small>
                        </div>
                    </label>
                </div>
                @error('metode')<p class="err" data-validation-error-for="metode">{{ $message }}</p>@enderror
            </div>

            <div id="kolom-transfer" class="panel-transfer {{ old('metode') === 'transfer' ? 'is-visible' : 'is-hidden' }}">
                <div>
                    <label for="nama_bank" class="penarikan-label">Bank atau e-wallet tujuan</label>
                    <input list="list-bank" id="nama_bank" name="nama_bank" type="text" value="{{ old('nama_bank') }}" maxlength="100" placeholder="Contoh: BCA / BRI / Mandiri / GoPay / DANA / OVO">
                    <datalist id="list-bank">
                        <option value="BCA">
                        <option value="BRI">
                        <option value="Mandiri">
                        <option value="BNI">
                        <option value="BSI">
                        <option value="GoPay">
                        <option value="OVO">
                        <option value="DANA">
                        <option value="ShopeePay">
                    </datalist>
                    @error('nama_bank')<p class="err" data-validation-error-for="nama_bank">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="nomor_rekening" class="penarikan-label">Nomor rekening atau nomor HP e-wallet</label>
                    <input id="nomor_rekening" name="nomor_rekening" type="text" inputmode="numeric" pattern="[0-9]+" data-validation-pattern-message="Nomor rekening atau nomor HP e-wallet hanya boleh berisi angka." value="{{ old('nomor_rekening') }}" maxlength="50" placeholder="Contoh: 1234567890 atau 08123456789">
                    @error('nomor_rekening')<p class="err" data-validation-error-for="nomor_rekening">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="nama_pemilik" class="penarikan-label">Nama pemilik rekening atau akun</label>
                    <input id="nama_pemilik" name="nama_pemilik" type="text" value="{{ old('nama_pemilik') }}" maxlength="100" placeholder="Contoh: Siti Aminah">
                    @error('nama_pemilik')<p class="err" data-validation-error-for="nama_pemilik">{{ $message }}</p>@enderror
                </div>

                <div class="privacy-note" role="note">
                    <span class="privacy-note-icon" aria-hidden="true">i</span>
                    <span>Data rekening atau e-wallet hanya digunakan untuk pengajuan ini. Data tersebut tidak disimpan di profil Ibu.</span>
                </div>
            </div>

            <div class="deret">
                <button class="key r besar" type="submit">Ajukan penarikan</button>
            </div>
        </form>

        <x-slot:nampan>
            <p>Setelah diajukan, statusnya <b>Menunggu</b> sampai diperiksa pengurus. Jika memilih <b>Tunai</b>, temui pengurus setelah disetujui. Jika memilih <b>Transfer</b>, pengurus akan mengirim dana ke rekening atau e-wallet yang Ibu cantumkan.</p>
        </x-slot:nampan>
    </x-alat>

    <script>
        function toggleMetode() {
            const isTransfer = document.getElementById('opt-transfer').checked;
            const divTransfer = document.getElementById('kolom-transfer');
            const prev = document.getElementById('preview-metode');
            divTransfer.classList.toggle('is-visible', isTransfer);
            divTransfer.classList.toggle('is-hidden', !isTransfer);
            if (prev) prev.textContent = isTransfer ? 'Transfer' : 'Tunai';

            const bankInput = document.getElementById('nama_bank');
            const rekInput = document.getElementById('nomor_rekening');
            const namaInput = document.getElementById('nama_pemilik');
            if (isTransfer) {
                bankInput.setAttribute('required', 'required');
                rekInput.setAttribute('required', 'required');
                namaInput.setAttribute('required', 'required');
            } else {
                bankInput.removeAttribute('required');
                rekInput.removeAttribute('required');
                namaInput.removeAttribute('required');
            }
        }
        window.onAppPageReady(toggleMetode);
    </script>
    </section>

    <section data-tab="Riwayat pengajuan" data-tab-id="riwayat" data-tab-n="{{ $penarikanList->total() }}" data-aktif="{{ (request()->hasAny(['q', 'page']) || session('success')) ? '1' : '' }}">
    <h2>Riwayat pengajuan penarikan</h2>
    @include('partials.cari-tabel', ['placeholder' => 'Cari kode pengajuan atau nama bank...'])
    <div class="tbl" data-cari="server">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Diajukan</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penarikanList as $tarik)
                    <tr>
                        <td><b>{{ $tarik->kode }}</b></td>
                        <td>{{ $tarik->diajukan_pada->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($tarik->metode === 'transfer')
                                <span class="pill ok">Transfer</span>
                                <small  class="blade-d-block-mt-4px" >
                                    <b>{{ $tarik->nama_bank }}</b> · {{ $tarik->nomor_rekening_masked }}<br>
                                    <span  class="blade-op-0-75" >a.n. {{ $tarik->nama_pemilik }}</span>
                                </small>
                            @else
                                <span class="pill">Tunai</span>
                            @endif
                        </td>
                        <td><b>Rp {{ \App\Models\Nasabah::decimalFormat($tarik->nominal, 0, ',', '.') }}</b></td>
                        <td>
                            <span class="pill {{ in_array($tarik->status, [\App\Models\PenarikanDana::STATUS_DICAIRKAN, \App\Models\PenarikanDana::STATUS_DISETUJUI], true) ? 'ok' : ($tarik->status === \App\Models\PenarikanDana::STATUS_MENUNGGU ? '' : 'no') }}">
                                {{ ucfirst($tarik->status) }}
                            </span>
                            @if($tarik->status === \App\Models\PenarikanDana::STATUS_DITOLAK && $tarik->alasan_penolakan)
                                <small  class="blade-c-var-mu-d-block" >Alasan: {{ $tarik->alasan_penolakan }}</small>
                            @elseif($tarik->status === \App\Models\PenarikanDana::STATUS_DISETUJUI)
                                @if($tarik->metode === 'transfer')
                                    <small class="withdrawal-status-note">Disetujui, sedang diproses untuk transfer</small>
                                @else
                                    <small class="withdrawal-status-note">Silakan temui pengurus untuk menerima uang</small>
                                @endif
                            @elseif($tarik->status === \App\Models\PenarikanDana::STATUS_DICAIRKAN && $tarik->catatan_referensi)
                                <small class="withdrawal-status-note">Referensi: {{ $tarik->catatan_referensi }}</small>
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
                            @else
                                <span  class="blade-c-var-mu-fs-12px" >-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada pengajuan penarikan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="admin-pagination">
        {{ $penarikanList->links() }}
    </div>
    </section>
</div>
@include('nasabah.partials.modal-batalkan-penarikan')
@endsection
