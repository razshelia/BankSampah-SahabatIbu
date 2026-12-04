<?php

namespace App\Http\Controllers;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Throwable;

class AdminKatalogController extends Controller
{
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

            $tren = JenisSampah::trenHarga($jenis);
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
                ? \App\Models\Nasabah::decimalRound(bcdiv($totalHarga, (string) $dengan->count(), 4), 2)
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
    public function storeJenis(Request $request): RedirectResponse
    {
        $request->merge([
            'nama' => is_string($request->input('nama')) ? trim($request->input('nama')) : $request->input('nama'),
            'satuan' => is_string($request->input('satuan')) ? trim($request->input('satuan')) : $request->input('satuan'),
        ]);
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'harga_awal' => ['nullable', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
        ], [
            'nama.required' => 'Nama jenis sampah wajib diisi.',
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
            'harga_awal.min' => 'Harga awal harus lebih besar dari 0.',
            'harga_awal.max' => 'Harga awal melebihi batas maksimum.',
            'harga_awal.decimal' => 'Harga awal maksimal menggunakan dua angka desimal.',
        ]);

        try {
            $jenis = JenisSampah::simpanJenisSampah(
                ['nama' => $validated['nama'], 'satuan' => $validated['satuan']], null, Auth::user()
            );

            if (isset($validated['harga_awal']) && $validated['harga_awal'] !== '') {
                HargaSampah::tambahHarga($jenis->id, (string) $validated['harga_awal'], now()->toDateString(), Auth::user());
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
        $request->merge([
            'nama' => is_string($request->input('nama')) ? trim($request->input('nama')) : $request->input('nama'),
            'satuan' => is_string($request->input('satuan')) ? trim($request->input('satuan')) : $request->input('satuan'),
        ]);
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_sampah', 'nama')->ignore($jenis->id)],
            'satuan' => ['required', 'string', 'max:10', 'regex:/^[\pL\pN.\/ ]+$/u'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama jenis sampah wajib diisi.',
            'nama.unique' => 'Jenis sampah dengan nama itu sudah ada.',
            'satuan.required' => 'Satuan wajib diisi.',
            'satuan.regex' => 'Satuan hanya boleh berisi huruf, angka, titik, atau garis miring.',
        ]);

        try {
            $validated['aktif'] = $request->has('aktif');
            JenisSampah::simpanJenisSampah($validated, $jenis, Auth::user());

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
        $validated = $request->validate([
            'jenis_sampah_id' => ['required', 'exists:jenis_sampah,id'],
            'harga_per_kg' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'berlaku_mulai' => ['required', 'date'],
        ], [
            'jenis_sampah_id.required' => 'Pilih jenis sampah.',
            'harga_per_kg.required' => 'Harga per satuan wajib diisi.',
            'harga_per_kg.min' => 'Harga per satuan harus lebih besar dari 0.',
            'harga_per_kg.max' => 'Harga per satuan melebihi batas maksimum.',
            'harga_per_kg.decimal' => 'Harga per satuan maksimal menggunakan dua angka desimal.',
            'berlaku_mulai.required' => 'Tanggal berlaku wajib diisi.',
            'berlaku_mulai.date' => 'Tanggal berlaku tidak valid.',
        ]);

        try {
            $harga = HargaSampah::tambahHarga(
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
