<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusNasabah;
use App\Enums\StatusPenarikan;
use App\Enums\StatusSetoran;
use App\Http\Controllers\Controller;
use App\Models\DetailSetoran;
use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use App\Support\Decimal;
use App\Support\RingkasGrafik;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard statistik dan metrik Admin (F-24).
     */
    public function index(): View
    {
        $totalNasabahAktif = Nasabah::whereHas('user', fn ($q) => $q->where('status', StatusNasabah::Aktif->value))->count();
        $totalPendaftarMenunggu = User::where('role', 'nasabah')->where('status', StatusNasabah::Menunggu->value)->count();
        $totalPenarikanMenunggu = PenarikanDana::where('status', StatusPenarikan::Menunggu->value)->count();

        $totalSaldoTersimpan = Decimal::sum(Nasabah::pluck('saldo'), 2);
        $totalSaldoDitahan = Decimal::sum(Nasabah::pluck('saldo_ditahan'), 2);

        $setoranSukses = TransaksiSetoran::where('status', StatusSetoran::Berhasil->value);
        $totalSetoranSukses = Decimal::sum((clone $setoranSukses)->pluck('total_nilai'), 2);
        $totalBeratSukses = Decimal::sum($setoranSukses->pluck('total_berat'), 2);

        // Rekap sampah terkumpul per jenis
        $rekapSampah = DetailSetoran::select(
            'jenis_sampah.nama',
            'jenis_sampah.satuan',
            DB::raw('SUM(detail_setoran.berat_kg) as total_berat'),
            DB::raw('SUM(detail_setoran.subtotal) as total_nilai')
        )
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', StatusSetoran::Berhasil->value)
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama', 'jenis_sampah.satuan')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = Decimal::fixed((string) $row->total_berat, 2);
                $row->total_nilai = Decimal::fixed((string) $row->total_nilai, 2);
            });

        // 5 Setoran terbaru
        $setoranTerbaru = TransaksiSetoran::with(['nasabah.user', 'admin'])
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get();

        // 5 Penarikan terbaru
        $penarikanTerbaru = PenarikanDana::with(['nasabah.user'])
            ->orderBy('diajukan_pada', 'desc')
            ->take(5)
            ->get();

        $grafikBulan = RingkasGrafik::perBulan();

        $statusPenarikan = PenarikanDana::select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')->pluck('jumlah', 'status')->map(fn ($n) => (int) $n)->all();

        return view('admin.dashboard', compact(
            'grafikBulan',
            'statusPenarikan',
            'totalNasabahAktif',
            'totalPendaftarMenunggu',
            'totalPenarikanMenunggu',
            'totalSaldoTersimpan',
            'totalSaldoDitahan',
            'totalSetoranSukses',
            'totalBeratSukses',
            'rekapSampah',
            'setoranTerbaru',
            'penarikanTerbaru'
        ));
    }
}
