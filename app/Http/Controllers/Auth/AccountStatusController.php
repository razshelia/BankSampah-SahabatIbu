<?php

namespace App\Http\Controllers\Auth;

use App\Enums\StatusNasabah;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResubmitRegistrationRequest;
use App\Services\PendaftaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class AccountStatusController extends Controller
{
    public function __construct(
        protected PendaftaranService $pendaftaranService
    ) {}

    /**
     * Tampilkan halaman status pendaftaran nasabah (F-37, F-40).
     */
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->role === 'admin' || $user->status === StatusNasabah::Aktif) {
            return $user->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('nasabah.dashboard');
        }

        $nasabah = $user->nasabah;

        return view('auth.status-pendaftaran', compact('user', 'nasabah'));
    }

    public function ajukanUlang(ResubmitRegistrationRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validated();

        try {
            $this->pendaftaranService->ajukanUlangPendaftaran($user, $validated);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('account.status')
            ->with('success', 'Perbaikan data berhasil dikirim. Pendaftaran Ibu kembali menunggu pemeriksaan pengurus.');
    }
}
