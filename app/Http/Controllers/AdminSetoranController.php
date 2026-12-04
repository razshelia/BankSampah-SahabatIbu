<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AdminSetoranController extends Controller
{
    /**
     * Tampilkan daftar transaksi setoran dengan filter (F-21).
     */
    public function index(Request $request): View
    {
        $nasabahId = $request->query('nasabah_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $status = $request->query('status');
        $jenisSampahId = $request->query('jenis_sampah_id');

        $search = self::kata($request);

        $query = TransaksiSetoran::with(['nasabah.user', 'admin', 'detailSetoran.jenisSampah']);

        self::terapkanCari(
            $query,
            ['transaksi_setoran.kode'],
            $search,
            ['nasabah' => ['nomor_nasabah'], 'nasabah.user' => ['users.name']]
        );

        if ($nasabahId) {
            $query->where('nasabah_id', $nasabahId);
        }

        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($jenisSampahId) {
            $query->whereHas('detailSetoran', fn ($q) => $q->where('jenis_sampah_id', $jenisSampahId));
        }

        $transaksiList = $query->orderBy('tanggal', 'desc')->paginate(15)->withQueryString();
        $nasabahList = Nasabah::with('user')->whereHas('user', fn ($q) => $q->where('status', \App\Models\User::STATUS_AKTIF))->get();
        $jenisSampahList = JenisSampah::orderBy('nama')->get();

        return view('admin.setoran.index', compact(
            'transaksiList',
            'nasabahList',
            'jenisSampahList',
            'nasabahId',
            'startDate',
            'endDate',
            'status',
            'jenisSampahId'
        ));
    }

    /**
     * Tampilkan formulir input setoran sampah (F-16).
     */
    public function create(): View
    {
        $nasabahList = Nasabah::with('user')
            ->whereHas('user', fn ($q) => $q->where('status', \App\Models\User::STATUS_AKTIF))
            ->get();

        $jenisList = JenisSampah::where('aktif', true)->get();
        foreach ($jenisList as $jenis) {
            $jenis->harga_saat_ini = $jenis->hargaBerlaku()?->harga_per_kg ?? 0;
        }

        return view('admin.setoran.create', compact('nasabahList', 'jenisList'));
    }

    /**
     * Simpan transaksi setoran sampah baru (F-17, F-18, F-19).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nasabah_id' => ['required', 'exists:nasabah,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.jenis_sampah_id' => ['required', 'exists:jenis_sampah,id'],
            'items.*.berat_kg' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
        ], [
            'nasabah_id.required' => 'Pilih nasabah.',
            'items.required' => 'Pilih setidaknya satu jenis sampah.',
            'items.min' => 'Transaksi setoran harus memuat minimal 1 jenis sampah.',
            'items.*.jenis_sampah_id.required' => 'Pilih jenis sampah.',
            'items.*.berat_kg.min' => 'Berat sampah harus lebih besar dari 0.',
            'items.*.berat_kg.max' => 'Berat sampah melebihi batas maksimum.',
            'items.*.berat_kg.decimal' => 'Berat sampah maksimal menggunakan dua angka desimal.',
        ]);

        $items = array_values(array_filter(
            $validated['items'],
            static fn (array $item): bool => filled($item['berat_kg'] ?? null)
        ));

        if ($items === []) {
            return back()
                ->withErrors(['items' => 'Masukkan berat lebih dari 0 untuk setidaknya satu jenis sampah.'])
                ->withInput();
        }

        try {
            $transaksi = TransaksiSetoran::simpanSetoran(
                (int) $validated['nasabah_id'],
                $items,
                Auth::user()
            );

            return redirect()->route('admin.setoran.show', $transaksi->id)
                ->with('success', "Setoran {$transaksi->kode} sudah dicatat. Saldo nasabah bertambah.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Tampilkan detail transaksi setoran dan rincian item.
     */
    public function show(TransaksiSetoran $setoran): View
    {
        $setoran->load(['nasabah.user', 'admin', 'detail.jenisSampah', 'dibatalkanOleh']);

        return view('admin.setoran.show', compact('setoran'));
    }

    /**
     * Batalkan transaksi setoran (F-20, BR-10, BR-17).
     */
    public function batalkan(Request $request, TransaksiSetoran $setoran): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan transaksi setoran wajib diisi.',
        ]);

        try {
            TransaksiSetoran::batalkanSetoran(
                $setoran,
                $validated['alasan_pembatalan'],
                Auth::user()
            );

            return back()->with('success', "Setoran {$setoran->kode} dibatalkan. Saldo nasabah sudah disesuaikan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
