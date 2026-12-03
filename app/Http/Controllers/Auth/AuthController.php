<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LogAktivitasService;
use App\Support\TujuanLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(TujuanLogin::rute(Auth::user()));
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login (F-01, F-06).
     */
    public function login(Request $request): RedirectResponse|Response
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $kunciEmail = Str::transliterate(Str::lower($request->input('email')).'|'.$request->ip());
        $kunciIp = 'login-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunciEmail, config('bank_sampah.login.maks_per_email'))) {
            return $this->tolakTerlaluBanyak($request, RateLimiter::availableIn($kunciEmail), 'email');
        }

        if (RateLimiter::tooManyAttempts($kunciIp, config('bank_sampah.login.maks_per_ip'))) {
            return $this->tolakTerlaluBanyak($request, RateLimiter::availableIn($kunciIp), 'ip');
        }

        if (Auth::attempt($request->only('email', 'password'))) {
            RateLimiter::clear($kunciEmail);
            // Pertahankan batas IP.
            $request->session()->regenerate();

            $user = Auth::user();

            LogAktivitasService::catat(
                aksi: 'login_berhasil',
                objekTipe: 'User',
                objekId: $user->id,
                user: $user
            );

            return redirect()->route(TujuanLogin::rute($user));
        }

        RateLimiter::hit($kunciEmail, config('bank_sampah.login.detik'));
        RateLimiter::hit($kunciIp, config('bank_sampah.login.detik'));

        LogAktivitasService::catat(
            aksi: 'login_gagal',
            keterangan: ['email' => $request->input('email')]
        );

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ])->onlyInput('email');
    }

    private function tolakTerlaluBanyak(Request $request, int $detik, string $jenis): Response
    {
        $detik = max(1, $detik);

        LogAktivitasService::catat(
            aksi: 'login_gagal',
            keterangan: [
                'email' => $request->input('email'),
                'detik' => $detik,
                'dibatasi' => true,
                'batas' => $jenis,
            ]
        );

        $request->session()->now('_old_input', ['email' => $request->input('email')]);
        $request->session()->now('error', "Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam {$detik} detik.");

        return response()->view('auth.login', [], 429)->header('Retry-After', (string) $detik);
    }

    /**
     * Proses keluar sistem (F-02).
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            LogAktivitasService::catat(
                aksi: 'logout',
                objekTipe: 'User',
                objekId: $user->id,
                user: $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Ibu sudah keluar dari akun.');
    }

}
