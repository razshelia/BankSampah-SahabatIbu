<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountReapplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_nasabah_can_correct_profile_and_resubmit(): void
    {
        $user = $this->buatNasabahDitolak();
        $user->forceFill(['alasan_penolakan' => 'Alamat perlu diperjelas.'])->save();

        $this->actingAs($user)
            ->get(route('account.status'))
            ->assertOk()
            ->assertSee('Alamat perlu diperjelas.')
            ->assertSee(route('account.status.resubmit'), false)
            ->assertSee('Perbaiki data dan ajukan ulang');

        $this->actingAs($user)
            ->post(route('account.status.resubmit'), [
                'name' => 'Nama Sudah Diperbaiki',
                'telepon' => '081234567890',
                'kategori' => 'umum',
                'alamat' => 'Jl. Mawar No. 8',
            ])
            ->assertRedirect(route('account.status'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Sudah Diperbaiki',
            'status' => 'menunggu',
            'alasan_penolakan' => null,
            'verified_by' => null,
            'verified_at' => null,
        ]);
        $this->assertDatabaseHas('nasabah', [
            'user_id' => $user->id,
            'telepon' => '081234567890',
            'kategori' => 'umum',
            'alamat' => 'Jl. Mawar No. 8',
            'blok' => null,
            'nomor_rumah' => null,
        ]);

        $log = LogAktivitas::where('aksi', 'pendaftaran_diajukan_ulang')
            ->where('objek_id', $user->id)
            ->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('umum', $log->keterangan['kategori']);
    }

    public function test_resubmission_requires_valid_domicile_data(): void
    {
        $user = $this->buatNasabahDitolak();

        $this->actingAs($user)
            ->from(route('account.status'))
            ->post(route('account.status.resubmit'), [
                'name' => 'Nama Nasabah',
                'telepon' => '081234567890',
                'kategori' => 'warga',
                'blok' => '',
                'nomor_rumah' => '',
            ])
            ->assertRedirect(route('account.status'))
            ->assertSessionHasErrors(['blok', 'nomor_rumah']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => 'ditolak',
        ]);
    }

    public function test_admin_can_approve_a_rejected_nasabah_again_and_activity_is_logged(): void
    {
        $admin = User::forceCreate([
            'name' => 'Admin Test',
            'email' => 'admin-reapproval@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $user = $this->buatNasabahDitolak();
        $user->forceFill(['alasan_penolakan' => 'Sudah diklarifikasi.'])->save();
        $actionUrl = route('admin.nasabah.setujui-ulang', $user);

        $this->actingAs($admin)
            ->get(route('admin.nasabah.index'))
            ->assertOk()
            ->assertSee('Setujui Ulang')
            ->assertSee($actionUrl, false)
            ->assertSee('return confirm', false);

        $this->actingAs($admin)
            ->from(route('admin.nasabah.index'))
            ->post($actionUrl)
            ->assertRedirect(route('admin.nasabah.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'status' => 'aktif',
            'alasan_penolakan' => null,
            'verified_by' => $admin->id,
        ]);

        $log = LogAktivitas::where('aksi', 'verifikasi_nasabah_disetujui_ulang')
            ->where('objek_id', $user->id)
            ->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('ditolak', $log->keterangan['status_sebelumnya']);
        $this->assertSame('aktif', $log->keterangan['status_baru']);
    }

    private function buatNasabahDitolak(): User
    {
        $user = User::forceCreate([
            'name' => 'Nama Nasabah',
            'email' => 'nasabah-ditolak@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => 'ditolak',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);

        Nasabah::create([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-9001',
            'telepon' => '08123456789',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);

        return $user;
    }
}
