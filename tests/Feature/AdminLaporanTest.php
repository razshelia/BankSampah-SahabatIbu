<?php

namespace Tests\Feature;

use App\Models\DetailSetoran;
use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_waste_type_names_are_displayed_in_operational_and_print_reports(): void
    {
        $admin = User::forceCreate([
            'name' => 'Admin Laporan',
            'email' => 'admin-laporan@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'admin',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $user = User::forceCreate([
            'name' => 'Nasabah Laporan',
            'email' => 'nasabah-laporan@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $nasabah = Nasabah::create([
            'user_id' => $user->id,
            'nomor_nasabah' => 'NSB-8101',
            'telepon' => '08123456789',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '1',
            'alamat' => 'Blok A No. 1, Perumahan Taman Gading',
        ]);
        $jenis = JenisSampah::create(['nama' => 'Plastik PET']);
        $transaksi = TransaksiSetoran::create([
            'kode' => 'STR-20261129-8101',
            'nasabah_id' => $nasabah->id,
            'admin_id' => $admin->id,
            'tanggal' => now(),
            'total_berat' => '1.50',
            'total_nilai' => '3000.00',
        ]);
        DetailSetoran::create([
            'transaksi_setoran_id' => $transaksi->id,
            'jenis_sampah_id' => $jenis->id,
            'berat_kg' => '1.50',
            'harga_per_kg' => '2000.00',
            'subtotal' => '3000.00',
        ]);

        $transaksiTambahan = TransaksiSetoran::create([
            'kode' => 'STR-20261129-8102',
            'nasabah_id' => $nasabah->id,
            'admin_id' => $admin->id,
            'tanggal' => now(),
            'total_berat' => '2.50',
            'total_nilai' => '5000.00',
        ]);
        DetailSetoran::create([
            'transaksi_setoran_id' => $transaksiTambahan->id,
            'jenis_sampah_id' => $jenis->id,
            'berat_kg' => '2.50',
            'harga_per_kg' => '2000.00',
            'subtotal' => '5000.00',
        ]);

        $userLain = User::forceCreate([
            'name' => 'Nasabah Kedua',
            'email' => 'nasabah-kedua-laporan@example.test',
            'password' => Hash::make('Password123'),
            'role' => 'nasabah',
            'status' => 'aktif',
            'must_change_password' => false,
        ]);
        $nasabahLain = Nasabah::create([
            'user_id' => $userLain->id,
            'nomor_nasabah' => 'NSB-8102',
            'telepon' => '08123456780',
            'kategori' => 'warga',
            'blok' => 'A',
            'nomor_rumah' => '2',
            'alamat' => 'Blok A No. 2, Perumahan Taman Gading',
        ]);
        TransaksiSetoran::create([
            'kode' => 'STR-20261129-8103',
            'nasabah_id' => $nasabahLain->id,
            'admin_id' => $admin->id,
            'tanggal' => now(),
            'total_berat' => '0.75',
            'total_nilai' => '1000.00',
        ]);

        $dibatalkan = TransaksiSetoran::create([
            'kode' => 'STR-20261129-8104',
            'nasabah_id' => $nasabah->id,
            'admin_id' => $admin->id,
            'tanggal' => now(),
            'total_berat' => '50.00',
            'total_nilai' => '100000.00',
        ]);
        $dibatalkan->forceFill(['status' => 'dibatalkan'])->save();
        PenarikanDana::forceCreate([
            'kode' => 'PNR-20261129-8101',
            'nasabah_id' => $nasabah->id,
            'nominal' => '2500.00',
            'metode' => 'tunai',
            'status' => PenarikanDana::STATUS_DICAIRKAN,
            'diajukan_pada' => now()->subDay(),
            'dicairkan_pada' => now(),
            'catatan_referensi' => 'Bukti #123',
        ]);

        $laporanResponse = $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Plastik PET')
            ->assertSee('Nasabah Laporan')
            ->assertSee('Nasabah Kedua')
            ->assertSee('4,00 kg')
            ->assertSee('Rp 8.000')
            ->assertSee('id="cari-rekap-jenis"', false)
            ->assertSee('id="cari-rekap-nasabah"', false)
            ->assertSee('Unduh Excel setoran (.xls)')
            ->assertSee('Unduh Excel penarikan (.xls)')
            ->assertDontSee('STR-20261129-8104');
        $laporanHtml = $laporanResponse->getContent();
        $this->assertSame(2, substr_count($laporanHtml, 'class="i cari-icon-laporan blade-search-icon"'));
        $this->assertSame(2, substr_count($laporanHtml, 'data-cari="manual"'));
        preg_match_all('/<form class="cari-tabel cari-lokal" role="search" data-laporan-cari>(.*?)<\/form>/s', $laporanHtml, $searchForms);
        $this->assertCount(2, $searchForms[1]);
        foreach ($searchForms[1] as $searchForm) {
            $this->assertStringContainsString('type="submit">Cari</button>', $searchForm);
        }

        $this->actingAs($admin)
            ->get(route('admin.laporan.cetak'))
            ->assertOk()
            ->assertSee('Plastik PET')
            ->assertSee('Nasabah Laporan')
            ->assertSee('Nasabah Kedua')
            ->assertSee('4,00 kg')
            ->assertSee('Rp 8.000')
            ->assertDontSee('STR-20261129-8104');

        $excelSetoranResponse = $this->actingAs($admin)
            ->get(route('admin.laporan.export.setoran'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8');
        $this->assertMatchesRegularExpression(
            '/attachment; filename="laporan-bank-sampah-setoran-\d{8}-\d{6}\.xls"/',
            $excelSetoranResponse->headers->get('Content-Disposition')
        );
        $excelSetoran = $excelSetoranResponse
            ->getContent();
        $this->assertNotFalse(simplexml_load_string($excelSetoran));
        $this->assertStringContainsString('<Data ss:Type="Number">1.50</Data>', $excelSetoran);
        $this->assertStringContainsString('<Data ss:Type="Number">3000.00</Data>', $excelSetoran);
        $this->assertStringContainsString('ss:Format="&quot;Rp&quot; #,##0.00"', $excelSetoran);
        $this->assertStringContainsString('ss:Format="#,##0.00"', $excelSetoran);

        $excelPenarikanResponse = $this->actingAs($admin)
            ->get(route('admin.laporan.export.penarikan'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8');
        $this->assertMatchesRegularExpression(
            '/attachment; filename="laporan-bank-sampah-penarikan-\d{8}-\d{6}\.xls"/',
            $excelPenarikanResponse->headers->get('Content-Disposition')
        );
        $excelPenarikan = $excelPenarikanResponse->getContent();
        $this->assertNotFalse(simplexml_load_string($excelPenarikan));
        $this->assertStringContainsString('<Data ss:Type="Number">2500.00</Data>', $excelPenarikan);
        $this->assertStringContainsString('Bukti #123', $excelPenarikan);
    }
}
