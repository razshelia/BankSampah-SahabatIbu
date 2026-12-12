<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }


        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($keluar = self::akhiriBilaBaruDisetujui($request)) {
            return $keluar;
        }


        if ($user->status === \App\Models\User::STATUS_MENUNGGU || $user->status === \App\Models\User::STATUS_DITOLAK) {
            if (! $request->routeIs('account.status') && ! $request->routeIs('logout')) {
                return redirect()->route('account.status');
            }
        } elseif ($user->status === \App\Models\User::STATUS_NONAKTIF) {
            abort(403, 'Akun Anda telah dinonaktifkan oleh pengurus. Silakan hubungi admin bank sampah.');
        }

        return $next($request);
    }

    public static function akhiriBilaBaruDisetujui(Request $request): ?RedirectResponse
    {
        $user = $request->user();

        if (! $user || $user->role !== 'nasabah' || $user->status !== User::STATUS_AKTIF) {
            return null;
        }

        if ((int) $request->session()->get('menunggu_persetujuan') !== (int) $user->id) {
            return null;
        }

        LogAktivitas::catat(
            aksi: 'masuk_ulang_setelah_disetujui',
            objekTipe: 'User',
            objekId: $user->id,
            user: $user
        );

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Pendaftaran Ibu sudah disetujui pengurus. Masuk kembali dengan email dan kata sandi Ibu untuk mulai memakai akun.');
    }
}
