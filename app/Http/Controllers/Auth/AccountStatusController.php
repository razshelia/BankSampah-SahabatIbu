<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PendaftaranService;
use App\Support\AlamatNasabah;
use Illuminate\Http\Request;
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

        if ($user->role === 'admin' || $user->status === 'aktif') {
            return $user->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('nasabah.dashboard');
        }

        $nasabah = $user->nasabah;

        return view('auth.status-pendaftaran', compact('user', 'nasabah'));
    }

    public function ajukanUlang(Request $request): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->role === 'nasabah' && $user->status === 'ditolak', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...AlamatNasabah::rules(),
        ], [
            ...AlamatNasabah::pesan(),
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
        ]);

        try {
            $this->pendaftaranService->ajukanUlangPendaftaran($user, $validated);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('account.status')
            ->with('success', 'Perbaikan data berhasil dikirim. Pendaftaran Ibu kembali menunggu pemeriksaan pengurus.');
    }
}
