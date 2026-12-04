<?php

namespace App\Policies;

use App\Enums\StatusNasabah;
use App\Models\TransaksiSetoran;
use App\Models\User;

class TransaksiSetoranPolicy
{
    public function view(User $user, TransaksiSetoran $setoran): bool
    {
        return $user->role === 'nasabah'
            && $user->status === StatusNasabah::Aktif
            && $user->nasabah?->id === $setoran->nasabah_id;
    }
}
