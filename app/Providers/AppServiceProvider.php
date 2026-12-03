<?php

namespace App\Providers;

use App\Models\PenarikanDana;
use App\Models\User;
use App\Support\GarasiData;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Register services. */
    public function register(): void
    {
        //
    }

    /** Bootstrap services. */
    public function boot(): void
    {
        // Pagination ringkas.
        Paginator::defaultView('vendor.pagination.ringkas');
        Paginator::defaultSimpleView('vendor.pagination.ringkas');

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();

            if (! $user instanceof User) {
                return;
            }

            $view->with([
                'jumlahPenarikanMenunggu' => $user->isAdmin()
                    ? PenarikanDana::where('status', 'menunggu')->count()
                    : 0,
                'garasiData' => GarasiData::safe($user),
            ]);
        });

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return route('password.reset.form', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }
}
