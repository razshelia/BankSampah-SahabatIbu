<?php

namespace App\Support;

use App\Enums\StatusNasabah;
use App\Models\User;

final class TujuanLogin
{
    public static function rute(User $user, bool $cekGantiSandi = true): string
    {
        if ($cekGantiSandi && $user->must_change_password) {
            return 'password.change.form';
        }

        if ($user->role === 'admin') {
            return 'admin.dashboard';
        }

        if (! $user->nasabah || empty($user->nasabah->telepon) || empty($user->nasabah->alamat)) {
            return 'profile.complete.form';
        }

        if (in_array($user->status, [StatusNasabah::Menunggu, StatusNasabah::Ditolak], true)) {
            return 'account.status';
        }

        return 'nasabah.dashboard';
    }
}
