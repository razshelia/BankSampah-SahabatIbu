<?php

namespace App\Policies;

use App\Enums\StatusNasabah;
use App\Models\PenarikanDana;
use App\Models\User;

class PenarikanDanaPolicy
{
    public function cancel(User $user, PenarikanDana $penarikan): bool
    {
        return $user->role === 'nasabah'
            && $user->status === StatusNasabah::Aktif
            && $user->nasabah?->id === $penarikan->nasabah_id;
    }
}
