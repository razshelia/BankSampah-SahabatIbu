<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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


        if ($user->status === \App\Models\User::STATUS_MENUNGGU || $user->status === \App\Models\User::STATUS_DITOLAK) {
            if (! $request->routeIs('account.status') && ! $request->routeIs('logout')) {
                return redirect()->route('account.status');
            }
        } elseif ($user->status === \App\Models\User::STATUS_NONAKTIF) {
            abort(403, 'Akun Anda telah dinonaktifkan oleh pengurus. Silakan hubungi admin bank sampah.');
        }

        return $next($request);
    }
}
