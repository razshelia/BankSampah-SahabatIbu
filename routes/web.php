<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminKatalogController;
use App\Http\Controllers\AdminLaporanController;
use App\Http\Controllers\AdminNasabahController;
use App\Http\Controllers\AdminPenarikanController;
use App\Http\Controllers\AdminSetoranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NasabahController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman Publik
Route::view('/privacy-policy', 'privacy-policy')->name('privacy.policy');

// Root redirect
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->role === 'nasabah' && ! $user->hasVerifiedEmail()) {
            return view('welcome');
        }

        return redirect()->route(User::loginRoute($user));
    }
    return view('welcome');
})->name('home');

// Area Tamu (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,60');

    Route::get('/lupa-kata-sandi', [AuthController::class, 'showForgotForm'])->name('password.forgot.form');
    Route::post('/lupa-kata-sandi', [AuthController::class, 'sendResetLink'])->name('password.forgot.send');
    Route::get('/reset-kata-sandi/{token}', [AuthController::class, 'showResetForm'])->name('password.reset.form');
    Route::post('/reset-kata-sandi', [AuthController::class, 'resetPassword'])->name('password.reset.update');

    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// Area Autentikasi (Auth)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi email pendaftar baru
    Route::get('/email/verify', [AuthController::class, 'showVerificationNotice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/email/ganti', [AuthController::class, 'updateVerificationEmail'])
        ->middleware('throttle:6,1')
        ->name('verification.email.update');

    // Status akun pendaftar (menunggu / ditolak)
    Route::get('/status-pendaftaran', [AuthController::class, 'showAccountStatus'])->name('account.status');
    Route::post('/status-pendaftaran/ajukan-ulang', [AuthController::class, 'ajukanUlang'])->name('account.status.resubmit');

    // Pelengkapan data kontak untuk akun Google
    Route::get('/lengkapi-profil', [AuthController::class, 'show'])->name('profile.complete.form');
    Route::post('/lengkapi-profil', [AuthController::class, 'store'])->name('profile.complete.store');

    // Ganti kata sandi (self-change atau wajib ganti pertama kali)
    Route::get('/ganti-kata-sandi', [AuthController::class, 'showChangeForm'])->name('password.change.form');
    Route::post('/ganti-kata-sandi', [AuthController::class, 'updatePassword'])->name('password.change.update');

    // Area Khusus Admin
    Route::prefix('admin')->name('admin.')->middleware(['role:admin', 'password.changed'])->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // Nasabah & Pendaftar
        Route::get('/nasabah', [AdminNasabahController::class, 'index'])->name('nasabah.index');
        Route::get('/pendaftar', [AdminNasabahController::class, 'pendaftar'])->name('nasabah.pendaftar');
        Route::post('/pendaftar/{user}/verifikasi', [AdminNasabahController::class, 'verifikasi'])->name('nasabah.verifikasi');
        Route::post('/pendaftar/{user}/tandai-email-terverifikasi', [AdminNasabahController::class, 'tandaiEmailTerverifikasi'])->name('nasabah.tandai-email-terverifikasi');
        Route::post('/nasabah/{user}/setujui-ulang', [AdminNasabahController::class, 'setujuiUlang'])->name('nasabah.setujui-ulang');
        Route::get('/nasabah/tambah', [AdminNasabahController::class, 'create'])->name('nasabah.create');
        Route::post('/nasabah', [AdminNasabahController::class, 'store'])->name('nasabah.store');
        Route::get('/nasabah/{nasabah}/edit', [AdminNasabahController::class, 'edit'])->name('nasabah.edit');
        Route::put('/nasabah/{nasabah}', [AdminNasabahController::class, 'update'])->name('nasabah.update');
        Route::post('/nasabah/{user}/toggle-status', [AdminNasabahController::class, 'toggleStatus'])->name('nasabah.toggle-status');
        Route::post('/nasabah/{nasabah}/anonimkan', [AdminNasabahController::class, 'anonimkan'])->name('nasabah.anonimkan');

        // Katalog Jenis & Harga Sampah
        Route::get('/katalog', [AdminKatalogController::class, 'index'])->name('katalog.index');
        Route::post('/katalog/jenis', [AdminKatalogController::class, 'storeJenis'])->name('katalog.jenis.store');
        Route::put('/katalog/jenis/{jenis}', [AdminKatalogController::class, 'updateJenis'])->name('katalog.jenis.update');
        Route::post('/katalog/harga', [AdminKatalogController::class, 'storeHarga'])->name('katalog.harga.store');

        // Transaksi Setoran
        Route::get('/setoran', [AdminSetoranController::class, 'index'])->name('setoran.index');
        Route::get('/setoran/tambah', [AdminSetoranController::class, 'create'])->name('setoran.create');
        Route::post('/setoran', [AdminSetoranController::class, 'store'])->name('setoran.store');
        Route::get('/setoran/{setoran}', [AdminSetoranController::class, 'show'])->name('setoran.show');
        Route::post('/setoran/{setoran}/batalkan', [AdminSetoranController::class, 'batalkan'])->name('setoran.batalkan');

        // Penarikan Dana
        Route::get('/penarikan', [AdminPenarikanController::class, 'index'])->name('penarikan.index');
        Route::post('/penarikan/{penarikan}/setujui', [AdminPenarikanController::class, 'setujui'])->name('penarikan.setujui');
        Route::post('/penarikan/{penarikan}/tolak', [AdminPenarikanController::class, 'tolak'])->name('penarikan.tolak');
        Route::post('/penarikan/{penarikan}/cairkan', [AdminPenarikanController::class, 'cairkan'])->name('penarikan.cairkan');

        // Laporan & Ekspor
        Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-setoran.xls', [AdminLaporanController::class, 'exportSetoran'])->name('laporan.export.setoran');
        Route::get('/laporan/export-penarikan.xls', [AdminLaporanController::class, 'exportPenarikan'])->name('laporan.export.penarikan');
        Route::get('/laporan/cetak', [AdminLaporanController::class, 'cetak'])->name('laporan.cetak');

        // Profil & Log Aktivitas
        Route::get('/profil', [AdminController::class, 'profileShow'])->name('profile.show');
    });

    // Area Khusus Nasabah
    Route::prefix('nasabah')->name('nasabah.')->middleware(['role:nasabah', 'verified', 'account.active', 'profile.complete'])->group(function () {
        Route::get('/', [NasabahController::class, 'dashboard'])->name('dashboard');

        // Riwayat Setoran
        Route::get('/setoran', [NasabahController::class, 'setoranIndex'])->name('setoran.index');
        Route::get('/setoran/{setoran}', [NasabahController::class, 'setoranShow'])->name('setoran.show');

        // Pengajuan & Riwayat Penarikan Dana
        Route::get('/penarikan', [NasabahController::class, 'penarikanIndex'])->name('penarikan.index');
        Route::post('/penarikan', [NasabahController::class, 'penarikanStore'])->name('penarikan.store');
        Route::post('/penarikan/{penarikan}/batalkan', [NasabahController::class, 'penarikanBatalkan'])->name('penarikan.batalkan');

        // Katalog Harga Berlaku
        Route::get('/katalog', [NasabahController::class, 'katalogIndex'])->name('katalog.index');

        // Profil Nasabah
        Route::get('/profil', [NasabahController::class, 'profileShow'])->name('profile.show');
        Route::put('/profil', [NasabahController::class, 'profileUpdate'])->name('profile.update');
    });
});
