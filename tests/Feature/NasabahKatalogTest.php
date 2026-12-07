<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NasabahKatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_has_search_button_and_dashboard_enables_table_search_buttons(): void
    {
        $admin = new User;
        $admin->forceFill([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'Password123',
            'role' => 'admin',
            'status' => 'aktif',
        ])->save();

        $nasabah = new User;
        $nasabah->forceFill([
            'name' => 'Nasabah',
            'email' => 'nasabah@example.test',
            'password' => 'Password123',
            'role' => 'nasabah',
            'status' => 'aktif',
            'email_verified_at' => now(),
        ])->save();
        Nasabah::create([
            'user_id' => $nasabah->id,
            'nomor_nasabah' => 'NSB-0001',
            'telepon' => '08123456789',
            'alamat' => 'Jl. Mawar No. 1',
        ]);

        $jenis = JenisSampah::create(['nama' => 'Kertas']);
        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'harga_per_kg' => 1200,
            'berlaku_mulai' => now()->subDay()->toDateString(),
            'dibuat_oleh' => $admin->id,
        ]);
        HargaSampah::create([
            'jenis_sampah_id' => $jenis->id,
            'harga_per_kg' => 1500,
            'berlaku_mulai' => now()->toDateString(),
            'dibuat_oleh' => $admin->id,
        ]);

        $this->actingAs($nasabah)
            ->get(route('nasabah.katalog.index'))
            ->assertOk()
            ->assertSee('Rp 1.500/kg')
            ->assertSee('>Cari</button>', false)
            ->assertSee('class="jenis-grid katalog-animasi"', false)
            ->assertSee('data-harga-target="1500.00"', false)
            ->assertSee('data-harga-decimals="0"', false)
            ->assertSee('class="garis"', false)
            ->assertDontSee('Belum ditetapkan');

        $dashboard = $this->actingAs($nasabah)
            ->get(route('nasabah.dashboard'));
        $dashboard->assertOk()
            ->assertSee('dashboard-ringkas', false)
            ->assertSee('Setoran terbaru');
        $this->assertStringContainsString('data-hitung=', $dashboard->getContent());
    }
}
