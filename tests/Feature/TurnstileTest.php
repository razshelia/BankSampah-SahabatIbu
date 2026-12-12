<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    private function aktifkan(): void
    {
        config(['services.turnstile.site_key' => 'kunci-situs', 'services.turnstile.secret_key' => 'kunci-rahasia']);
    }

    private function buatUser(): void
    {
        User::forceCreate([
            'name' => 'Turnstile Test',
            'email' => 'ts@example.test',
            'password' => Hash::make('CorrectPassword123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);
    }

    public function test_kotak_tampil_di_login_dan_daftar_bila_kunci_terisi(): void
    {
        $this->aktifkan();

        foreach (['login', 'register'] as $rute) {
            $this->get(route($rute))
                ->assertOk()
                ->assertSee('data-turnstile', false)
                ->assertSee('data-sitekey="kunci-situs"', false)
                ->assertDontSee('kunci-rahasia', false);
        }
    }

    public function test_kotak_tidak_tampil_tanpa_kunci(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('data-turnstile', false);
    }

    public function test_login_tanpa_token_ditolak_saat_aktif(): void
    {
        $this->aktifkan();
        Http::fake();
        $this->buatUser();

        $this->from(route('login'))
            ->post(route('login'), ['email' => 'ts@example.test', 'password' => 'CorrectPassword123'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_login_dengan_token_sah_berhasil(): void
    {
        $this->aktifkan();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);
        $this->buatUser();

        $this->post(route('login'), [
            'email' => 'ts@example.test',
            'password' => 'CorrectPassword123',
            'cf-turnstile-response' => 'token-sah',
        ])->assertSessionDoesntHaveErrors();

        $this->assertAuthenticated();
        Http::assertSent(fn ($request) => $request['secret'] === 'kunci-rahasia' && $request['response'] === 'token-sah');
    }

    public function test_login_dengan_token_ditolak_cloudflare_gagal(): void
    {
        $this->aktifkan();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);
        $this->buatUser();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => 'ts@example.test',
                'password' => 'CorrectPassword123',
                'cf-turnstile-response' => 'token-palsu',
            ])
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }

    public function test_daftar_tanpa_token_ditolak_saat_aktif(): void
    {
        $this->aktifkan();
        Http::fake();

        $this->from(route('register'))
            ->post(route('register'), ['name' => 'Ibu Tes', 'email' => 'baru@example.test'])
            ->assertSessionHasErrors('cf-turnstile-response');

        $this->assertDatabaseMissing('users', ['email' => 'baru@example.test']);
    }
}
