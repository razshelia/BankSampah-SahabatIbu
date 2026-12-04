<?php

namespace App\Http\Controllers;

use App\Models\DetailSetoran;
use App\Models\JenisSampah;
use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Throwable;

class NasabahController extends Controller
{
    public function dashboard(): View
    {
        $user = Auth::user();
        $nasabah = $user->nasabah;

        // Metrik setoran nasabah
        $transaksiBerhasil = $nasabah->transaksiSetoran()
            ->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->get(['total_berat', 'total_nilai']);
        $totalBeratSetoran = \App\Models\Nasabah::decimalSum($transaksiBerhasil->pluck('total_berat'), 2);
        $totalNilaiSetoran = \App\Models\Nasabah::decimalSum($transaksiBerhasil->pluck('total_nilai'), 2);

        $jumlahTransaksiSetoran = $nasabah->transaksiSetoran()
            ->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->count();

        // 5 Setoran terbaru
        $setoranTerbaru = $nasabah->transaksiSetoran()
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get();

        // Penarikan aktif (menunggu atau disetujui)
        $penarikanAktif = $nasabah->penarikanDana()
            ->whereIn('status', [\App\Models\PenarikanDana::STATUS_MENUNGGU, \App\Models\PenarikanDana::STATUS_DISETUJUI])
            ->orderBy('diajukan_pada', 'desc')
            ->get();

        $grafikBulan = TransaksiSetoran::ringkasanPerBulan($nasabah);

        $rekapJenis = DetailSetoran::select('jenis_sampah.nama', DB::raw('SUM(detail_setoran.berat_kg) as total_berat'))
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->where('transaksi_setoran.nasabah_id', $nasabah->id)
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama')
            ->get()
            ->each(fn ($row) => $row->total_berat = \App\Models\Nasabah::decimalFixed((string) $row->total_berat, 2));

        return view('nasabah.dashboard', compact(
            'grafikBulan',
            'rekapJenis',
            'user',
            'nasabah',
            'totalBeratSetoran',
            'totalNilaiSetoran',
            'jumlahTransaksiSetoran',
            'setoranTerbaru',
            'penarikanAktif'
        ));
    }

    public function setoranIndex(Request $request): View
    {
        $nasabah = Auth::user()->nasabah;

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $search = self::kata($request);

        $query = $nasabah->transaksiSetoran();

        self::terapkanCari($query, ['transaksi_setoran.kode'], $search);

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        $transaksiList = $query->orderBy('tanggal', 'desc')->paginate(15)->withQueryString();

        return view('nasabah.setoran.index', compact('transaksiList', 'startDate', 'endDate', 'search'));
    }

    public function setoranShow(TransaksiSetoran $setoran): View
    {
        abort_unless($setoran->nasabah_id === Auth::user()->nasabah?->id, 403);

        $setoran->load(['detailSetoran.jenisSampah']);

        return view('nasabah.setoran.show', compact('setoran'));
    }

    public function penarikanIndex(Request $request): View
    {
        $nasabah = Auth::user()->nasabah;
        $search = self::kata($request);

        $query = $nasabah->penarikanDana();
        self::terapkanCari($query, ['penarikan_dana.kode', 'penarikan_dana.nama_bank'], $search);

        $penarikanList = $query
            ->orderBy('diajukan_pada', 'desc')
            ->paginate(15)
            ->withQueryString();
        $batasMaksimalUmum = (string) config('app.bank_sampah.penarikan.batas_maksimal_umum', '100000');

        return view('nasabah.penarikan.index', compact('nasabah', 'penarikanList', 'batasMaksimalUmum', 'search'));
    }

    public function penarikanStore(Request $request): RedirectResponse
    {
        $nasabah = Auth::user()->nasabah;

        $throttleKey = 'tarik_dana|'.Auth::id();
        if (RateLimiter::tooManyAttempts($throttleKey, 30)) {
            return back()->with('error', 'Terlalu banyak pengajuan penarikan. Coba lagi sebentar.');
        }
        RateLimiter::hit($throttleKey, 60);

        $validated = $request->validate([
            'nominal' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99', 'integer'],
            'metode' => ['required', 'in:tunai,transfer'],
            'nama_bank' => ['required_if:metode,transfer', 'nullable', 'string', 'max:100'],
            'nomor_rekening' => ['required_if:metode,transfer', 'nullable', 'string', 'max:50', 'regex:/^\d+$/'],
            'nama_pemilik' => ['required_if:metode,transfer', 'nullable', 'string', 'max:100'],
        ], [
            'nominal.required' => 'Jumlah penarikan wajib diisi.',
            'nominal.min' => 'Jumlah penarikan harus lebih dari 0.',
            'nominal.max' => 'Jumlah penarikan melebihi batas maksimum.',
            'nominal.integer' => 'Jumlah penarikan harus berupa angka bulat.',
            'metode.required' => 'Pilih cara menerima dana.',
            'metode.in' => 'Pilih cara menerima dana: tunai atau transfer.',
            'nama_bank.required_if' => 'Isi nama bank atau e-wallet tujuan transfer.',
            'nomor_rekening.required_if' => 'Isi nomor rekening atau nomor e-wallet tujuan transfer.',
            'nomor_rekening.regex' => 'Nomor rekening atau nomor HP e-wallet hanya boleh berisi angka.',
            'nama_pemilik.required_if' => 'Isi nama pemilik rekening atau akun e-wallet.',
        ]);

        try {
            $penarikan = PenarikanDana::ajukanPenarikan(
                $nasabah,
                (string) $validated['nominal'],
                $validated['metode'],
                $validated['nama_bank'] ?? null,
                $validated['nomor_rekening'] ?? null,
                $validated['nama_pemilik'] ?? null
            );

            $pesanMetode = $penarikan->metode === 'transfer'
                ? "melalui transfer ke {$penarikan->nama_bank} ({$penarikan->nomor_rekening_masked})"
                : 'secara tunai';

            return back()->with('success', 'Pengajuan Rp '.\App\Models\Nasabah::decimalFormat($penarikan->nominal, 0, ',', '.')." {$pesanMetode} sudah dikirim dengan kode {$penarikan->kode}. Saldo ditahan sementara sampai pengajuan diproses.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function penarikanBatalkan(PenarikanDana $penarikan): RedirectResponse
    {
        $nasabah = Auth::user()->nasabah;
        abort_unless($penarikan->nasabah_id === $nasabah->id, 403);

        try {
            PenarikanDana::batalkanOlehNasabah($penarikan, $nasabah);

            return back()->with('success', "Pengajuan {$penarikan->kode} dibatalkan. Dana yang ditahan sudah kembali ke saldo tersedia.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function katalogIndex(): View
    {
        $katalog = JenisSampah::getKatalogBerlaku()->load('harga');

        foreach ($katalog as $jenis) {
            $tren = JenisSampah::trenHarga($jenis);
            $jenis->titik_harga = $tren['titik'];
            $jenis->selisih_harga = $tren['selisih'];
        }

        return view('nasabah.katalog.index', compact('katalog'));
    }

    public function profileShow(): View
    {
        $user = Auth::user();
        $nasabah = $user->nasabah;

        return view('nasabah.profile.show', compact('user', 'nasabah'));
    }

    public function profileUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
        ], [
            'telepon.required' => 'Nomor telepon wajib diisi.',
            'telepon.regex' => 'Nomor telepon hanya boleh memuat angka dan tanda +.',
        ]);

        $nasabah = Auth::user()->nasabah;
        $nasabah->update($validated);

        LogAktivitas::catat(
            aksi: 'nasabah_update_profil',
            objekTipe: 'Nasabah',
            objekId: $nasabah->id,
            keterangan: ['nomor_nasabah' => $nasabah->nomor_nasabah],
            user: Auth::user()
        );

        return back()->with('success', 'Nomor telepon berhasil diperbarui.');
    }
}
