<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\PendaftaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        protected PendaftaranService $pendaftaranService
    ) {}

    /**
     * Tampilkan halaman registrasi.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.register');
    }

    /**
     * Proses pendaftaran mandiri nasabah baru (F-34, F-42).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $throttleKey = 'register|'.$request->ip();

        // Batas 10 registrasi per jam per IP (Lampiran D)
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Terlalu banyak permintaan pendaftaran. Coba lagi dalam {$seconds} detik.",
            ])->withInput();
        }

        $validated = $request->validated();

        RateLimiter::hit($throttleKey, 3600);

        $user = $this->pendaftaranService->registerMandiri($validated);

        Auth::login($user);

        return redirect()->route('account.status')
            ->with('success', 'Pendaftaran Ibu sudah dikirim. Pengurus akan memeriksa data sebelum akun diaktifkan.');
    }
}
