<?php

namespace App\Http\Controllers\Nasabah;

use App\Http\Controllers\Controller;
use App\Models\DetailSetoran;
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
        $totalBeratSetoran = $nasabah->transaksiSetoran()
            ->where('status', 'berhasil')
            ->sum('total_berat');

        $totalNilaiSetoran = $nasabah->transaksiSetoran()
            ->where('status', 'berhasil')
            ->sum('total_nilai');

        $jumlahTransaksiSetoran = $nasabah->transaksiSetoran()
            ->where('status', 'berhasil')
            ->count();

        // 5 Setoran terbaru
        $setoranTerbaru = $nasabah->transaksiSetoran()
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get();

        // Penarikan aktif (menunggu atau disetujui)
        $penarikanAktif = $nasabah->penarikanDana()
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->orderBy('diajukan_pada', 'desc')
            ->get();

        $grafikBulan = RingkasGrafik::perBulan($nasabah);

        $rekapJenis = DetailSetoran::select('jenis_sampah.nama', DB::raw('SUM(detail_setoran.berat_kg) as total_berat'))
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', 'berhasil')
            ->where('transaksi_setoran.nasabah_id', $nasabah->id)
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama')
            ->get();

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
