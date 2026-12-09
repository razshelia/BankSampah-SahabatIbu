<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenarikanDanaMetodeTest extends TestCase
{
    use RefreshDatabase;

    private function createNasabah(float $saldo = 100000, string $kategori = 'warga'): User
    {
        $u = new User;
        $u->forceFill([
            'name' => 'Nasabah Test',
            'email' => 'nasabah@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'nasabah',
            'status' => 'aktif',
            'email_verified_at' => now(),
        ])->save();

        $n = new Nasabah;
        $n->forceFill([
            'user_id' => $u->id,
            'nomor_nasabah' => 'NSB-TEST-001',
            'telepon' => '08123456789',
            'kategori' => $kategori,
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
            'saldo' => $saldo,
            'saldo_ditahan' => 0,
        ])->save();

        return $u;
    }

    private function createAdmin(): User
    {
        $u = new User;
        $u->forceFill([
            'name' => 'Admin Bank Sampah',
            'email' => 'admin@example.test',
            'password' => bcrypt('Password123'),
            'role' => 'admin',
            'status' => 'aktif',
            'email_verified_at' => now(),
            'must_change_password' => false,
        ])->save();

        return $u;
    }

    public function test_nasabah_dapat_mengajukan_penarikan_tunai(): void
    {
        $user = $this->createNasabah(100000);

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '25000',
            'metode' => 'tunai',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('penarikan_dana', [
            'nasabah_id' => $user->nasabah->id,
            'nominal' => '25000.00',
            'metode' => 'tunai',
            'nama_bank' => null,
            'nomor_rekening' => null,
            'nama_pemilik' => null,
            'status' => 'menunggu',
        ]);

        $nasabah = $user->nasabah->fresh();
        $this->assertEquals('25000.00', $nasabah->saldo_ditahan);
    }

    public function test_pembatalan_penarikan_menggunakan_dialog_aplikasi_dan_mengembalikan_dana(): void
    {
        $user = $this->createNasabah(100000);
        $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '25000',
            'metode' => 'tunai',
        ]);
        $penarikan = PenarikanDana::firstOrFail();

        $this->get(route('nasabah.penarikan.index'))
            ->assertOk()
            ->assertSee('id="modal-batal-penarikan"', false)
            ->assertSee('bukaModalBatalkanPenarikan(this)', false)
            ->assertDontSee("confirm('Batalkan pengajuan penarikan ini?')", false);

        $this->post(route('nasabah.penarikan.batalkan', $penarikan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(PenarikanDana::STATUS_DIBATALKAN, $penarikan->fresh()->status);
        $this->assertSame('0.00', $user->nasabah->fresh()->saldo_ditahan);
        $this->assertSame('100000.00', $user->nasabah->fresh()->saldo);
    }

    public function test_status_penarikan_menampilkan_catatan_dengan_kelas_teks_terbaca(): void
    {
        $user = $this->createNasabah(100000);
        $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '20000',
            'metode' => 'tunai',
        ]);
        $disetujui = PenarikanDana::firstOrFail();
        $disetujui->forceFill(['status' => PenarikanDana::STATUS_DISETUJUI])->save();

        $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '10000',
            'metode' => 'tunai',
        ]);
        $dicairkan = PenarikanDana::where('id', '!=', $disetujui->id)->firstOrFail();
        $dicairkan->forceFill([
            'status' => PenarikanDana::STATUS_DICAIRKAN,
            'catatan_referensi' => 'Diterima tunai',
        ])->save();

        $this->get(route('nasabah.penarikan.index'))
            ->assertOk()
            ->assertSee('withdrawal-status-note', false)
            ->assertSee('Silakan temui pengurus untuk menerima uang')
            ->assertSee('Referensi: Diterima tunai');
    }

    public function test_pengajuan_melebihi_saldo_tersedia_ditolak_dengan_pemberitahuan(): void
    {
        $user = $this->createNasabah(100000);
        $nasabah = $user->nasabah;
        $nasabah->forceFill(['saldo_ditahan' => 25000])->save();

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '80000',
            'metode' => 'tunai',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Ditolak: saldo tidak mencukupi. Saldo tersedia saat ini Rp 75.000,00.');
        $this->assertDatabaseCount('penarikan_dana', 0);
        $this->assertEquals('100000.00', $nasabah->fresh()->saldo);
        $this->assertEquals('25000.00', $nasabah->fresh()->saldo_ditahan);
    }

    public function test_nominal_penarikan_rejects_exponents_and_values_above_column_limit(): void
    {
        $user = $this->createNasabah(100000);

        foreach (['1e3', '1000000000000'] as $nominal) {
            $this->actingAs($user)
                ->from(route('nasabah.penarikan.index'))
                ->post(route('nasabah.penarikan.store'), [
                    'nominal' => $nominal,
                    'metode' => 'tunai',
                ])
                ->assertRedirect(route('nasabah.penarikan.index'))
                ->assertSessionHasErrors('nominal');
        }

        $this->assertDatabaseCount('penarikan_dana', 0);
        $this->assertSame('0.00', $user->nasabah->fresh()->saldo_ditahan);
    }

    public function test_nasabah_umum_ditolak_jika_penarikan_melebihi_batas_maksimal(): void
    {
        config(['app.bank_sampah.penarikan.batas_maksimal_umum' => 100000]);
        $user = $this->createNasabah(200000, 'umum');

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '150000',
            'metode' => 'tunai',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error', 'Ditolak: batas maksimal penarikan untuk nasabah umum adalah Rp 100.000,00.');
        $this->assertDatabaseCount('penarikan_dana', 0);
        $this->assertEquals('0.00', $user->nasabah->fresh()->saldo_ditahan);

        $this->actingAs($user)->get(route('nasabah.penarikan.index'))
            ->assertOk()
            ->assertSee('Batas maksimal penarikan untuk nasabah umum')
            ->assertSee('Rp 100.000');
    }

    public function test_halaman_admin_dan_nasabah_tidak_memuat_hiasan_3d_sidebar(): void
    {
        $user = $this->createNasabah();

        $this->actingAs($user)
            ->get(route('nasabah.penarikan.index'))
            ->assertOk()
            ->assertSee('id="nominal"', false)
            ->assertDontSee('data-3d-ikut', false)
            ->assertDontSee('three.min.js')
            ->assertDontSee('assets/js/hiasan3d.js', false);

        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.penarikan.index'))
            ->assertOk()
            ->assertDontSee('data-3d-ikut', false)
            ->assertDontSee('three.min.js')
            ->assertDontSee('assets/js/hiasan3d.js', false);
    }

    public function test_nasabah_warga_tidak_dibatasi_batas_penarikan_umum(): void
    {
        config(['app.bank_sampah.penarikan.batas_maksimal_umum' => 100000]);
        $user = $this->createNasabah(200000, 'warga');

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '150000',
            'metode' => 'tunai',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('penarikan_dana', [
            'nasabah_id' => $user->nasabah->id,
            'nominal' => '150000.00',
            'status' => 'menunggu',
        ]);
        $this->assertEquals('150000.00', $user->nasabah->fresh()->saldo_ditahan);
    }

    public function test_nasabah_dapat_mengajukan_penarikan_transfer_dan_log_disamarkan(): void
    {
        $user = $this->createNasabah(100000);

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '50000',
            'metode' => 'transfer',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'nama_pemilik' => 'Nasabah Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $penarikan = PenarikanDana::where('nasabah_id', $user->nasabah->id)->first();
        $this->assertNotNull($penarikan);
        $this->assertSame('transfer', $penarikan->metode);
        $this->assertSame('BCA', $penarikan->nama_bank);
        $this->assertSame('1234567890', $penarikan->nomor_rekening);
        $this->assertSame('Nasabah Test', $penarikan->nama_pemilik);
        $this->assertSame('******7890', $penarikan->nomor_rekening_masked);

        // Rekening tidak disimpan di tabel nasabah (tidak disimpan di profil)
        $nasabah = $user->nasabah->fresh();
        $this->assertArrayNotHasKey('nomor_rekening', $nasabah->getAttributes());

        // Verifikasi log aktivitas tidak menyimpan nomor rekening secara utuh
        $log = LogAktivitas::where('aksi', 'pengajuan_penarikan_dana')
            ->where('objek_id', $penarikan->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertIsArray($log->keterangan);
        $this->assertSame('******7890', $log->keterangan['nomor_rekening']);
        $this->assertStringNotContainsString('1234567890', json_encode($log->keterangan));
    }

    public function test_pengajuan_transfer_wajib_mengisi_bank_rekening_dan_nama_pemilik(): void
    {
        $user = $this->createNasabah(100000);

        $response = $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '50000',
            'metode' => 'transfer',
            // Field transfer kosong
        ]);

        $response->assertSessionHasErrors(['nama_bank', 'nomor_rekening', 'nama_pemilik']);
    }

    public function test_nominal_tidak_menerima_huruf_pecahan_dan_nomor_rekening_harus_angka(): void
    {
        $user = $this->createNasabah(100000);

        $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '50000.50',
            'metode' => 'tunai',
        ])->assertSessionHasErrors('nominal');

        $this->actingAs($user)->post(route('nasabah.penarikan.store'), [
            'nominal' => '50000',
            'metode' => 'transfer',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234ABCD',
            'nama_pemilik' => 'Nasabah Test',
        ])->assertSessionHasErrors('nomor_rekening');
    }

    public function test_admin_melihat_detail_transfer_dan_dapat_mencairkan_dengan_catatan_referensi(): void
    {
        $nasabahUser = $this->createNasabah(100000);
        $adminUser = $this->createAdmin();

        // Nasabah ajukan transfer
        $this->actingAs($nasabahUser)->post(route('nasabah.penarikan.store'), [
            'nominal' => '50000',
            'metode' => 'transfer',
            'nama_bank' => 'Bank Mandiri',
            'nomor_rekening' => '987654321',
            'nama_pemilik' => 'Nasabah Transfer',
        ]);

        $penarikan = PenarikanDana::where('nasabah_id', $nasabahUser->nasabah->id)->firstOrFail();

        // Admin buka halaman index penarikan
        $responseAdmin = $this->actingAs($adminUser)->get(route('admin.penarikan.index'));
        $responseAdmin->assertOk();
        $responseAdmin->assertSee('Bank Mandiri');
        $responseAdmin->assertSee('987654321');
        $responseAdmin->assertSee('Nasabah Transfer');
        $responseAdmin->assertSee('class="btn o sm salin-rekening"', false);
        $responseAdmin->assertSee('class="btn o sm salin-nominal"', false);

        // Admin setujui penarikan
        $setujuiRes = $this->actingAs($adminUser)->post(route('admin.penarikan.setujui', $penarikan));
        if ($setujuiRes->isRedirect()) {
            // check session
        }
        $setujuiRes->assertSessionHas('success');
        $setujuiRes->assertRedirect();
        $penarikan->refresh();
        $this->assertSame(\App\Models\PenarikanDana::STATUS_DISETUJUI, $penarikan->status);

        // Admin cairkan dengan catatan referensi
        $cairkanResponse = $this->actingAs($adminUser)->post(route('admin.penarikan.cairkan', $penarikan), [
            'catatan_referensi' => 'TRF-MBANK-20261123-999',
        ]);

        $cairkanResponse->assertRedirect();
        $cairkanResponse->assertSessionHas('success');

        $penarikan->refresh();
        $this->assertSame(\App\Models\PenarikanDana::STATUS_DICAIRKAN, $penarikan->status);
        $this->assertSame('TRF-MBANK-20261123-999', $penarikan->catatan_referensi);

        // Saldo nasabah terpotong permanen
        $nasabah = $nasabahUser->nasabah->fresh();
        $this->assertEquals('50000.00', $nasabah->saldo);
        $this->assertEquals('0.00', $nasabah->saldo_ditahan);
    }
}
