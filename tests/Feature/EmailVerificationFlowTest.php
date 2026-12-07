<?php

namespace Tests\Feature;

use App\Mail\VerifikasiEmailMailable;
use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\NasabahDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class EmailVerificationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Siti Aminah',
            'email' => 'siti.baru@example.test',
            'telepon' => '081234567890',
            'kategori' => 'warga',
            'blok' => 'B',
            'nomor_rumah' => '7',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'persetujuan_privasi' => '1',
        ], $overrides);
    }

    public function test_new_registrant_has_null_email_verified_at_receives_email_and_cannot_enter_nasabah_area(): void
    {
        Mail::fake();

        $response = $this->post(route('register'), $this->registerPayload());

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'siti.baru@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertSame(User::STATUS_MENUNGGU, $user->status);

        Mail::assertSent(VerifikasiEmailMailable::class, function (VerifikasiEmailMailable $mail) use ($user): bool {
            return $mail->hasTo($user->email) && str_contains($mail->verificationUrl, '/email/verify/');
        });

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Langkah 1 dari 2: cek email Ibu')
            ->assertSee('Langkah 2 dari 2: menunggu persetujuan pengurus')
            ->assertSee('Kirim ulang email')
            ->assertSee('Ganti alamat email');

        $this->actingAs($user)
            ->get(route('nasabah.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_valid_signed_link_verifies_email_and_invalid_expired_or_other_user_links_are_rejected(): void
    {
        Mail::fake();
        $this->post(route('register'), $this->registerPayload())->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'siti.baru@example.test')->firstOrFail();

        $sentUrl = null;
        Mail::assertSent(VerifikasiEmailMailable::class, function (VerifikasiEmailMailable $mail) use (&$sentUrl): bool {
            $sentUrl = $mail->verificationUrl;
            return true;
        });
        $this->assertNotNull($sentUrl);

        // Tampered signature rejected
        $this->actingAs($user)
            ->get($sentUrl . 'tampered')
            ->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        // Belongs to another user rejected
        $otherUser = User::forceCreate([
            'name' => 'Warga Lain',
            'email' => 'warga.lain@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
        ]);
        $this->actingAs($otherUser)
            ->get($sentUrl)
            ->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        // Unauthenticated rejected (redirected to login without verifying)
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->get($sentUrl)->assertRedirect(route('login'));
        $this->assertNull($user->fresh()->email_verified_at);

        // Expired link rejected
        $this->travel(61)->minutes();
        $this->actingAs($user)
            ->get($sentUrl)
            ->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->travelBack();

        // Fresh valid link succeeds
        $freshUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) Config::get('auth.verification.expire', 60)),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($freshUrl)
            ->assertRedirect(route('account.status'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'verifikasi_email_berhasil',
            'objek_tipe' => 'User',
            'objek_id' => $user->id,
        ]);
    }

    public function test_resend_verification_email_is_strictly_throttled(): void
    {
        Mail::fake();
        $this->freezeTime();

        $user = User::forceCreate([
            'name' => 'Ibu Uji',
            'email' => 'ibu.uji@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => null,
        ]);

        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($user)
                ->from(route('verification.notice'))
                ->post(route('verification.send'))
                ->assertRedirect(route('verification.notice'));
        }

        Mail::assertSent(VerifikasiEmailMailable::class, 2);

        $third = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $third->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertSee('detik');

        Mail::assertSent(VerifikasiEmailMailable::class, 2);
    }

    public function test_unverified_user_can_change_email_without_leaking_existing_accounts(): void
    {
        Mail::fake();

        User::forceCreate([
            'name' => 'Sudah Ada',
            'email' => 'terpakai@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
        ]);

        $user = User::forceCreate([
            'name' => 'Salah Ketik',
            'email' => 'salah.ketik@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.email.update'), ['email' => 'terpakai@example.test'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('email');

        $this->assertSame('salah.ketik@example.test', $user->fresh()->email);
        Mail::assertNothingSent();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.email.update'), ['email' => 'benar.ketik@example.test'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame('benar.ketik@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);

        Mail::assertSent(VerifikasiEmailMailable::class, function (VerifikasiEmailMailable $mail): bool {
            return $mail->hasTo('benar.ketik@example.test');
        });
    }

    public function test_admin_cannot_approve_unverified_registrant_and_manual_mark_is_admin_only_and_logged(): void
    {
        Mail::fake();

        $admin = User::forceCreate([
            'name' => 'Admin Uji',
            'email' => 'admin.verif@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'admin',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        $this->post(route('register'), $this->registerPayload(['email' => 'belum.verif@example.test']))
            ->assertRedirect(route('verification.notice'));
        $pendaftar = User::where('email', 'belum.verif@example.test')->firstOrFail();

        // Separate list with label "Email belum terverifikasi" and no "Setujui" action for this user
        $pendaftarPage = $this->actingAs($admin)->get(route('admin.nasabah.pendaftar'));
        $pendaftarPage->assertOk()
            ->assertSee('Email belum terverifikasi')
            ->assertSee('Tandai email terverifikasi')
            ->assertSee($pendaftar->email)
            ->assertDontSee(route('admin.nasabah.verifikasi', $pendaftar).'"  class="blade-m-0"', false);

        // Attempting direct approval POST is rejected
        $this->actingAs($admin)
            ->from(route('admin.nasabah.pendaftar'))
            ->post(route('admin.nasabah.verifikasi', $pendaftar), ['aksi' => 'setujui'])
            ->assertRedirect(route('admin.nasabah.pendaftar'))
            ->assertSessionHas('error');

        $this->assertSame(User::STATUS_MENUNGGU, $pendaftar->fresh()->status);
        $this->assertNull($pendaftar->fresh()->email_verified_at);

        // Non-admin cannot manually mark verified
        $nonAdmin = User::forceCreate([
            'name' => 'Nasabah Aktif',
            'email' => 'nasabah.biasa@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
        ]);
        Nasabah::create([
            'user_id' => $nonAdmin->id,
            'nomor_nasabah' => 'NSB-7777',
            'telepon' => '081234567890',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);

        $this->actingAs($nonAdmin)
            ->post(route('admin.nasabah.tandai-email-terverifikasi', $pendaftar))
            ->assertForbidden();
        $this->assertNull($pendaftar->fresh()->email_verified_at);

        // Admin marks email verified manually and log is recorded
        $this->actingAs($admin)
            ->from(route('admin.nasabah.pendaftar'))
            ->post(route('admin.nasabah.tandai-email-terverifikasi', $pendaftar))
            ->assertRedirect(route('admin.nasabah.pendaftar'))
            ->assertSessionHas('success');

        $this->assertNotNull($pendaftar->fresh()->email_verified_at);

        $log = LogAktivitas::where('aksi', 'admin_tandai_email_terverifikasi')
            ->where('objek_id', $pendaftar->id)
            ->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($admin->email, $log->keterangan['ditandai_oleh_email']);
        $this->assertSame($pendaftar->email, $log->keterangan['target_email']);

        // Now admin can approve the registrant
        $this->actingAs($admin)
            ->post(route('admin.nasabah.verifikasi', $pendaftar), ['aksi' => 'setujui'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(User::STATUS_AKTIF, $pendaftar->fresh()->status);
    }

    public function test_google_registrant_is_verified_automatically_and_unverified_conventional_account_cannot_link_google(): void
    {
        $googleNewUser = Mockery::mock(SocialiteUser::class);
        $googleNewUser->shouldReceive('getId')->andReturn('google-uid-123');
        $googleNewUser->shouldReceive('getEmail')->andReturn('google.baru@example.test');
        $googleNewUser->shouldReceive('getName')->andReturn('Ibu Google');
        $googleNewUser->shouldReceive('getNickname')->andReturn('Google');

        $provider = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleNewUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('profile.complete.form'));

        $createdGoogle = User::where('email', 'google.baru@example.test')->firstOrFail();
        $this->assertNotNull($createdGoogle->email_verified_at);
        $this->assertSame('google-uid-123', $createdGoogle->google_id);

        // Unverified conventional account cannot be linked via Google OAuth
        $unverifiedConventional = User::forceCreate([
            'name' => 'Belum Verifikasi',
            'email' => 'belum.link@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => null,
        ]);

        $googleLinkAttempt = Mockery::mock(SocialiteUser::class);
        $googleLinkAttempt->shouldReceive('getId')->andReturn('google-uid-999');
        $googleLinkAttempt->shouldReceive('getEmail')->andReturn('belum.link@example.test');

        $provider2 = Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider2->shouldReceive('user')->once()->andReturn($googleLinkAttempt);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider2);

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertNull($unverifiedConventional->fresh()->google_id);
        $this->assertNull($unverifiedConventional->fresh()->email_verified_at);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'penautan_google_ditolak',
            'objek_id' => $unverifiedConventional->id,
        ]);
    }

    public function test_seeded_dummy_accounts_remain_verified_and_unchanged_on_reseed(): void
    {
        config([
            'app.bank_sampah.admin.nama' => 'Admin Uji',
            'app.bank_sampah.admin.email' => 'admin@example.test',
            'app.bank_sampah.admin.password' => 'Admin12345',
            'app.bank_sampah.admin.reset_password' => false,
        ]);

        $this->seed(DemoSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $jisoo = User::where('email', 'jisoo.blackpink@example.test')->firstOrFail();
        $jennie = User::where('email', 'jennie.blackpink@example.test')->firstOrFail();
        $hyein = User::where('email', 'hyein.newjeans@example.test')->firstOrFail();

        foreach ([$admin, $jisoo, $jennie, $hyein] as $seededUser) {
            $this->assertNotNull($seededUser->email_verified_at);
        }

        $adminVerifiedAt = $admin->email_verified_at->toIso8601String();
        $jisooVerifiedAt = $jisoo->email_verified_at->toIso8601String();
        $jennieVerifiedAt = $jennie->email_verified_at->toIso8601String();
        $hyeinVerifiedAt = $hyein->email_verified_at->toIso8601String();

        $this->travel(1)->days();
        $this->seed(AdminSeeder::class);
        $this->seed(NasabahDemoSeeder::class);

        $this->assertSame($adminVerifiedAt, $admin->fresh()->email_verified_at->toIso8601String());
        $this->assertSame($jisooVerifiedAt, $jisoo->fresh()->email_verified_at->toIso8601String());
        $this->assertSame($jennieVerifiedAt, $jennie->fresh()->email_verified_at->toIso8601String());
        $this->assertSame($hyeinVerifiedAt, $hyein->fresh()->email_verified_at->toIso8601String());
    }
}
