<?php

namespace Tests\Feature;

use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NasabahOwnershipPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_nasabah_cannot_access_another_nasabahs_setoran_or_penarikan(): void
    {
        $owner = $this->createNasabah('pemilik@example.test', 'NSB-9001');
        $other = $this->createNasabah('nasabah-lain@example.test', 'NSB-9002');

        $setoran = TransaksiSetoran::create([
            'kode' => 'STR-20261204-9001',
            'nasabah_id' => $owner->nasabah->id,
            'admin_id' => $this->createAdmin()->id,
            'tanggal' => now(),
            'total_berat' => '1.00',
            'total_nilai' => '1000.00',
        ]);
        $penarikan = PenarikanDana::forceCreate([
            'kode' => 'TRK-20261204-9001',
            'nasabah_id' => $owner->nasabah->id,
            'nominal' => '1000.00',
            'metode' => 'tunai',
            'status' => 'menunggu',
            'diajukan_pada' => now(),
        ]);

        $this->actingAs($other)
            ->get(route('nasabah.setoran.show', $setoran))
            ->assertForbidden();

        $this->actingAs($other)
            ->post(route('nasabah.penarikan.batalkan', $penarikan))
            ->assertForbidden();

        $this->assertDatabaseHas('transaksi_setoran', ['id' => $setoran->id, 'status' => 'berhasil']);
        $this->assertDatabaseHas('penarikan_dana', ['id' => $penarikan->id, 'status' => 'menunggu']);
    }

    public function test_nasabah_can_view_their_own_setoran_through_authorization_policy(): void
    {
        $owner = $this->createNasabah('pemilik-sendiri@example.test', 'NSB-9004');
        $setoran = TransaksiSetoran::create([
            'kode' => 'STR-20261204-9004',
            'nasabah_id' => $owner->nasabah->id,
            'admin_id' => $this->createAdmin()->id,
            'tanggal' => now(),
            'total_berat' => '1.00',
            'total_nilai' => '1000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('nasabah.setoran.show', $setoran))
            ->assertOk();
    }

    public function test_nonaktif_nasabah_cannot_access_setoran_or_penarikan_routes(): void
    {
        $user = $this->createNasabah('nonaktif@example.test', 'NSB-9003', \App\Models\User::STATUS_NONAKTIF);

        $this->actingAs($user)
            ->get(route('nasabah.setoran.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('nasabah.penarikan.index'))
            ->assertForbidden();
    }

    private function createNasabah(string $email, string $nomor, string $status = \App\Models\User::STATUS_AKTIF): User
    {
        $user = User::forceCreate([
            'name' => 'Nasabah Test',
            'email' => $email,
            'password' => 'Password123',
            'role' => 'nasabah',
            'status' => $status,
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        Nasabah::create([
            'user_id' => $user->id,
            'nomor_nasabah' => $nomor,
            'telepon' => '08123456789',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);

        return $user->load('nasabah');
    }

    private function createAdmin(): User
    {
        return User::forceCreate([
            'name' => 'Admin Test',
            'email' => 'admin@example.test',
            'password' => 'Password123',
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
    }
}
