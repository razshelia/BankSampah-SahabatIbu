<?php

namespace App\Http\Controllers\Auth;

use App\Enums\StatusNasabah;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CompleteProfileRequest;
use App\Services\PendaftaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProfileCompletionController extends Controller
{
    public function __construct(
        protected PendaftaranService $pendaftaranService
    ) {}

    /**
     * Tampilkan formulir pelengkapan profil kontak.
     */
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        // Jika profil sudah lengkap, arahkan sesuai status
        if ($user->nasabah && ! empty($user->nasabah->telepon) && ! empty($user->nasabah->alamat)) {
            if ($user->status === StatusNasabah::Menunggu || $user->status === StatusNasabah::Ditolak) {
                return redirect()->route('account.status');
            }
            return redirect()->route('nasabah.dashboard');
        }

        return view('auth.complete-profile', compact('user'));
    }

    /**
     * Simpan data kontak nasabah.
     */
    public function store(CompleteProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->pendaftaranService->lengkapiProfilGoogle(Auth::user(), $validated);

        return redirect()->route('account.status')
            ->with('success', 'Data profil Ibu sudah lengkap. Pengurus akan memeriksa pendaftaran sebelum akun diaktifkan.');
    }
}
