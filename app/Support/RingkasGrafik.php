<?php

namespace App\Support;

use App\Models\JenisSampah;
use App\Models\Nasabah;
use App\Models\TransaksiSetoran;
use Carbon\Carbon;

/**
 * Data ringkas untuk grafik dashboard. Pengelompokan dilakukan di PHP supaya sama
 * di MySQL maupun SQLite (tanpa fungsi tanggal khusus database).
 */
class RingkasGrafik
{
    private const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /**
     * Setoran berhasil per bulan untuk $jumlah bulan terakhir (termasuk bulan ini).
     *
     * @return list<array{label: string, berat: float, nilai: float, jumlah: int}>
     */
    public static function perBulan(?Nasabah $nasabah = null, int $jumlah = 6): array
    {
        $jumlah = max(1, min(12, $jumlah));
        $awal = now()->startOfMonth()->subMonths($jumlah - 1);

        $baris = TransaksiSetoran::query()
            ->where('status', 'berhasil')
            ->where('tanggal', '>=', $awal)
            ->when($nasabah, fn ($q) => $q->where('nasabah_id', $nasabah->id))
            ->get(['tanggal', 'total_berat', 'total_nilai']);

        $hasil = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $m = $awal->copy()->addMonths($i);
            $hasil[$m->format('Y-m')] = [
                'label' => self::BULAN[(int) $m->format('n')],
                'berat' => 0.0, 'nilai' => 0.0, 'jumlah' => 0,
            ];
        }

        foreach ($baris as $b) {
            $kunci = Carbon::parse($b->tanggal)->format('Y-m');
            if (isset($hasil[$kunci])) {
                $hasil[$kunci]['berat'] += (float) $b->total_berat;
                $hasil[$kunci]['nilai'] += (float) $b->total_nilai;
                $hasil[$kunci]['jumlah']++;
            }
        }

        return array_values($hasil);
    }

    /**
     * Pergerakan harga sebuah jenis sampah: sampai 6 harga terakhir yang sudah berlaku
     * (lama ke baru) dan selisih terhadap harga sebelumnya. Relasi `harga` harus sudah dimuat.
     *
     * @return array{titik: list<float>, selisih: float|null}
     */
    public static function trenHarga(JenisSampah $jenis): array
    {
        $berlaku = $jenis->harga
            ->filter(fn ($h) => $h->berlaku_mulai->lte(now()->endOfDay()))
            ->sortBy('berlaku_mulai')->values()->take(-6);

        $selisih = $berlaku->count() >= 2
            ? (float) $berlaku->last()->harga_per_kg - (float) $berlaku->get($berlaku->count() - 2)->harga_per_kg
            : null;

        return ['titik' => $berlaku->map(fn ($h) => (float) $h->harga_per_kg)->all(), 'selisih' => $selisih];
    }
}
