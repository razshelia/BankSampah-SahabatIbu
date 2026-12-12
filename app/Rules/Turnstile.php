<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class Turnstile implements ValidationRule
{
    public bool $implicit = true;

    public static function aktif(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::aktif()) {
            return;
        }

        if (! is_string($value) || $value === '' || strlen($value) > 2048) {
            $fail('Selesaikan pemeriksaan keamanan Cloudflare lebih dulu.');

            return;
        }

        try {
            $berhasil = (bool) Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ])
                ->json('success');
        } catch (ConnectionException) {
            $fail('Pemeriksaan keamanan tidak dapat dihubungi. Coba lagi sebentar lagi.');

            return;
        }

        if (! $berhasil) {
            $fail('Pemeriksaan keamanan gagal atau sudah kedaluwarsa. Selesaikan kotak Cloudflare lagi.');
        }
    }
}
