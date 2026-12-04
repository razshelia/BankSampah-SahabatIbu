<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusNasabah;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelSetoranRequest;
use App\Http\Requests\Admin\StoreSetoranRequest;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use App\Services\TransaksiSetoranService;
use App\Support\CariTabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AdminSetoranController extends Controller
{
    public function __construct(
        protected TransaksiSetoranService $setoranService
    ) {}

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

        $search = CariTabel::kata($request);

        $query = TransaksiSetoran::with(['nasabah.user', 'admin', 'detailSetoran.jenisSampah']);

        CariTabel::terapkan(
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
        $nasabahList = Nasabah::with('user')->whereHas('user', fn ($q) => $q->where('status', StatusNasabah::Aktif->value))->get();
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
            ->whereHas('user', fn ($q) => $q->where('status', StatusNasabah::Aktif->value))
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
    public function store(StoreSetoranRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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
            $transaksi = $this->setoranService->simpanSetoran(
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
    public function batalkan(CancelSetoranRequest $request, TransaksiSetoran $setoran): RedirectResponse
    {
        try {
            $this->setoranService->batalkanSetoran(
                $setoran,
                $request->validated('alasan_pembatalan'),
                Auth::user()
            );

            return back()->with('success', "Setoran {$setoran->kode} dibatalkan. Saldo nasabah sudah disesuaikan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
