<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;
        $isi = function (string $n, string $v) use ($h): void {
            if (! $h->has($n)) {
                $h->set($n, $v);
            }
        };

        $https = $request->isSecure()
            || (config('app.env') === 'production' && str_starts_with((string) config('app.url'), 'https://'));

        $isi('X-Content-Type-Options', 'nosniff');
        $isi('X-Frame-Options', 'SAMEORIGIN');
        $isi('Referrer-Policy', (string) config('app.security.referrer_policy'));

        $csp = [];
        foreach ((array) config('app.security.csp') as $d => $s) {
            $csp[] = $d.' '.implode(' ', (array) $s);
        }
        if ($https) {
            $csp[] = 'upgrade-insecure-requests';
        }
        $isi(
            config('app.security.csp_report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy',
            implode('; ', $csp)
        );

        if ($https) {
            $v = 'max-age='.max(0, (int) config('app.security.hsts.max_age'));
            if (config('app.security.hsts.include_subdomains')) {
                $v .= '; includeSubDomains';
            }
            if (config('app.security.hsts.preload')) {
                $v .= '; preload';
            }
            $isi('Strict-Transport-Security', $v);
        }
        if (auth()->check() || $request->is('admin', 'admin/*', 'nasabah', 'nasabah/*', 'status-pendaftaran', 'lengkapi-profil', 'ganti-kata-sandi')) {
            $h->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $h->set('Pragma', 'no-cache');
            $h->set('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
        }

        return $response;
    }
}
