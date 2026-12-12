<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthLoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_sixth_wrong_password_attempt_shows_limit_message_and_logs_failure(): void
    {
        $this->freezeTime();

        $email = 'login-limit@example.test';
        User::forceCreate([
            'name' => 'Login Test',
            'email' => $email,
            'password' => Hash::make('CorrectPassword123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);

        $credentials = [
            'email' => $email,
            'password' => 'WrongPassword123',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login'), $credentials)
                ->assertRedirect(route('login'));
        }

        $sixthAttempt = $this->from(route('login'))
            ->post(route('login'), $credentials);

        $sixthAttempt
            ->assertStatus(429)
            ->assertHeader('Retry-After');
        $retryAfter = (int) $sixthAttempt->headers->get('Retry-After');
        $this->assertGreaterThanOrEqual(1, $retryAfter);
        $this->assertLessThanOrEqual(60, $retryAfter);
        $sixthAttempt
            ->assertSee('Terlalu banyak percobaan masuk yang gagal.')
            ->assertSee('Coba lagi dalam')
            ->assertSee('value="'.$email.'"', false);
        $this->assertGuest();

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Terlalu banyak percobaan masuk yang gagal.');

        $this->assertSame(6, LogAktivitas::where('aksi', 'login_gagal')->count());
    }

    public function test_lockout_grows_from_60_seconds_to_5_then_15_minutes(): void
    {
        $this->freezeTime();

        $email = 'bertingkat@example.test';
        User::forceCreate([
            'name' => 'Tingkat Test',
            'email' => $email,
            'password' => Hash::make('CorrectPassword123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $salah = ['email' => $email, 'password' => 'WrongPassword123'];

        foreach ([60, 300, 900, 900] as $detikKunci) {
            for ($i = 0; $i < 5; $i++) {
                $this->from(route('login'))->post(route('login'), $salah)->assertRedirect(route('login'));
            }

            $respons = $this->from(route('login'))->post(route('login'), $salah)->assertStatus(429);
            $this->assertSame($detikKunci, (int) $respons->headers->get('Retry-After'));

            $this->travel($detikKunci + 1)->seconds();
        }
    }

    public function test_successful_login_resets_lockout_tier(): void
    {
        $this->freezeTime();

        $email = 'reset-tingkat@example.test';
        User::forceCreate([
            'name' => 'Reset Test',
            'email' => $email,
            'password' => Hash::make('CorrectPassword123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $salah = ['email' => $email, 'password' => 'WrongPassword123'];

        for ($i = 0; $i < 6; $i++) {
            $this->from(route('login'))->post(route('login'), $salah);
        }
        $this->travel(61)->seconds();

        $this->post(route('login'), ['email' => $email, 'password' => 'CorrectPassword123'])->assertRedirect();
        $this->post(route('logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login'), $salah);
        }
        $respons = $this->from(route('login'))->post(route('login'), $salah)->assertStatus(429);
        $this->assertSame(60, (int) $respons->headers->get('Retry-After'));
    }
}
