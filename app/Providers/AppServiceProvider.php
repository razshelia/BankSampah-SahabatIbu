<?php

namespace App\Providers;

use App\Enums\StatusPenarikan;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use App\Policies\PenarikanDanaPolicy;
use App\Policies\TransaksiSetoranPolicy;
use App\Support\GarasiData;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(TransaksiSetoran::class, TransaksiSetoranPolicy::class);
        Gate::policy(PenarikanDana::class, PenarikanDanaPolicy::class);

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
                    ? PenarikanDana::where('status', StatusPenarikan::Menunggu->value)->count()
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
