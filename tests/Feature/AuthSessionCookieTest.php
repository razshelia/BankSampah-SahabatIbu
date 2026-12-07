<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Nasabah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSessionCookieTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_remember_session_timestamp_and_form_controls_work(): void
    {
        $user = User::forceCreate([
            'name' => 'Admin Sesi',
            'email' => 'admin-sesi@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'admin',
            'status' => User::STATUS_AKTIF,
            'must_change_password' => false,
        ]);

        $loginPage = $this->get(route('login'))->assertOk()
            ->assertSee('id="remember" name="remember" type="checkbox" value="1"', false)
            ->assertDontSee('Simpan email di perangkat ini')
            ->assertDontSee('remember_email');
        $loginHtml = $loginPage->getContent();
        $this->assertLessThan(
            strpos($loginHtml, '<button class="btn" type="submit">Masuk</button>'),
            strpos($loginHtml, 'id="remember"')
        );
        $this->assertLessThan(
            strpos($loginHtml, 'id="remember"'),
            strpos($loginHtml, 'id="password"')
        );
        $sessionIdBeforeLogin = $this->app['session']->driver()->getId();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'Password123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('auth.logged_in_at');
        $this->assertNotSame($sessionIdBeforeLogin, $this->app['session']->driver()->getId());
        $this->assertAuthenticatedAs($user);
        $this->assertNotEmpty($user->fresh()->getRememberToken());

        $cookies = collect($response->headers->getCookies())->keyBy(fn ($cookie) => $cookie->getName());
        $this->assertTrue($cookies->has(Auth::getRecallerName()));
        $this->assertFalse($cookies->has('preferred_login_email'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Sesi masuk aktif sejak');

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('auth.logged_in_at');
        $this->assertGuest();
        $clearLegacyEmail = $this->withCookie('preferred_login_email', $user->email)
            ->get(route('login'))
            ->assertOk()
            ->assertSee('value=""', false)
            ->assertDontSee('Simpan email di perangkat ini')
            ->assertDontSee('remember_email');
        $expiredEmailCookie = collect($clearLegacyEmail->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === 'preferred_login_email');
        $this->assertNotNull($expiredEmailCookie);
        $this->assertLessThanOrEqual(time(), $expiredEmailCookie->getExpiresTime());
    }

    public function test_registration_starts_a_fresh_authenticated_session(): void
    {
        $this->get(route('register'))->assertOk();
        $sessionIdBeforeRegistration = $this->app['session']->driver()->getId();

        $response = $this->post(route('register'), [
            'name' => 'Nasabah Sesi',
            'email' => 'nasabah-sesi@example.test',
            'telepon' => '081234567890',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'persetujuan_privasi' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHas('auth.logged_in_at');
        $this->assertNotSame($sessionIdBeforeRegistration, $this->app['session']->driver()->getId());
        $this->assertAuthenticated();
    }

    public function test_nasabah_dashboard_displays_the_active_session_start_time(): void
    {
        $user = User::forceCreate([
            'name' => 'Nasabah Sesi',
            'email' => 'nasabah-dashboard-sesi@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        Nasabah::create([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-SESSION-1',
            'telepon' => '081234567890',
            'kategori' => Nasabah::KATEGORI_WARGA,
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'Password123',
        ])->assertRedirect(route('nasabah.dashboard'));

        $this->get(route('nasabah.dashboard'))
            ->assertOk()
            ->assertSee('Sesi masuk aktif sejak');
    }
}
