<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatalogSampahTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate([
            'name' => 'Admin Katalog', 'email' => 'admin-katalog@example.test', 'password' => 'Password123',
            'role' => 'admin', 'status' => 'aktif', 'must_change_password' => false,
        ]);
    }

    public function test_admin_menambah_jenis_baru_dengan_harga_awal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), [
            'nama' => '  Kardus  ', 'satuan' => 'kg', 'harga_awal' => '2500',
        ])->assertRedirect()->assertSessionHas('success');

        $jenis = JenisSampah::where('nama', 'Kardus')->firstOrFail();
        $this->assertTrue($jenis->aktif);
        $this->assertSame('2500.00', (string) HargaSampah::where('jenis_sampah_id', $jenis->id)->value('harga_per_kg'));
    }

    public function test_harga_awal_hanya_menerima_angka_dengan_maksimal_dua_desimal(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), [
            'nama' => 'Kardus', 'satuan' => 'kg', 'harga_awal' => '25abc',
        ])->assertSessionHasErrors('harga_awal');

        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), [
            'nama' => 'Kertas', 'satuan' => 'kg', 'harga_awal' => '25.123',
        ])->assertSessionHasErrors('harga_awal');

        $this->assertSame(0, JenisSampah::count());
    }

    public function test_jenis_dengan_nama_sama_ditolak_dan_satuan_aneh_ditolak(): void
    {
        $admin = $this->admin();
        JenisSampah::create(['nama' => 'Kertas']);

        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), ['nama' => 'Kertas', 'satuan' => 'kg'])
            ->assertSessionHasErrors('nama');
        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), ['nama' => 'Botol', 'satuan' => '<b>'])
            ->assertSessionHasErrors('satuan');
        $this->actingAs($admin)->post(route('admin.katalog.jenis.store'), ['nama' => 'Botol', 'satuan' => 'kg', 'harga_awal' => '-5'])
            ->assertSessionHasErrors('harga_awal');

        $this->assertSame(1, JenisSampah::count());
    }

    public function test_nasabah_tidak_bisa_menambah_jenis(): void
    {
        $nasabah = User::forceCreate([
            'name' => 'N', 'email' => 'n-katalog@example.test', 'password' => 'Password123',
            'role' => 'nasabah', 'status' => 'aktif',
        ]);

        $this->actingAs($nasabah)->post(route('admin.katalog.jenis.store'), ['nama' => 'X', 'satuan' => 'kg'])
            ->assertForbidden();
        $this->assertSame(0, JenisSampah::count());
    }

    public function test_ubah_nama_tidak_boleh_bentrok_dan_halaman_memakai_istilah_katalog_sampah(): void
    {
        $admin = $this->admin();
        JenisSampah::create(['nama' => 'Kertas']);
        $botol = JenisSampah::create(['nama' => 'Botol']);

        $this->actingAs($admin)->put(route('admin.katalog.jenis.update', $botol), ['nama' => 'Kertas', 'satuan' => 'kg', 'aktif' => 1])
            ->assertSessionHasErrors('nama');
        $this->actingAs($admin)->put(route('admin.katalog.jenis.update', $botol), ['nama' => 'Botol Plastik', 'satuan' => 'kg', 'aktif' => 1])
            ->assertSessionHas('success');

        $this->actingAs($admin)->get(route('admin.katalog.index'))->assertOk()
            ->assertSee('Katalog sampah')->assertSee('Botol Plastik')->assertSee('data-tabs', false)
            ->assertSee('pattern="[0-9]+([.,][0-9]{1,2})?"', false)
            ->assertSee('id="cari-riwayat-harga"', false)
            ->assertSee('>Cari</button>', false)
            ->assertSee('data-cari="manual"', false);
    }

    public function test_dashboard_admin_dan_nasabah_tampil_dengan_grafik(): void
    {
        $admin = $this->admin();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('dashboard-ringkas', false)
            ->assertSee('data-tabs', false)
            ->assertSee('Nilai setoran 6 bulan terakhir')
            ->assertSee('id="cari-setoran-terbaru"', false)
            ->assertSee('id="cari-penarikan-terbaru"', false)
            ->assertSee('id="cari-rekap-sampah"', false);
        $this->assertSame(3, substr_count($response->getContent(), 'data-cari="manual"'));
        $this->assertStringContainsString('data-hitung=', $response->getContent());
    }

    public function test_laporan_menampilkan_grafik_dan_tab(): void
    {
        $this->actingAs($this->admin())->get(route('admin.laporan.index'))->assertOk()
            ->assertSee('Nasabah dengan setoran terbesar')->assertSee('data-tabs', false);
    }
}
