<?php

namespace App\Http\Controllers\Nasabah;

use App\Enums\StatusPenarikan;
use App\Enums\StatusSetoran;
use App\Http\Controllers\Controller;
use App\Models\DetailSetoran;
use App\Support\Decimal;
use App\Support\RingkasGrafik;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NasabahDashboardController extends Controller
{
    /**
     * Dashboard Nasabah (F-22).
     */
    public function index(): View
    {
        $user = Auth::user();
        $nasabah = $user->nasabah;

        // Metrik setoran nasabah
        $transaksiBerhasil = $nasabah->transaksiSetoran()
            ->where('status', StatusSetoran::Berhasil->value)
            ->get(['total_berat', 'total_nilai']);
        $totalBeratSetoran = Decimal::sum($transaksiBerhasil->pluck('total_berat'), 2);
        $totalNilaiSetoran = Decimal::sum($transaksiBerhasil->pluck('total_nilai'), 2);

        $jumlahTransaksiSetoran = $nasabah->transaksiSetoran()
            ->where('status', StatusSetoran::Berhasil->value)
            ->count();

        // 5 Setoran terbaru
        $setoranTerbaru = $nasabah->transaksiSetoran()
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get();

        // Penarikan aktif (menunggu atau disetujui)
        $penarikanAktif = $nasabah->penarikanDana()
            ->whereIn('status', [StatusPenarikan::Menunggu->value, StatusPenarikan::Disetujui->value])
            ->orderBy('diajukan_pada', 'desc')
            ->get();

        $grafikBulan = RingkasGrafik::perBulan($nasabah);

        $rekapJenis = DetailSetoran::select('jenis_sampah.nama', DB::raw('SUM(detail_setoran.berat_kg) as total_berat'))
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', StatusSetoran::Berhasil->value)
            ->where('transaksi_setoran.nasabah_id', $nasabah->id)
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama')
            ->get()
            ->each(fn ($row) => $row->total_berat = Decimal::fixed((string) $row->total_berat, 2));

        return view('nasabah.dashboard', compact(
            'grafikBulan',
            'rekapJenis',
            'user',
            'nasabah',
            'totalBeratSetoran',
            'totalNilaiSetoran',
            'jumlahTransaksiSetoran',
            'setoranTerbaru',
            'penarikanAktif'
        ));
    }
}
