<?php

namespace Tests\Feature;

use App\Http\Controllers\Controller;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CariTabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_pencarian_setoran_admin_mencakup_nama_dan_kode_serta_mengabaikan_karakter_khusus(): void
    {
        [$admin, $ani, $budi] = $this->siapkan();

        $html = $this->actingAs($admin)->get(route('admin.setoran.index', ['q' => 'Ani']))
            ->assertOk()->assertSee('data-cari="server"', false)->getContent();
        $this->assertStringContainsString('STR-ANI-001', $this->isiTabel($html));
        $this->assertStringNotContainsString('STR-BUDI-001', $this->isiTabel($html));

        $html = $this->actingAs($admin)->get(route('admin.setoran.index', ['q' => 'STR-BUDI-001']))
            ->assertOk()->getContent();
        $this->assertStringContainsString('STR-BUDI-001', $this->isiTabel($html));
        $this->assertStringNotContainsString('STR-ANI-001', $this->isiTabel($html));

        // "%" dan "_" dibaca apa adanya (bukan pencocokan semua data); tidak ada yang cocok.
        foreach (['%', '_', "' OR 1=1 --", '%%%'] as $kata) {
            $html = $this->actingAs($admin)->get(route('admin.setoran.index', ['q' => $kata]))
                ->assertOk()->getContent();
            $this->assertStringNotContainsString('STR-ANI-001', $this->isiTabel($html), $kata);
            $this->assertStringNotContainsString('STR-BUDI-001', $this->isiTabel($html), $kata);
        }
    }

    public function test_parameter_q_bukan_teks_diabaikan_tanpa_error(): void
    {
        [$admin] = $this->siapkan();

        foreach (['admin.setoran.index', 'admin.penarikan.index', 'admin.nasabah.index', 'admin.nasabah.pendaftar', 'admin.profile.show'] as $rute) {
            $this->actingAs($admin)->get(route($rute, ['q' => ['x']]))->assertOk();
        }
    }

    public function test_nasabah_hanya_mencari_di_data_miliknya_sendiri(): void
    {
        [, $ani, $budi] = $this->siapkan();

        $html = $this->actingAs($ani->user)->get(route('nasabah.setoran.index', ['q' => 'STR']))
            ->assertOk()->getContent();
        $this->assertStringContainsString('STR-ANI-001', $this->isiTabel($html));
        $this->assertStringNotContainsString('STR-BUDI-001', $this->isiTabel($html));

        $html = $this->actingAs($ani->user)->get(route('nasabah.setoran.index', ['q' => 'STR-BUDI-001']))
            ->assertOk()->getContent();
        $this->assertStringNotContainsString('STR-BUDI-001', $this->isiTabel($html));
    }

    public function test_pola_like_menetralkan_karakter_khusus(): void
    {
        $this->assertSame('%a|%b|_c||d%', Controller::pola('a%b_c|d'));
    }

    public function test_pagination_memakai_tampilan_ringkas(): void
    {
        [$admin, $ani] = $this->siapkan();
        for ($i = 2; $i <= 20; $i++) {
            $this->setoran($ani, sprintf('STR-ANI-%03d', $i));
        }

        $this->actingAs($admin)->get(route('admin.setoran.index'))
            ->assertOk()
            ->assertSee('class="pg"', false)
            ->assertSee('class="pg-list"', false);
    }

    /** Ambil hanya isi tabel (layout juga memuat data JSON untuk ruangan 3D). */
    private function isiTabel(string $html): string
    {
        $mulai = strpos($html, '<div class="tbl"');
        $akhir = strpos($html, '</table>', (int) $mulai);

        return $mulai === false || $akhir === false ? '' : substr($html, $mulai, $akhir - $mulai);
    }

    /** @return array{0: User, 1: Nasabah, 2: Nasabah} */
    private function siapkan(): array
    {
        $admin = User::forceCreate([
            'name' => 'Admin Cari', 'email' => 'admin-cari@example.test', 'password' => 'Password123',
            'role' => 'admin', 'status' => 'aktif', 'must_change_password' => false,
        ]);
        $ani = $this->nasabah('Ani Cari', 'ani-cari@example.test', 'NSB-9001');
        $budi = $this->nasabah('Budi Cari', 'budi-cari@example.test', 'NSB-9002');
        $this->setoran($ani, 'STR-ANI-001');
        $this->setoran($budi, 'STR-BUDI-001');

        return [$admin, $ani, $budi];
    }

    private function nasabah(string $nama, string $email, string $nomor): Nasabah
    {
        $user = User::forceCreate([
            'name' => $nama, 'email' => $email, 'password' => 'Password123',
            'role' => 'nasabah', 'status' => 'aktif', 'email_verified_at' => now(), 'must_change_password' => false,
        ]);

        return Nasabah::create([
            'user_id' => $user->id, 'nomor_nasabah' => $nomor, 'telepon' => '0812'.random_int(10000000, 99999999),
            'kategori' => 'warga', 'blok' => 'A', 'nomor_rumah' => (string) random_int(1, 90),
            'alamat' => 'Blok A, Perumahan Taman Gading',
        ]);
    }

    private function setoran(Nasabah $nasabah, string $kode): TransaksiSetoran
    {
        $admin = User::where('role', 'admin')->first();

        return TransaksiSetoran::create([
            'kode' => $kode, 'nasabah_id' => $nasabah->id, 'admin_id' => $admin->id,
            'tanggal' => now(), 'total_berat' => '1.00', 'total_nilai' => '1000.00',
        ]);
    }

    public function test_kotak_cari_memakai_parameter_q_dan_q_berbentuk_array_tidak_error(): void
    {
        [$admin] = $this->siapkan();

        foreach (['admin.penarikan.index', 'admin.setoran.index', 'admin.nasabah.index', 'admin.profile.show'] as $rute) {
            $this->actingAs($admin)->get(route($rute))->assertOk();
            $this->actingAs($admin)->get(route($rute, ['q' => ['x']]))->assertOk();
        }

        $this->actingAs($admin)->get(route('admin.penarikan.index'))
            ->assertSee('name="q"', false);
    }
}
