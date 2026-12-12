<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\User;
use App\Rules\KataSandiKuat;
use App\Rules\Turnstile;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class AuthController extends Controller
{
    private const LEGACY_LOGIN_EMAIL_COOKIE = 'preferred_login_email';

    public function showLoginForm(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(User::loginRoute(Auth::user()));
        }

        if ($request->hasCookie(self::LEGACY_LOGIN_EMAIL_COOKIE)) {
            Cookie::queue(Cookie::forget(
                self::LEGACY_LOGIN_EMAIL_COOKIE,
                config('session.path', '/'),
                config('session.domain')
            ));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse|Response
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
            'cf-turnstile-response' => [new Turnstile],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $kunciEmail = Str::transliterate(Str::lower($validated['email']).'|'.$request->ip());
        $kunciIp = 'login-ip|'.$request->ip();

        $sisaKunci = $this->sisaKunciLogin($kunciEmail);
        if ($sisaKunci > 0) {
            return $this->tolakTerlaluBanyak($request, $sisaKunci, 'email');
        }

        if (RateLimiter::tooManyAttempts($kunciEmail, config('app.bank_sampah.login.maks_per_email'))) {
            return $this->tolakTerlaluBanyak($request, RateLimiter::availableIn($kunciEmail), 'email');
        }

        if (RateLimiter::tooManyAttempts($kunciIp, config('app.bank_sampah.login.maks_per_ip'))) {
            return $this->tolakTerlaluBanyak($request, RateLimiter::availableIn($kunciIp), 'ip');
        }

        $credentials = [
            'email' => $validated['email'],
            'password' => $validated['password'],
        ];

        if (Auth::attempt($credentials, (bool) ($validated['remember'] ?? false))) {
            RateLimiter::clear($kunciEmail);
            RateLimiter::clear('login-tingkat|'.$kunciEmail);
            Cache::forget('login-kunci|'.$kunciEmail);

            $this->startAuthenticatedSession($request);

            $user = Auth::user();

            LogAktivitas::catat(
                aksi: 'login_berhasil',
                objekTipe: 'User',
                objekId: $user->id,
                user: $user
            );

            return redirect()->route(User::loginRoute($user));
        }

        RateLimiter::hit($kunciEmail, config('app.bank_sampah.login.detik'));
        RateLimiter::hit($kunciIp, config('app.bank_sampah.login.detik'));

        if (RateLimiter::tooManyAttempts($kunciEmail, config('app.bank_sampah.login.maks_per_email'))) {
            $this->pasangKunciLogin($kunciEmail);
        }

        LogAktivitas::catat(
            aksi: 'login_gagal',
            keterangan: ['email' => $validated['email']]
        );

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.',
        ])->onlyInput('email');
    }

    private function pasangKunciLogin(string $kunciEmail): void
    {
        $tingkat = RateLimiter::attempts('login-tingkat|'.$kunciEmail);
        $daftar = array_values(array_filter((array) config('app.bank_sampah.login.tingkat_detik', [60, 300, 900])));
        $detik = (int) ($daftar[min($tingkat, count($daftar) - 1)] ?? 60);

        RateLimiter::hit('login-tingkat|'.$kunciEmail, 86400);
        Cache::put('login-kunci|'.$kunciEmail, now()->timestamp + $detik, $detik);
        RateLimiter::clear($kunciEmail);
    }

    private function sisaKunciLogin(string $kunciEmail): int
    {
        $sampai = (int) Cache::get('login-kunci|'.$kunciEmail, 0);

        return max(0, $sampai - now()->timestamp);
    }

    private function tolakTerlaluBanyak(Request $request, int $detik, string $jenis): Response
    {
        $detik = max(1, $detik);

        LogAktivitas::catat(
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

    private function startAuthenticatedSession(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put('auth.logged_in_at', now()->toIso8601String());
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            LogAktivitas::catat(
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

    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $throttleKey = 'register|'.$request->ip();


        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Terlalu banyak permintaan pendaftaran. Coba lagi dalam {$seconds} detik.",
            ])->withInput();
        }

        $request->merge(['email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email')]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...Nasabah::aturanAlamat(),
            'password' => ['required', 'string', 'confirmed', new KataSandiKuat($request->input('email'))],
            'persetujuan_privasi' => ['accepted'],
            'cf-turnstile-response' => [new Turnstile],
        ], [
            ...Nasabah::pesanAlamat(),
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
            'persetujuan_privasi.accepted' => 'Anda wajib menyetujui Kebijakan Privasi dan pemrosesan data pribadi untuk melanjutkan.',
        ]);

        RateLimiter::hit($throttleKey, 3600);

        $user = User::registerMandiri($validated);
        $delivery = $this->sendVerificationEmail($user);

        Auth::login($user);
        $this->startAuthenticatedSession($request);

        return redirect()->route('verification.notice')
            ->with('clear_form_draft', 'register')
            ->with($delivery['type'], $delivery['message'])
            ->with('verification_message', $delivery['message'])
            ->with('verification_message_type', $delivery['type']);
    }

    private function sendVerificationEmail(User $user): array
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verifikasi gagal dikirim karena transport email bermasalah.', [
                'user_id' => $user->id,
                'mailer' => config('mail.default'),
                'exception_class' => get_class($exception),
            ]);

            return [
                'type' => 'error',
                'message' => 'Pendaftaran tersimpan, tetapi email verifikasi gagal dikirim. Periksa MAIL_USERNAME, MAIL_PASSWORD (gunakan App Password Gmail, bukan kata sandi akun), MAIL_HOST, MAIL_PORT, dan MAIL_SCHEME, lalu coba kirim ulang.',
            ];
        }

        $mailer = (string) config('mail.default');
        if (in_array($mailer, ['log', 'array'], true)) {
            return [
                'type' => 'warning',
                'message' => "Pendaftaran tersimpan, tetapi email belum dikirim ke kotak masuk karena MAIL_MAILER={$mailer}. Atur MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME, MAIL_FROM_ADDRESS, dan MAIL_FROM_NAME di .env.",
            ];
        }

        return [
            'type' => 'success',
            'message' => "Email verifikasi berhasil dikirim ke {$user->email}. Periksa kotak masuk atau folder spam.",
        ];
    }

    public function showVerificationNotice(Request $request): View|RedirectResponse
    {
        $user = $request->user()->fresh() ?? $request->user();

        if ($user->role === 'admin' || $user->hasVerifiedEmail()) {
            return redirect()->route(User::loginRoute($user));
        }

        $throttleKey = 'verify_resend|' . $user->id . '|' . $request->ip();
        $cooldownSeconds = RateLimiter::tooManyAttempts($throttleKey, 2)
            ? max(1, RateLimiter::availableIn($throttleKey))
            : (int) session('cooldown_seconds', 0);

        return view('auth.verify-email', [
            'user' => $user,
            'cooldownSeconds' => $cooldownSeconds,
        ]);
    }

    public function verifyEmail(Request $request, string $id, string $hash): View
    {
        $user = User::whereKey($id)->where('role', 'nasabah')->first();

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403, 'Tautan konfirmasi email tidak valid.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));

            LogAktivitas::catat(
                aksi: 'verifikasi_email_berhasil',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: ['email' => $user->email],
                user: $user
            );
        }

        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return view('auth.email-terverifikasi', ['status' => $user->fresh()->status]);
    }

    public function resendVerificationEmail(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->fresh() ?? $request->user();

        if ($user->role === 'admin' || $user->hasVerifiedEmail()) {
            return redirect()->route(User::loginRoute($user));
        }

        $throttleKey = 'verify_resend|' . $user->id . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 2)) {
            $detik = max(1, RateLimiter::availableIn($throttleKey));

            LogAktivitas::catat(
                aksi: 'verifikasi_email_dibatasi',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: ['detik' => $detik],
                user: $user
            );

            $request->session()->now('error', "Terlalu sering mengirim email konfirmasi. Tunggu {$detik} detik sebelum mencoba lagi.");

            return response()->view('auth.verify-email', [
                'user' => $user,
                'cooldownSeconds' => $detik,
            ], 429)->header('Retry-After', (string) $detik);
        }

        RateLimiter::hit($throttleKey, 60);
        $delivery = $this->sendVerificationEmail($user);

        LogAktivitas::catat(
            aksi: 'kirim_ulang_verifikasi_email',
            objekTipe: 'User',
            objekId: $user->id,
            keterangan: ['email' => $user->email],
            user: $user
        );

        return redirect()->route('verification.notice')
            ->with($delivery['type'], $delivery['message'])
            ->with('verification_message', $delivery['message'])
            ->with('verification_message_type', $delivery['type'])
            ->with('cooldown_seconds', 60);
    }

    public function updateVerificationEmail(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->fresh() ?? $request->user();

        abort_unless(
            $user->role === 'nasabah'
            && ! $user->hasVerifiedEmail()
            && $user->status === User::STATUS_MENUNGGU
            && is_null($user->google_id),
            403
        );

        $throttleKey = 'verify_change_email|' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $detik = max(1, RateLimiter::availableIn($throttleKey));

            return back()->withErrors([
                'email' => "Terlalu sering mengganti alamat email. Tunggu {$detik} detik sebelum mencoba lagi.",
            ])->withInput();
        }

        $request->merge([
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Alamat email baru wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        if (Str::lower($user->email) === $validated['email']) {
            return redirect()->route('verification.notice')
                ->with('status', 'Alamat email sama dengan yang sedang dipakai.');
        }

        RateLimiter::hit($throttleKey, 600);

        if (User::where('email', $validated['email'])->where('id', '!=', $user->id)->exists()) {
            return back()->withErrors([
                'email' => 'Alamat email tersebut tidak dapat dipakai. Gunakan alamat email lain.',
            ])->withInput();
        }

        $emailLama = $user->email;
        $user->forceFill([
            'email' => $validated['email'],
            'email_verified_at' => null,
        ])->save();

        LogAktivitas::catat(
            aksi: 'ganti_email_verifikasi',
            objekTipe: 'User',
            objekId: $user->id,
            keterangan: [
                'email_lama' => $emailLama,
                'email_baru' => $user->email,
            ],
            user: $user
        );

        $delivery = $this->sendVerificationEmail($user);

        return redirect()->route('verification.notice')
            ->with($delivery['type'], $delivery['message'])
            ->with('verification_message', $delivery['message'])
            ->with('verification_message_type', $delivery['type'])
            ->with('cooldown_seconds', 60);
    }

    public function showChangeForm(): View
    {
        return view('auth.change-password', [
            'isMustChange' => Auth::user()->must_change_password,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $mustChangePassword = $user->must_change_password;
        $rules = ['password' => ['required', 'string', 'confirmed', new KataSandiKuat($user->email)]];
        if (! $mustChangePassword) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        $validated = $request->validate($rules, [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'must_change_password' => false,
        ])->save();

        LogAktivitas::catat(
            aksi: 'ganti_kata_sandi',
            objekTipe: 'User',
            objekId: $user->id,
            user: $user
        );

        if ($user->role === 'admin') {
            $targetRoute = 'admin.dashboard';
        } elseif ($mustChangePassword) {
            $targetRoute = 'nasabah.dashboard';
        } else {
            $targetRoute = 'nasabah.profile.show';
        }

        $redirect = redirect()->route($targetRoute);
        $message = 'Kata sandi berhasil diperbarui.';

        if ($targetRoute === 'nasabah.profile.show') {
            return $redirect->with('password_change_success', $message);
        }

        return $redirect->with('success', $message);
    }

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $throttleKey = 'reset_pass|'.Str::lower($validated['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withErrors([
                'email' => "Terlalu banyak permintaan tautan reset. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, 600);


        $user = User::where('email', $validated['email'])->first();
        $status = Password::sendResetLink($validated);

        if ($user && $status === Password::RESET_LINK_SENT) {
            LogAktivitas::catat(
                aksi: 'permintaan_reset_kata_sandi',
                keterangan: ['email' => $validated['email']]
            );
        }

        return back()->with('status', 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi akan dikirim.');
    }

    public function showResetForm(Request $request, string $token): View|RedirectResponse
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', new KataSandiKuat($request->input('email'))],
        ], [
            'token.required' => 'Token reset kata sandi wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $status = Password::reset(
            [...$validated, 'password_confirmation' => $request->input('password_confirmation')],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                LogAktivitas::catat(
                    aksi: 'reset_kata_sandi_berhasil',
                    objekTipe: 'User',
                    objekId: $user->id,
                    user: $user
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors([
                'email' => 'Tautan reset tidak valid, sudah digunakan, atau sudah kedaluwarsa. Minta tautan baru.',
            ]);
        }

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru.');
    }

    public function show(): View|RedirectResponse
    {
        $user = Auth::user();


        if ($user->nasabah && ! empty($user->nasabah->telepon) && ! empty($user->nasabah->alamat)) {
            if ($user->status === \App\Models\User::STATUS_MENUNGGU || $user->status === \App\Models\User::STATUS_DITOLAK) {
                return redirect()->route('account.status');
            }
            return redirect()->route('nasabah.dashboard');
        }

        return view('auth.complete-profile', compact('user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...Nasabah::aturanAlamat(),
            'persetujuan_privasi' => ['accepted'],
        ], [
            ...Nasabah::pesanAlamat(),
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
            'persetujuan_privasi.accepted' => 'Anda wajib menyetujui Kebijakan Privasi dan pemrosesan data pribadi untuk melanjutkan.',
        ]);

        User::lengkapiProfilGoogle(Auth::user(), $validated);

        return redirect()->route('account.status')
            ->with('success', 'Data profil Ibu sudah lengkap. Pengurus akan memeriksa pendaftaran sebelum akun diaktifkan.')
            ->with('clear_form_draft', 'complete-profile');
    }

    public function showAccountStatus(Request $request): View|RedirectResponse
    {
        $user = Auth::user();

        if ($keluar = \App\Http\Middleware\EnsureAccountActive::akhiriBilaBaruDisetujui($request)) {
            return $keluar;
        }

        if ($user->role === 'admin' || $user->status === \App\Models\User::STATUS_AKTIF) {
            return $user->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('nasabah.dashboard');
        }

        if ($user->role === 'nasabah' && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $nasabah = $user->nasabah;

        if ($user->status === \App\Models\User::STATUS_MENUNGGU) {
            $request->session()->put('menunggu_persetujuan', $user->id);
        }

        return view('auth.status-pendaftaran', compact('user', 'nasabah'));
    }

    public function ajukanUlang(Request $request): RedirectResponse
    {
        $user = Auth::user();

        abort_unless($user->role === 'nasabah' && $user->status === User::STATUS_DITOLAK, 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...Nasabah::aturanAlamat(),
        ], [
            ...Nasabah::pesanAlamat(),
            'name.required' => 'Nama lengkap wajib diisi.',
            'telepon.regex' => 'Format nomor telepon hanya boleh berisi angka dan tanda +.',
        ]);

        try {
            User::ajukanUlangPendaftaran($user, $validated);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('account.status')
            ->with('success', 'Perbaikan data berhasil dikirim. Pendaftaran Ibu kembali menunggu pemeriksaan pengurus.');
    }

    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $throttleKey = 'google_oauth|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return redirect()->route('login')->with('error', 'Terlalu banyak permintaan masuk dengan Google. Coba lagi sebentar.');
        }

        RateLimiter::hit($throttleKey, 60);


        if ($request->has('error')) {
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
                    'status' => \App\Models\User::STATUS_MENUNGGU,
                    'email_verified_at' => now(),
                ]);
                $isNew = true;
            } elseif (is_null($user->google_id) && is_null($user->email_verified_at)) {

                LogAktivitas::catat(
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
            $this->startAuthenticatedSession($request);

            LogAktivitas::catat(
                aksi: $isNew ? 'registrasi_google' : 'login_google',
                objekTipe: 'User',
                objekId: $user->id,
                user: $user
            );

            return redirect()->route(User::loginRoute($user, cekGantiSandi: false));
        } catch (Throwable $e) {
            Log::error('Google login error: ' . $e->getMessage());

            return redirect()->route('login')->with('error', 'Tidak dapat masuk dengan akun Google. Coba lagi.');
        }
    }
}
