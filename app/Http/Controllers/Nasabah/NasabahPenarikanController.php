<?php

namespace App\Http\Controllers\Nasabah;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nasabah\StorePenarikanRequest;
use App\Models\PenarikanDana;
use App\Services\PenarikanDanaService;
use App\Support\CariTabel;
use App\Support\Decimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class NasabahPenarikanController extends Controller
{
    public function __construct(
        protected PenarikanDanaService $penarikanService
    ) {}

    /**
     * Tampilkan formulir pengajuan dan daftar riwayat penarikan dana (F-28).
     */
    public function index(Request $request): View
    {
        $nasabah = Auth::user()->nasabah;
        $search = CariTabel::kata($request);

        $query = $nasabah->penarikanDana();
        CariTabel::terapkan($query, ['penarikan_dana.kode', 'penarikan_dana.nama_bank'], $search);

        $penarikanList = $query
            ->orderBy('diajukan_pada', 'desc')
            ->paginate(15)
            ->withQueryString();
        $batasMaksimalUmum = (string) config('bank_sampah.penarikan.batas_maksimal_umum', '100000');

        return view('nasabah.penarikan.index', compact('nasabah', 'penarikanList', 'batasMaksimalUmum', 'search'));
    }

    /**
     * Proses pengajuan penarikan dana baru (F-25, F-26).
     */
    public function store(StorePenarikanRequest $request): RedirectResponse
    {
        $nasabah = Auth::user()->nasabah;

        $validated = $request->validated();

        try {
            $penarikan = $this->penarikanService->ajukanPenarikan(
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

            return back()->with('success', 'Pengajuan Rp '.Decimal::format($penarikan->nominal, 0, ',', '.')." {$pesanMetode} sudah dikirim dengan kode {$penarikan->kode}. Saldo ditahan sementara sampai pengajuan diproses.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Nasabah membatalkan pengajuan penarikan berstatus 'menunggu' (F-27, BR-09).
     */
    public function batalkan(PenarikanDana $penarikan): RedirectResponse
    {
        $nasabah = Auth::user()->nasabah;
        $this->authorize('cancel', $penarikan);

        try {
            $this->penarikanService->batalkanOlehNasabah($penarikan, $nasabah);

            return back()->with('success', "Pengajuan {$penarikan->kode} dibatalkan. Dana yang ditahan sudah kembali ke saldo tersedia.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
