<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHargaSampahRequest;
use App\Http\Requests\Admin\StoreJenisSampahRequest;
use App\Http\Requests\Admin\UpdateJenisSampahRequest;
use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Services\KatalogHargaService;
use App\Support\Decimal;
use App\Support\RingkasGrafik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AdminKatalogController extends Controller
{
    public function __construct(
        protected KatalogHargaService $katalogService
    ) {}

    /**
     * Tampilkan katalog jenis sampah dan harga berlaku (F-12, F-14).
     */
    public function index(): View
    {
        $jenisList = JenisSampah::with(['harga' => function ($q) {
            $q->orderBy('berlaku_mulai', 'desc');
        }])->get();

        foreach ($jenisList as $jenis) {
            $jenis->setRelation('harga_berlaku', $jenis->hargaBerlaku());

            $tren = RingkasGrafik::trenHarga($jenis);
            $jenis->titik_harga = $tren['titik'];
            $jenis->selisih_harga = $tren['selisih'];
        }

        $dengan = $jenisList->filter(fn ($j) => $j->aktif && $j->harga_berlaku);
        $tertinggi = $dengan->reduce(function ($tertinggi, $jenis) {
            if (! $tertinggi || bccomp(
                (string) $jenis->harga_berlaku->harga_per_kg,
                (string) $tertinggi->harga_berlaku->harga_per_kg,
                2
            ) > 0) {
                return $jenis;
            }

            return $tertinggi;
        });
        $totalHarga = $dengan->reduce(
            fn (string $total, $jenis): string => bcadd($total, (string) $jenis->harga_berlaku->harga_per_kg, 2),
            '0.00'
        );
        $ringkasan = [
            'aktif' => $jenisList->where('aktif', true)->count(),
            'nonaktif' => $jenisList->where('aktif', false)->count(),
            'tanpa_harga' => $jenisList->filter(fn ($j) => $j->aktif && ! $j->harga_berlaku)->count(),
            'tertinggi' => $tertinggi,
            'rata_rata' => $dengan->isNotEmpty()
                ? Decimal::round(bcdiv($totalHarga, (string) $dengan->count(), 4), 2)
                : null,
        ];

        $riwayatHargaTerbaru = HargaSampah::with(['jenisSampah', 'pembuat'])
            ->orderBy('berlaku_mulai', 'desc')
            ->take(15)
            ->get();

        return view('admin.katalog.index', compact('jenisList', 'riwayatHargaTerbaru', 'ringkasan'));
    }

    /**
     * Tambah jenis sampah baru (F-12).
     */
    public function storeJenis(StoreJenisSampahRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $jenis = $this->katalogService->simpanJenisSampah(
                ['nama' => $validated['nama'], 'satuan' => $validated['satuan']], null, Auth::user()
            );

            if (isset($validated['harga_awal']) && $validated['harga_awal'] !== '') {
                $this->katalogService->tambahHarga($jenis->id, (string) $validated['harga_awal'], now()->toDateString(), Auth::user());
            }

            return back()->with('success', "Jenis sampah {$validated['nama']} sudah ditambahkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Ubah jenis sampah (F-12).
     */
    public function updateJenis(UpdateJenisSampahRequest $request, JenisSampah $jenis): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $validated['aktif'] = $request->has('aktif');
            $this->katalogService->simpanJenisSampah($validated, $jenis, Auth::user());

            return back()->with('success', "Jenis sampah {$jenis->nama} sudah diperbarui.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tambah harga baru harian untuk jenis sampah (F-13).
     */
    public function storeHarga(StoreHargaSampahRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $harga = $this->katalogService->tambahHarga(
                (int) $validated['jenis_sampah_id'],
                (string) $validated['harga_per_kg'],
                $validated['berlaku_mulai'],
                Auth::user()
            );

            $pesan = $harga->wasRecentlyCreated
                ? 'Harga baru sudah disimpan dan berlaku mulai '.$validated['berlaku_mulai'].'.'
                : 'Harga pada tanggal tersebut sudah diperbarui.';

            return back()->with('success', $pesan);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
