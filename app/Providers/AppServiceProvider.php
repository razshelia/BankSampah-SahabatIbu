<?php

namespace App\Providers;

use App\Models\PenarikanDana;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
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
        Model::shouldBeStrict(! app()->isProduction());
        // Pagination ringkas.
        Paginator::defaultView('components.pagination');
        Paginator::defaultSimpleView('components.pagination');

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();

            if (! $user instanceof User) {
                return;
            }

            $view->with([
                'jumlahPenarikanMenunggu' => $user->isAdmin()
                    ? PenarikanDana::where('status', \App\Models\PenarikanDana::STATUS_MENUNGGU)->count()
                    : 0,
                'garasiData' => User::garasiDataSafe($user),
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
