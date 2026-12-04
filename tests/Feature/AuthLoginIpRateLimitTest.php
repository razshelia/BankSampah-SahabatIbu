<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthLoginIpRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_twenty_different_failed_emails_from_one_ip_limit_the_next_email(): void
    {
        $this->freezeTime();

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
                ->from(route('login'))
                ->post(route('login'), [
                    'email' => "login-ip-{$attempt}@example.test",
                    'password' => 'WrongPassword123',
                ])
                ->assertRedirect(route('login'));
        }

        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->post(route('login'), [
                'email' => 'login-ip-21@example.test',
                'password' => 'WrongPassword123',
            ]);

        $response
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSee('Terlalu banyak percobaan masuk yang gagal.')
            ->assertSee('Coba lagi dalam');
        $this->assertLessThanOrEqual(60, (int) $response->headers->get('Retry-After'));
        $this->assertGuest();
    }

    public function test_ip_limit_does_not_block_a_different_ip(): void
    {
        config(['app.bank_sampah.login.maks_per_ip' => 3]);
        $user = $this->buatAdmin();

        foreach (range(1, 3) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.20'])
                ->from(route('login'))
                ->post(route('login'), [
                    'email' => "blocked-ip-{$attempt}@example.test",
                    'password' => 'WrongPassword123',
                ])
                ->assertRedirect(route('login'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.21'])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectPassword123',
            ])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_successful_login_does_not_clear_the_ip_limit(): void
    {
        config([
            'app.bank_sampah.login.maks_per_ip' => 3,
            'app.bank_sampah.login.maks_per_email' => 100,
        ]);
        $user = $this->buatAdmin();
        $ip = '192.0.2.30';

        foreach (['first-wrong@example.test', 'second-wrong@example.test'] as $email) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->from(route('login'))
                ->post(route('login'), [
                    'email' => $email,
                    'password' => 'WrongPassword123',
                ])
                ->assertRedirect(route('login'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectPassword123',
            ])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login'), [
                'email' => 'third-wrong@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertRedirect(route('login'));

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectPassword123',
            ])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_ip_limit_expires_after_its_time_window(): void
    {
        config(['app.bank_sampah.login.maks_per_ip' => 3]);
        $user = $this->buatAdmin();
        $ip = '192.0.2.40';

        foreach (range(1, 3) as $attempt) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->from(route('login'))
                ->post(route('login'), [
                    'email' => "expiry-{$attempt}@example.test",
                    'password' => 'WrongPassword123',
                ])
                ->assertRedirect(route('login'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => 'expiry-limit@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertStatus(429);

        $this->travel(61)->seconds();

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectPassword123',
            ])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_ip_limit_is_recorded_in_activity_log(): void
    {
        config(['app.bank_sampah.login.maks_per_ip' => 1]);
        $ip = '192.0.2.50';

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login'), [
                'email' => 'first-failure@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertRedirect(route('login'));

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => 'ip-limited@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertStatus(429);

        $log = LogAktivitas::where('aksi', 'login_gagal')->latest('id')->first();

        $this->assertSame(true, $log->keterangan['dibatasi']);
        $this->assertSame('ip', $log->keterangan['batas']);
    }

    public function test_login_succeeds_when_below_the_ip_limit(): void
    {
        config(['app.bank_sampah.login.maks_per_ip' => 3]);
        $user = $this->buatAdmin();
        $ip = '192.0.2.60';

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->from(route('login'))
            ->post(route('login'), [
                'email' => 'below-limit@example.test',
                'password' => 'WrongPassword123',
            ])
            ->assertRedirect(route('login'));

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), [
                'email' => $user->email,
                'password' => 'CorrectPassword123',
            ])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    private function buatAdmin(): User
    {
        return User::forceCreate([
            'name' => 'Login Rate Limit Test',
            'email' => 'admin-rate-limit@example.test',
            'password' => Hash::make('CorrectPassword123'),
            'role' => 'admin',
            'status' => 'aktif',
        ]);
    }
}
