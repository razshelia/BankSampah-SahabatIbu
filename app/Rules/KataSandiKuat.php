<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class KataSandiKuat implements ValidationRule
{
    public const MINIMAL = 10;

    public function __construct(private readonly ?string $email = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sandi = (string) $value;

        if (mb_strlen($sandi) < self::MINIMAL || ! preg_match('/[A-Za-z]/', $sandi) || ! preg_match('/\d/', $sandi)) {
            $fail('Kata sandi harus minimal '.self::MINIMAL.' karakter dan memuat huruf serta angka.');

            return;
        }

        $bagianDepan = Str::lower((string) Str::before((string) $this->email, '@'));

        if (mb_strlen($bagianDepan) >= 4 && Str::contains(Str::lower($sandi), $bagianDepan)) {
            $fail('Kata sandi tidak boleh memuat bagian dari alamat email Ibu.');
        }
    }
}
