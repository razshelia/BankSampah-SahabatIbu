<?php

namespace App\Http\Controllers;

use App\Enums\StatusNasabah;
use App\Models\User;
use App\Services\LogAktivitasService;
use App\Support\TujuanLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Request;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Obtain the user information from Google and authenticate the user.
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        $throttleKey = 'google_oauth|' . Request::ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return redirect()->route('login')->with('error', 'Terlalu banyak permintaan masuk dengan Google. Coba lagi sebentar.');
        }

        RateLimiter::hit($throttleKey, 60);

        // Jika pengguna menekan tombol Batal / Cancel di layar izin Google (GO-06)
        if (Request::has('error')) {
            return redirect()->route('login')->with('error', 'Proses masuk dengan akun Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->getId())->first()
                ?? User::where('email', $googleUser->getEmail())->first();

            $isNew = false;
            if (! $user) {
                $user = new User();
                $user->forceFill([
                    'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Google User',
                    'email' => $googleUser->getEmail(),
                    'role' => 'nasabah',
                    'status' => StatusNasabah::Menunggu,
                    'email_verified_at' => now(),
                ]);
                $isNew = true;
            } elseif (is_null($user->google_id) && is_null($user->email_verified_at)) {
                // Tolak penautan jika akun konvensional sudah ada tetapi email belum diverifikasi (GO-04 / BR-15)
                LogAktivitasService::catat(
                    aksi: 'penautan_google_ditolak',
                    objekTipe: 'User',
                    objekId: $user->id,
                    user: $user,
                    keterangan: ['alasan' => 'email_belum_terverifikasi']
                );

                return redirect()->route('login')->with(
                    'error',
                    'Email ini sudah terdaftar tetapi belum terverifikasi. Silakan verifikasi email Anda terlebih dahulu sebelum menautkan akun Google.'
                );
            }

            $user->google_id = $googleUser->getId();
            $user->save();

            Auth::login($user);

            LogAktivitasService::catat(
                aksi: $isNew ? 'registrasi_google' : 'login_google',
                objekTipe: 'User',
                objekId: $user->id,
                user: $user
            );

            return redirect()->route(TujuanLogin::rute($user, cekGantiSandi: false));
        } catch (Throwable $e) {
            Log::error('Google login error: ' . $e->getMessage());

            return redirect()->route('login')->with('error', 'Tidak dapat masuk dengan akun Google. Coba lagi.');
        }
    }
}
