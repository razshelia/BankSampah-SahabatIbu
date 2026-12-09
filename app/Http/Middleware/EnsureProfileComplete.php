<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'nasabah') {
            $nasabah = $user->nasabah;


            if (! $nasabah || empty($nasabah->telepon) || empty($nasabah->alamat)) {
                if (! $request->routeIs('profile.complete.*') && ! $request->routeIs('logout')) {
                    return redirect()->route('profile.complete.form')
                        ->with('info', 'Silakan lengkapi nomor telepon dan alamat Anda untuk melanjutkan.');
                }
            }
        }

        return $next($request);
    }
}
