<?php

namespace App\Providers;

use App\Models\PenarikanDana;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{

    public function register(): void
    {

    }


    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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
