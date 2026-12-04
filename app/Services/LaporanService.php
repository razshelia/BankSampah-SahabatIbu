<?php

namespace App\Services;

use App\Enums\StatusPenarikan;
use App\Enums\StatusSetoran;
use App\Models\DetailSetoran;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Support\Decimal;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    /**
     * Dapatkan rekapitulasi ringkasan periode.
     */
    public function getRekapPeriode(?string $startDate = null, ?string $endDate = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        $setoran = TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)
            ->whereBetween('tanggal', [$start, $end]);
        $totalSetoran = Decimal::sum((clone $setoran)->pluck('total_nilai'), 2);

        $totalBerat = Decimal::sum((clone $setoran)->pluck('total_berat'), 2);

        $jumlahTransaksiSetoran = TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)
            ->whereBetween('tanggal', [$start, $end])
            ->count();

        $penarikanDicairkan = PenarikanDana::where('status', StatusPenarikan::Dicairkan->value)
            ->whereBetween('dicairkan_pada', [$start, $end]);
        $totalPenarikanDicairkan = Decimal::sum($penarikanDicairkan->pluck('nominal'), 2);

        $jumlahPenarikanDicairkan = PenarikanDana::where('status', StatusPenarikan::Dicairkan->value)
            ->whereBetween('dicairkan_pada', [$start, $end])
            ->count();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_setoran' => $totalSetoran,
            'total_berat' => $totalBerat,
            'jumlah_setoran' => $jumlahTransaksiSetoran,
            'total_penarikan' => $totalPenarikanDicairkan,
            'jumlah_penarikan' => $jumlahPenarikanDicairkan,
            'saldo_bersih' => bcsub((string) $totalSetoran, (string) $totalPenarikanDicairkan, 2),
        ];
    }

    /**
     * Dapatkan rekap per jenis sampah.
     */
    public function getRekapPerJenisSampah(?string $startDate = null, ?string $endDate = null): Collection
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        return DetailSetoran::select(
            'jenis_sampah.nama as jenis_nama',
            'jenis_sampah.satuan as jenis_satuan',
            DB::raw('SUM(detail_setoran.berat_kg) as total_berat'),
            DB::raw('SUM(detail_setoran.subtotal) as total_nilai')
        )
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', StatusSetoran::Berhasil->value)
            ->whereBetween('transaksi_setoran.tanggal', [$start, $end])
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama', 'jenis_sampah.satuan')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = Decimal::fixed((string) $row->total_berat, 2);
                $row->total_nilai = Decimal::fixed((string) $row->total_nilai, 2);
            });
    }

    /**
     * Dapatkan rekapitulasi setoran per nasabah.
     */
    public function getRekapSetoranPerNasabah(?string $startDate = null, ?string $endDate = null): Collection
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        return DB::table('transaksi_setoran')
            ->join('nasabah', 'nasabah.id', '=', 'transaksi_setoran.nasabah_id')
            ->join('users', 'users.id', '=', 'nasabah.user_id')
            ->where('transaksi_setoran.status', StatusSetoran::Berhasil->value)
            ->whereBetween('transaksi_setoran.tanggal', [$start, $end])
            ->select(
                'nasabah.id as nasabah_id',
                'nasabah.nomor_nasabah',
                'users.name as nama_nasabah',
                DB::raw('COUNT(transaksi_setoran.id) as jumlah_setoran'),
                DB::raw('SUM(transaksi_setoran.total_berat) as total_berat'),
                DB::raw('SUM(transaksi_setoran.total_nilai) as total_nilai')
            )
            ->groupBy('nasabah.id', 'nasabah.nomor_nasabah', 'users.name')
            ->orderBy('users.name')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = Decimal::fixed((string) $row->total_berat, 2);
                $row->total_nilai = Decimal::fixed((string) $row->total_nilai, 2);
            });
    }

    /**
     * Dapatkan daftar transaksi setoran untuk diekspor ke CSV (F-33).
     */
    public function exportSetoranCsv(?string $startDate = null, ?string $endDate = null): string
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        $transaksi = TransaksiSetoran::with('nasabah.user')
            ->where('status', StatusSetoran::Berhasil->value)
            ->whereBetween('tanggal', [$start, $end])
            ->orderBy('tanggal', 'desc')
            ->get();

        $output = fopen('php://temp', 'r+');

        fwrite($output, "\xEF\xBB\xBFsep=;\r\n");
        fputcsv($output, ['Nomor Nasabah', 'Nama Nasabah', 'Kode Transaksi', 'Tanggal', 'Total Nilai (Rp)'], ';');

        foreach ($transaksi as $t) {
            $nomorNasabah = self::sanitizeCsvFormula($t->nasabah->nomor_nasabah);
            $namaNasabah = self::sanitizeCsvFormula($t->nasabah->user->name);
            $kode = self::sanitizeCsvFormula($t->kode);
            $tanggal = Carbon::parse($t->tanggal)->format('d/m/Y H:i');
            $nilai = Decimal::format($t->total_nilai, 2, ',', '');

            fputcsv($output, [$nomorNasabah, $namaNasabah, $kode, $tanggal, $nilai], ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv ?: '';
    }

    /**
     * Dapatkan daftar penarikan dana dicairkan untuk diekspor ke CSV (F-33).
     */
    public function exportPenarikanCsv(?string $startDate = null, ?string $endDate = null): string
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        $penarikan = PenarikanDana::with('nasabah.user')
            ->where('status', StatusPenarikan::Dicairkan->value)
            ->whereBetween('dicairkan_pada', [$start, $end])
            ->orderBy('dicairkan_pada', 'desc')
            ->get();

        $output = fopen('php://temp', 'r+');

        fwrite($output, "\xEF\xBB\xBFsep=;\r\n");
        fputcsv($output, ['Nomor Nasabah', 'Nama Nasabah', 'Kode Penarikan', 'Tanggal Dicairkan', 'Metode', 'Nominal (Rp)', 'Catatan Referensi'], ';');

        foreach ($penarikan as $p) {
            $nomorNasabah = self::sanitizeCsvFormula($p->nasabah->nomor_nasabah);
            $namaNasabah = self::sanitizeCsvFormula($p->nasabah->user->name);
            $kode = self::sanitizeCsvFormula($p->kode);
            $tanggal = Carbon::parse($p->dicairkan_pada)->format('d/m/Y H:i');
            $metode = ucfirst($p->metode ?? 'Tunai');
            $nominal = Decimal::format($p->nominal, 2, ',', '');
            $catatan = self::sanitizeCsvFormula($p->catatan_referensi ?? '-');

            fputcsv($output, [$nomorNasabah, $namaNasabah, $kode, $tanggal, $metode, $nominal, $catatan], ';');
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv ?: '';
    }

    /**
     * Menetralkan karakter formula berisiko (=, +, -, @) untuk mencegah CSV injection.
     */
    public static function sanitizeCsvFormula(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $dangerousChars = ['=', '+', '-', '@', "\t", "\r"];
        if (in_array($value[0], $dangerousChars, true)) {
            return "'" . $value;
        }

        return $value;
    }
}
