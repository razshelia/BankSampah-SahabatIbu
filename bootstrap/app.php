<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Mail\VerifikasiEmailMailable;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $proxy = env('TRUSTED_PROXIES');
        if (is_string($proxy) && $proxy !== '') {
            $middleware->trustProxies(at: $proxy === '*' ? '*' : array_map('trim', explode(',', $proxy)));
        }
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'account.active' => \App\Http\Middleware\EnsureAccountActive::class,
            'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
            'profile.complete' => \App\Http\Middleware\EnsureProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            if ($request->routeIs('verification.verify') && ! $request->expectsJson()) {
                return response()->view('auth.tautan-kedaluwarsa', [
                    'durasi' => VerifikasiEmailMailable::labelDurasi((int) config('auth.verification.expire', 1440)),
                ], 403);
            }
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
