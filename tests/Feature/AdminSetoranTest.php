<?php

namespace Tests\Feature;

use App\Models\HargaSampah;
use App\Models\JenisSampah;
use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSetoranTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_setoran_with_only_one_filled_waste_type(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();

        $response = $this->actingAs($admin)
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => '1.50'],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('transaksi_setoran', 1);
        $this->assertDatabaseCount('detail_setoran', 1);
        $this->assertDatabaseHas('detail_setoran', [
            'jenis_sampah_id' => $jenisList[0]->id,
            'berat_kg' => '1.50',
        ]);
        $this->assertDatabaseMissing('detail_setoran', [
            'jenis_sampah_id' => $jenisList[1]->id,
        ]);
    }

    public function test_nasabah_options_on_setoran_form_do_not_show_saldo(): void
    {
        [$admin] = $this->siapkanDataSetoran();

        $this->actingAs($admin)
            ->get(route('admin.setoran.create'))
            ->assertOk()
            ->assertSee('NSB-7001 · Nasabah Setoran')
            ->assertDontSee('(Saldo: Rp');
    }

    public function test_setoran_subtotal_and_total_keep_two_decimal_places(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();
        HargaSampah::where('jenis_sampah_id', $jenisList[0]->id)
            ->whereDate('berlaku_mulai', now()->toDateString())
            ->update(['harga_per_kg' => '2333.33']);

        $this->actingAs($admin)
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => '0.07'],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi = TransaksiSetoran::firstOrFail();
        $this->assertSame('2333.33', $transaksi->detailSetoran()->firstOrFail()->harga_per_kg);
        $this->assertSame('163.33', $transaksi->detailSetoran()->firstOrFail()->subtotal);
        $this->assertSame('163.33', $transaksi->total_nilai);
        $this->assertSame('163.33', $nasabah->fresh()->saldo);

        $this->actingAs($admin)
            ->get(route('admin.setoran.show', $transaksi))
            ->assertOk()
            ->assertSee('Rp 2.333,33')
            ->assertSee('Rp 163,33');

        $this->actingAs($nasabah->user)
            ->get(route('nasabah.setoran.show', $transaksi))
            ->assertOk()
            ->assertSee('Rp 2.333,33')
            ->assertSee('Rp 163,33');

        $this->actingAs($admin)
            ->get(route('admin.setoran.create'))
            ->assertOk()
            ->assertSee('Rp 2.333,33 / kg')
            ->assertSee('minimumFractionDigits: 2');

        $this->actingAs($admin)
            ->get(route('admin.setoran.index'))
            ->assertOk()
            ->assertSee('Rp 163,33');

        $this->actingAs($nasabah->user)
            ->get(route('nasabah.setoran.index'))
            ->assertOk()
            ->assertSee('Rp 163,33');
    }

    public function test_admin_must_enter_a_positive_weight_for_at_least_one_waste_type(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();

        $this->actingAs($admin)
            ->from(route('admin.setoran.create'))
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => ''],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ])
            ->assertRedirect(route('admin.setoran.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('transaksi_setoran', 0);
    }

    public function test_admin_cannot_submit_weight_with_more_than_two_decimal_places(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();

        $this->actingAs($admin)
            ->from(route('admin.setoran.create'))
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => '1.234'],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ])
            ->assertRedirect(route('admin.setoran.create'))
            ->assertSessionHasErrors('items.0.berat_kg');

        $this->assertDatabaseCount('transaksi_setoran', 0);
    }

    public function test_admin_cannot_submit_exponential_or_overflowing_weight_values(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();

        foreach (['1e3', '100000000.00'] as $weight) {
            $this->actingAs($admin)
                ->from(route('admin.setoran.create'))
                ->post(route('admin.setoran.store'), [
                    'nasabah_id' => $nasabah->id,
                    'items' => [
                        ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => $weight],
                    ],
                ])
                ->assertRedirect(route('admin.setoran.create'))
                ->assertSessionHasErrors('items.0.berat_kg');
        }

        $this->assertDatabaseCount('transaksi_setoran', 0);
    }

    public function test_admin_cancellation_persists_status_and_shows_it_in_setoran_history(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();

        $this->actingAs($admin)
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => '1.50'],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi = TransaksiSetoran::firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.setoran.show', $transaksi))
            ->post(route('admin.setoran.batalkan', $transaksi), [
                'alasan_pembatalan' => 'Kesalahan input.',
            ])
            ->assertRedirect(route('admin.setoran.show', $transaksi))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transaksi_setoran', [
            'id' => $transaksi->id,
            'status' => 'dibatalkan',
            'alasan_pembatalan' => 'Kesalahan input.',
            'dibatalkan_oleh' => $admin->id,
        ]);
        $this->assertNotNull($transaksi->fresh()->dibatalkan_pada);
        $this->assertDatabaseHas('nasabah', [
            'id' => $nasabah->id,
            'saldo' => '0.00',
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'aksi' => 'transaksi_setoran_dibatalkan',
            'objek_tipe' => 'TransaksiSetoran',
            'objek_id' => $transaksi->id,
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.setoran.show', $transaksi))
            ->post(route('admin.setoran.batalkan', $transaksi), [
                'alasan_pembatalan' => 'Percobaan kedua.',
            ])
            ->assertRedirect(route('admin.setoran.show', $transaksi))
            ->assertSessionHas('error', 'Hanya setoran yang berstatus Berhasil yang dapat dibatalkan.');

        $this->assertDatabaseHas('nasabah', [
            'id' => $nasabah->id,
            'saldo' => '0.00',
        ]);
        $this->assertDatabaseCount('log_aktivitas', 2);

        $this->get(route('admin.setoran.index', ['status' => 'dibatalkan']))
            ->assertOk()
            ->assertSee($transaksi->kode)
            ->assertSee('Dibatalkan')
            ->assertSee('Kesalahan input.');
    }

    public function test_retry_does_not_deduct_saldo_again_if_a_legacy_cancellation_log_exists(): void
    {
        [$admin, $nasabah, $jenisList] = $this->siapkanDataSetoran();
        $nasabah->forceFill(['saldo' => '5000.00'])->save();

        $this->actingAs($admin)
            ->post(route('admin.setoran.store'), [
                'nasabah_id' => $nasabah->id,
                'items' => [
                    ['jenis_sampah_id' => $jenisList[0]->id, 'berat_kg' => '1.50'],
                    ['jenis_sampah_id' => $jenisList[1]->id, 'berat_kg' => ''],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $transaksi = TransaksiSetoran::firstOrFail();
        $nasabah->refresh()->forceFill(['saldo' => '5000.00'])->save();
        LogAktivitas::create([
            'user_id' => $admin->id,
            'aksi' => 'transaksi_setoran_dibatalkan',
            'objek_tipe' => 'TransaksiSetoran',
            'objek_id' => $transaksi->id,
            'keterangan' => [
                'kode' => $transaksi->kode,
                'total_nilai' => '1500.00',
                'alasan' => 'Kesalahan input.',
                'dibatalkan_oleh' => $admin->email,
            ],
        ]);

        $this->actingAs($admin)
            ->from(route('admin.setoran.show', $transaksi))
            ->post(route('admin.setoran.batalkan', $transaksi), [
                'alasan_pembatalan' => 'Kesalahan input.',
            ])
            ->assertRedirect(route('admin.setoran.show', $transaksi))
            ->assertSessionHas('error', 'Pembatalan sebelumnya sudah tercatat, tetapi status transaksi belum berubah. Jangan ulangi pembatalan; saldo perlu diperiksa terlebih dahulu.');

        $this->assertDatabaseHas('transaksi_setoran', [
            'id' => $transaksi->id,
            'status' => 'berhasil',
        ]);
        $this->assertDatabaseHas('nasabah', [
            'id' => $nasabah->id,
            'saldo' => '5000.00',
        ]);
    }

    private function siapkanDataSetoran(): array
    {
        $admin = User::forceCreate([
            'name' => 'Admin Setoran',
            'email' => 'admin-setoran@example.test',
            'password' => 'Password123',
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $user = User::forceCreate([
            'name' => 'Nasabah Setoran',
            'email' => 'nasabah-setoran@example.test',
            'password' => 'Password123',
            'role' => 'nasabah',
            'status' => 'aktif',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ]);
        $nasabah = Nasabah::create([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-7001',
            'telepon' => '08123456789',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);

        $jenisList = [
            JenisSampah::create(['nama' => 'Plastik']),
            JenisSampah::create(['nama' => 'Kertas']),
        ];

        foreach ($jenisList as $jenis) {
            HargaSampah::create([
                'jenis_sampah_id' => $jenis->id,
                'harga_per_kg' => 1000,
                'berlaku_mulai' => now()->toDateString(),
                'dibuat_oleh' => $admin->id,
            ]);
        }

        return [$admin, $nasabah, $jenisList];
    }
}
