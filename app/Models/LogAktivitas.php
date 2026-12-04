<?php

namespace App\Models;

use Illuminate\Support\Facades\Request;

use Illuminate\Support\Facades\Auth;

use App\Models\User;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    // Tabel hanya punya created_at.
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'aksi', 'objek_tipe', 'objek_id', 'keterangan', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['keterangan' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function catat(
        string $aksi,
        ?string $objekTipe = null,
        ?int $objekId = null,
        array|string|null $keterangan = null,
        ?User $user = null
    ): LogAktivitas {
        $currentUser = $user ?? Auth::user();

        // Hindari logging sensitive keys
        if (is_array($keterangan)) {
            unset($keterangan['password'], $keterangan['password_confirmation'], $keterangan['_token']);
        }

        return LogAktivitas::forceCreate([
            'user_id' => $currentUser?->id,
            'aksi' => $aksi,
            'objek_tipe' => $objekTipe,
            'objek_id' => $objekId,
            'keterangan' => $keterangan,
            'ip_address' => Request::ip(),
            'user_agent' => substr(Request::userAgent() ?? '', 0, 500),
            'created_at' => now(),
        ]);
    }
}
