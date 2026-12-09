<?php

namespace App\Policies;

use App\Models\TransaksiSetoran;
use App\Models\User;

class TransaksiSetoranPolicy
{
    public function view(User $user, TransaksiSetoran $setoran): bool
    {
        return $user->nasabah?->id === $setoran->nasabah_id;
    }
}
