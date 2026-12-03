<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Services\KatalogHargaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\RingkasGrafik;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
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
        $ringkasan = [
            'aktif' => $jenisList->where('aktif', true)->count(),
            'nonaktif' => $jenisList->where('aktif', false)->count(),
            'tanpa_harga' => $jenisList->filter(fn ($j) => $j->aktif && ! $j->harga_berlaku)->count(),
            'tertinggi' => $dengan->sortByDesc(fn ($j) => (float) $j->harga_berlaku->harga_per_kg)->first(),
            'rata_rata' => $dengan->isNotEmpty() ? $dengan->avg(fn ($j) => (float) $j->harga_berlaku->harga_per_kg) : null,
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
    public function storeJenis(Request $request): RedirectResponse
    {
        $request->merge([
            'nama' => is_string($request->input('nama')) ? trim($request->input('nama')) : $request->input('nama'),
            'satuan' => is_string($request->input('satuan')) ? trim($request->input('satuan')) : $request->input('satuan'),
        ]);
        $hargaAwal = $request->input('harga_awal');
        if (is_string($hargaAwal)) {
            $request->merge(['harga_awal' => str_replace(',', '.', trim($hargaAwal))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'harga_awal' => ['nullable', 'numeric', 'gt:0', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ], [
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
            'harga_awal.gt' => 'Harga awal harus lebih besar dari 0.',
            'harga_awal.regex' => 'Harga awal boleh memiliki maksimal dua angka di belakang koma.',
        ]);

        try {
            $jenis = $this->katalogService->simpanJenisSampah(
                ['nama' => $validated['nama'], 'satuan' => $validated['satuan']], null, Auth::user()
            );

            if (isset($validated['harga_awal']) && $validated['harga_awal'] !== '') {
                $this->katalogService->tambahHarga($jenis->id, (float) $validated['harga_awal'], now()->toDateString(), Auth::user());
            }

            return back()->with('success', "Jenis sampah {$validated['nama']} sudah ditambahkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Ubah jenis sampah (F-12).
     */
    public function updateJenis(Request $request, JenisSampah $jenis): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')->ignore($jenis->id)],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
        ]);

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
    public function storeHarga(Request $request): RedirectResponse
    {
        $hargaPerKg = $request->input('harga_per_kg');
        if (is_string($hargaPerKg)) {
            $request->merge(['harga_per_kg' => str_replace(',', '.', trim($hargaPerKg))]);
        }

        $validated = $request->validate([
            'jenis_sampah_id' => ['required', 'exists:jenis_sampah,id'],
            'harga_per_kg' => ['required', 'numeric', 'min:0', 'gt:0', 'regex:/^\\d+(?:\\.\\d{1,2})?$/'],
            'berlaku_mulai' => ['required', 'date'],
        ], [
            'harga_per_kg.gt' => 'Harga per satuan harus lebih besar dari 0.',
            'harga_per_kg.regex' => 'Harga per satuan boleh memiliki maksimal dua angka di belakang koma.',
        ]);

        try {
            $harga = $this->katalogService->tambahHarga(
                (int) $validated['jenis_sampah_id'],
                (float) $validated['harga_per_kg'],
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
