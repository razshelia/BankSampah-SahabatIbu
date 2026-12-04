<?php

namespace App\Http\Controllers\Nasabah;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nasabah\UpdateNasabahProfileRequest;
use App\Services\LogAktivitasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NasabahProfileController extends Controller
{
    /**
     * Tampilkan profil nasabah (F-11).
     */
    public function show(): View
    {
        $user = Auth::user();
        $nasabah = $user->nasabah;

        return view('nasabah.profile.show', compact('user', 'nasabah'));
    }

    /**
     * Perbarui data kontak nasabah (F-11). Alamat dan kategori hanya dapat diubah Admin (BR-19).
     */
    public function update(UpdateNasabahProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $nasabah = Auth::user()->nasabah;
        $nasabah->update($validated);

        LogAktivitasService::catat(
            aksi: 'nasabah_update_profil',
            objekTipe: 'Nasabah',
            objekId: $nasabah->id,
            keterangan: ['nomor_nasabah' => $nasabah->nomor_nasabah],
            user: Auth::user()
        );

        return back()->with('success', 'Nomor telepon berhasil diperbarui.');
    }
}
