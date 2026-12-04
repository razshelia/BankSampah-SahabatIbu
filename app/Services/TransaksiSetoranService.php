<?php

namespace App\Services;

use App\Enums\StatusNasabah;
use App\Enums\StatusSetoran;
use App\Models\DetailSetoran;
use App\Models\JenisSampah;
use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use App\Models\User;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransaksiSetoranService
{
    /**
     * Generate kode setoran unik. Format: STR-YYYYMMDD-XXXX.
     */
    public static function generateKode(): string
    {
        $datePrefix = 'STR-'.now()->format('Ymd').'-';
        $countToday = TransaksiSetoran::where('kode', 'like', $datePrefix.'%')->count() + 1;

        do {
            $kode = $datePrefix.sprintf('%04d', $countToday);
            $exists = TransaksiSetoran::where('kode', $kode)->exists();
            if ($exists) {
                $countToday++;
            }
        } while ($exists);

        return $kode;
    }

    /**
     * Simpan transaksi setoran sampah baru (F-16, F-17, F-18, F-19).
     *
     * @param  array  $items  Array of ['jenis_sampah_id' => int, 'berat_kg' => string|int]
     */
    public function simpanSetoran(int $nasabahId, array $items, User $admin): TransaksiSetoran
    {
        $items = array_filter($items, static function ($item) {
            if (! is_array($item) || ! array_key_exists('berat_kg', $item)) {
                return true;
            }

            $berat = $item['berat_kg'];

            return $berat !== null && (! is_string($berat) || trim($berat) !== '');
        });

        if (empty($items)) {
            throw new RuntimeException('Pilih setidaknya satu jenis sampah untuk dicatat.');
        }

        return DB::transaction(function () use ($nasabahId, $items, $admin) {
            // Lock record nasabah untuk integritas saldo
            $nasabah = Nasabah::with('user')->where('id', $nasabahId)->lockForUpdate()->firstOrFail();

            if ($nasabah->user->status !== StatusNasabah::Aktif) {
                throw new RuntimeException('Setoran hanya dapat dicatat untuk nasabah aktif.');
            }

            $totalBerat = '0';
            $totalNilai = '0';
            $detailList = [];

            foreach ($items as $item) {
                $jenisId = (int) $item['jenis_sampah_id'];
                $berat = $item['berat_kg'];
                if (! is_string($berat) && ! is_int($berat)) {
                    throw new RuntimeException('Berat sampah harus berupa angka desimal yang valid.');
                }
                if (! Decimal::fits($berat, '99999999.99', 2) || bccomp((string) $berat, '0', 2) <= 0) {
                    throw new RuntimeException('Berat sampah harus lebih dari 0.');
                }

                $beratFormatted = Decimal::fixed($berat, 2);

                $jenisSampah = JenisSampah::findOrFail($jenisId);
                if (! $jenisSampah->aktif) {
                    throw new RuntimeException("Jenis sampah {$jenisSampah->nama} tidak aktif.");
                }

                // Ambil harga yang berlaku saat ini (BR-03)
                $hargaBerlaku = $jenisSampah->hargaBerlaku();
                if (! $hargaBerlaku) {
                    throw new RuntimeException("Harga untuk {$jenisSampah->nama} belum tersedia. Tetapkan harga sebelum mencatat setoran.");
                }

                $hargaPerKg = (string) $hargaBerlaku->harga_per_kg;
                $subtotal = Decimal::round(bcmul($beratFormatted, $hargaPerKg, 4), 2);

                $totalBerat = bcadd($totalBerat, $beratFormatted, 2);
                $totalNilai = bcadd($totalNilai, $subtotal, 2);
                if (bccomp($totalBerat, '99999999.99', 2) > 0 || bccomp($totalNilai, '999999999999.99', 2) > 0) {
                    throw new RuntimeException('Total berat atau nilai setoran melebihi batas maksimum yang dapat disimpan.');
                }

                $detailList[] = [
                    'jenis_sampah_id' => $jenisId,
                    'berat_kg' => $beratFormatted,
                    'harga_per_kg' => $hargaPerKg,
                    'subtotal' => $subtotal,
                ];
            }

            $transaksi = TransaksiSetoran::forceCreate([
                'kode' => self::generateKode(),
                'nasabah_id' => $nasabah->id,
                'admin_id' => $admin->id,
                'tanggal' => now(),
                'total_berat' => $totalBerat,
                'total_nilai' => $totalNilai,
                'status' => StatusSetoran::Berhasil,
            ]);

            foreach ($detailList as $detail) {
                DetailSetoran::create(array_merge($detail, [
                    'transaksi_setoran_id' => $transaksi->id,
                ]));
            }

            // Tambah saldo nasabah secara atomik (BR-06)
            $nasabah->saldo = bcadd((string) $nasabah->saldo, $totalNilai, 2);
            $nasabah->save();

            LogAktivitasService::catat(
                aksi: 'transaksi_setoran_berhasil',
                objekTipe: 'TransaksiSetoran',
                objekId: $transaksi->id,
                keterangan: [
                    'kode' => $transaksi->kode,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'total_nilai' => $totalNilai,
                    'total_berat' => $totalBerat,
                ],
                user: $admin
            );

            return $transaksi;
        });
    }

    /**
     * Batalkan transaksi setoran oleh Admin (BR-10, BR-17, F-20).
     */
    public function batalkanSetoran(TransaksiSetoran $transaksi, string $alasan, User $admin): void
    {
        if (empty(trim($alasan))) {
            throw new RuntimeException('Isi alasan pembatalan setoran.');
        }

        DB::transaction(function () use ($transaksi, $alasan, $admin) {
            $transaksi = TransaksiSetoran::whereKey($transaksi->id)->lockForUpdate()->firstOrFail();

            if ($transaksi->status !== StatusSetoran::Berhasil) {
                throw new RuntimeException('Hanya setoran yang berstatus Berhasil yang dapat dibatalkan.');
            }

            $pernahDicatatBatal = LogAktivitas::where('aksi', 'transaksi_setoran_dibatalkan')
                ->where('objek_tipe', 'TransaksiSetoran')
                ->where('objek_id', $transaksi->id)
                ->exists();

            if ($pernahDicatatBatal) {
                throw new RuntimeException('Pembatalan sebelumnya sudah tercatat, tetapi status transaksi belum berubah. Jangan ulangi pembatalan; saldo perlu diperiksa terlebih dahulu.');
            }

            $nasabah = Nasabah::where('id', $transaksi->nasabah_id)->lockForUpdate()->firstOrFail();

            // Aturan BR-17: Pembatalan setoran ditolak jika saldo tersedia < total nilai transaksi
            $saldoTersedia = bcsub((string) $nasabah->saldo, (string) $nasabah->saldo_ditahan, 2);
            if (bccomp($saldoTersedia, (string) $transaksi->total_nilai, 2) < 0) {
                throw new RuntimeException('Setoran tidak dapat dibatalkan karena saldo tersedia (Rp '.Decimal::format($saldoTersedia, 2, ',', '.').') kurang dari nilai setoran (Rp '.Decimal::format($transaksi->total_nilai, 2, ',', '.').').');
            }

            // Kurangi saldo nasabah
            $nasabah->saldo = bcsub((string) $nasabah->saldo, (string) $transaksi->total_nilai, 2);
            $nasabah->save();

            $transaksi->forceFill([
                'status' => StatusSetoran::Dibatalkan,
                'alasan_pembatalan' => $alasan,
                'dibatalkan_oleh' => $admin->id,
                'dibatalkan_pada' => now(),
            ])->save();

            LogAktivitasService::catat(
                aksi: 'transaksi_setoran_dibatalkan',
                objekTipe: 'TransaksiSetoran',
                objekId: $transaksi->id,
                keterangan: [
                    'kode' => $transaksi->kode,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'total_nilai' => (string) $transaksi->total_nilai,
                    'alasan' => $alasan,
                    'dibatalkan_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }
}
