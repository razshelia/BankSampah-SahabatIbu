<?php

namespace Tests\Feature;

use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNasabahAnonymizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymized_account_is_shown_as_completed_without_an_anonymize_action(): void
    {
        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'Password123',
            'role' => 'admin',
            'status' => User::STATUS_AKTIF,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ])->save();

        $user = new User;
        $user->forceFill([
            'name' => 'Nasabah Test',
            'email' => 'nasabah@example.test',
            'password' => 'Password123',
            'role' => 'nasabah',
            'status' => User::STATUS_NONAKTIF,
            'email_verified_at' => now(),
        ])->save();

        $nasabah = new Nasabah;
        $nasabah->forceFill([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-ANON-001',
            'telepon' => '08123456789',
            'kategori' => Nasabah::KATEGORI_WARGA,
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
            'saldo' => 0,
            'saldo_ditahan' => 0,
        ])->save();

        $this->actingAs($admin)
            ->post(route('admin.nasabah.anonimkan', $nasabah), ['konfirmasi' => 'ANONIMKAN'])
            ->assertRedirect(route('admin.nasabah.index'))
            ->assertSessionHas('success');

        $this->get(route('admin.nasabah.index'))
            ->assertOk()
            ->assertSee('Sudah dianonimkan')
            ->assertDontSee('onclick="bukaModalAnonimDariTombol(this)"', false);
    }
}
