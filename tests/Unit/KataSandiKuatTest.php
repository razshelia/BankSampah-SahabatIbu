<?php

namespace Tests\Unit;

use App\Rules\KataSandiKuat;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KataSandiKuatTest extends TestCase
{
    #[DataProvider('kasus')]
    public function test_aturan_kata_sandi(string $sandi, ?string $email, bool $lolos): void
    {
        $validator = Validator::make(['password' => $sandi], ['password' => [new KataSandiKuat($email)]]);

        $this->assertSame($lolos, $validator->passes());
    }

    public static function kasus(): array
    {
        return [
            'sembilan karakter ditolak' => ['Abcdefg12', null, false],
            'sepuluh karakter huruf dan angka lolos' => ['Abcdefgh12', null, true],
            'tanpa angka ditolak' => ['Abcdefghijk', null, false],
            'tanpa huruf ditolak' => ['12345678901', null, false],
            'memuat bagian email ditolak' => ['budisantoso99', 'budisantoso@example.test', false],
            'bagian email pendek diabaikan' => ['ibu123456x', 'ibu@example.test', true],
        ];
    }
}
