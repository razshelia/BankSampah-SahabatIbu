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
use Symfony\Component\Mailer\Exception\TransportException;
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
        $this->assertSame('0.00', $user->nasabah->saldo);
        $this->assertSame('0.00', $user->nasabah->saldo_ditahan);

        Mail::assertSent(VerifikasiEmailMailable::class, function (VerifikasiEmailMailable $mail) use ($user): bool {
            return $mail->hasTo($user->email) && str_contains($mail->verificationUrl, '/email/verify/');
        });

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Langkah 1 dari 2: cek email Ibu')
            ->assertSee('Langkah 2 dari 2: menunggu persetujuan pengurus')
            ->assertSee('Kirim ulang email verifikasi')
            ->assertSee(route('verification.send'), false)
            ->assertSee('Ganti alamat email')
            ->assertSee(route('home'), false)
            ->assertSee('Keluar');

        $this->actingAs($user)
            ->get(route('nasabah.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_unverified_user_can_visit_home_and_status_page_has_no_three_dimensional_assets(): void
    {
        $unverified = User::forceCreate([
            'name' => 'Ibu Belum Verifikasi',
            'email' => 'belum.verifikasi@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => null,
        ]);

        $this->actingAs($unverified)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Lanjutkan pendaftaran')
            ->assertSee(route('verification.notice'), false);

        $verifiedPending = User::forceCreate([
            'name' => 'Ibu Menunggu',
            'email' => 'menunggu@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($verifiedPending)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('status-pendaftaran-page', false)
            ->assertDontSee('data-3d="gerbang"', false)
            ->assertDontSee('three.min.js')
            ->assertDontSee('assets/js/hiasan3d.js', false);
    }

    public function test_registration_warns_when_mailer_does_not_deliver_to_real_inboxes(): void
    {
        Config::set('mail.default', 'array');

        $this->post(route('register'), $this->registerPayload())
            ->assertRedirect(route('verification.notice'));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('MAIL_MAILER=array')
            ->assertSee('MAIL_HOST')
            ->assertSee('MAIL_PASSWORD')
            ->assertSee('MAIL_SCHEME')
            ->assertSee('MAIL_FROM_ADDRESS');
    }

    public function test_google_login_always_requests_account_selection(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('with')
            ->once()
            ->with(['prompt' => 'select_account'])
            ->andReturnSelf();
        $provider->shouldReceive('redirect')
            ->once()
            ->andReturn(redirect('https://accounts.google.com/o/oauth2/auth?prompt=select_account'));
        Socialite::shouldReceive('driver')
            ->once()
            ->with('google')
            ->andReturn($provider);

        $this->get(route('auth.google'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth?prompt=select_account');
    }

    public function test_smtp_failure_does_not_undo_registration_and_shows_a_friendly_error(): void
    {
        Config::set('mail.default', 'smtp');
        Mail::shouldReceive('to')
            ->once()
            ->with('siti.baru@example.test')
            ->andThrow(new TransportException('Connection refused'));

        $this->post(route('register'), $this->registerPayload())
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', ['email' => 'siti.baru@example.test']);

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('email verifikasi gagal dikirim')
            ->assertSee('Pendaftaran tersimpan');
    }

    private function kirimPendaftaranDanAmbilTautan(): array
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

        return [$user, $sentUrl];
    }

    public function test_valid_link_verifies_email_without_login_and_shows_verified_page(): void
    {
        [$user, $sentUrl] = $this->kirimPendaftaranDanAmbilTautan();

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get($sentUrl)
            ->assertOk()
            ->assertSee('sudah terverifikasi')
            ->assertSee(route('login'), false);
        $this->assertGuest();

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame(User::STATUS_MENUNGGU, $user->fresh()->status);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'verifikasi_email_berhasil',
            'objek_tipe' => 'User',
            'objek_id' => $user->id,
        ]);

        $this->get($sentUrl)->assertOk()->assertSee('sudah terverifikasi');
        $this->assertSame(1, LogAktivitas::where('aksi', 'verifikasi_email_berhasil')->where('objek_id', $user->id)->count());
    }

    public function test_verifying_while_logged_in_ends_the_session_so_the_user_logs_in_again(): void
    {
        [$user, $sentUrl] = $this->kirimPendaftaranDanAmbilTautan();

        $this->actingAs($user)->get($sentUrl)->assertOk()->assertSee('sudah terverifikasi');

        $this->assertGuest();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_link_is_still_valid_when_host_or_scheme_differs_from_the_email(): void
    {
        [$user, $sentUrl] = $this->kirimPendaftaranDanAmbilTautan();

        $path = parse_url($sentUrl, PHP_URL_PATH).'?'.parse_url($sentUrl, PHP_URL_QUERY);
        $this->assertStringContainsString('signature=', $path);

        $this->get('https://proxy-lain.example.test'.$path)->assertOk()->assertSee('sudah terverifikasi');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_plain_text_email_keeps_the_link_unescaped(): void
    {
        [$user, $sentUrl] = $this->kirimPendaftaranDanAmbilTautan();

        $mail = new VerifikasiEmailMailable($user, $sentUrl, 1440);
        $teks = view('emails.verifikasi-email-text', [
            'user' => $user,
            'verificationUrl' => $sentUrl,
            'expireMinutes' => 1440,
            'durasi' => $mail->durasi,
        ])->render();

        $this->assertStringContainsString($sentUrl, $teks);
        $this->assertStringNotContainsString('&amp;', $teks);
        $this->assertStringContainsString('24 jam', $teks);
    }

    public function test_tampered_expired_and_wrong_hash_links_show_a_friendly_page_and_do_not_verify(): void
    {
        [$user, $sentUrl] = $this->kirimPendaftaranDanAmbilTautan();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->get($sentUrl.'x')
            ->assertForbidden()
            ->assertSee('sudah tidak berlaku')
            ->assertDontSee('Invalid signature');
        $this->assertNull($user->fresh()->email_verified_at);

        $hashSalah = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1('orang.lain@example.test')],
            absolute: false
        );
        $this->get($hashSalah)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        $menit = (int) Config::get('auth.verification.expire', 1440);
        $this->assertSame(1440, $menit);
        $this->travel($menit + 1)->minutes();
        $this->get($sentUrl)
            ->assertForbidden()
            ->assertSee('sudah tidak berlaku')
            ->assertSee('24 jam');
        $this->assertNull($user->fresh()->email_verified_at);
        $this->travelBack();

        $this->travel($menit - 60)->minutes();
        $this->get($sentUrl)->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->travelBack();
    }

    public function test_link_for_admin_account_is_rejected(): void
    {
        $this->seed(AdminSeeder::class);
        $admin = User::where('role', 'admin')->firstOrFail();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $admin->id, 'hash' => sha1($admin->email)],
            absolute: false
        );

        $this->get($url)->assertForbidden();
    }

    public function test_approved_registrant_must_log_in_again_instead_of_entering_directly(): void
    {
        $user = User::forceCreate([
            'name' => 'Warga Menunggu',
            'email' => 'menunggu@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_MENUNGGU,
            'email_verified_at' => now(),
        ]);
        Nasabah::forceCreate([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-9991',
            'telepon' => '081200000001',
            'alamat' => 'Blok A No. 1',
            'saldo' => 0,
        ]);

        $user = User::findOrFail($user->id);
        $this->actingAs($user)->get(route('account.status'))->assertOk();

        $user->forceFill(['status' => User::STATUS_AKTIF])->save();

        $this->get(route('nasabah.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');
        $this->assertGuest();
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'masuk_ulang_setelah_disetujui', 'objek_id' => $user->id]);

        $this->post(route('login'), ['email' => 'menunggu@example.test', 'password' => 'Password123'])
            ->assertRedirect(route('nasabah.dashboard'));
        $this->get(route('nasabah.dashboard'))->assertOk();
    }

    public function test_active_user_who_never_waited_is_not_forced_to_log_in_again(): void
    {
        $user = User::forceCreate([
            'name' => 'Warga Aktif',
            'email' => 'aktif@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
        ]);
        Nasabah::forceCreate([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-9992',
            'telepon' => '081200000002',
            'alamat' => 'Blok A No. 2',
            'saldo' => 0,
        ]);

        $this->actingAs($user)->get(route('nasabah.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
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
