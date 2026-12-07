<?php

namespace App\Http\Controllers;

use App\Models\DetailSetoran;
use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $totalNasabahAktif = Nasabah::whereHas('user', fn ($q) => $q->where('status', \App\Models\User::STATUS_AKTIF))->count();
        $totalPendaftarMenunggu = User::where('role', 'nasabah')
            ->where('status', \App\Models\User::STATUS_MENUNGGU)
            ->whereNotNull('email_verified_at')
            ->count();
        $totalPenarikanMenunggu = PenarikanDana::where('status', \App\Models\PenarikanDana::STATUS_MENUNGGU)->count();

        $totalSaldoTersimpan = \App\Models\Nasabah::decimalSum(Nasabah::pluck('saldo'), 2);
        $totalSaldoDitahan = \App\Models\Nasabah::decimalSum(Nasabah::pluck('saldo_ditahan'), 2);

        $setoranSukses = TransaksiSetoran::where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL);
        $totalSetoranSukses = \App\Models\Nasabah::decimalSum((clone $setoranSukses)->pluck('total_nilai'), 2);
        $totalBeratSukses = \App\Models\Nasabah::decimalSum($setoranSukses->pluck('total_berat'), 2);

        // Rekap sampah terkumpul per jenis
        $rekapSampah = DetailSetoran::select(
            'jenis_sampah.nama',
            'jenis_sampah.satuan',
            DB::raw('SUM(detail_setoran.berat_kg) as total_berat'),
            DB::raw('SUM(detail_setoran.subtotal) as total_nilai')
        )
            ->join('transaksi_setoran', 'detail_setoran.transaksi_setoran_id', '=', 'transaksi_setoran.id')
            ->join('jenis_sampah', 'detail_setoran.jenis_sampah_id', '=', 'jenis_sampah.id')
            ->where('transaksi_setoran.status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->groupBy('jenis_sampah.id', 'jenis_sampah.nama', 'jenis_sampah.satuan')
            ->get()
            ->each(function ($row): void {
                $row->total_berat = \App\Models\Nasabah::decimalFixed((string) $row->total_berat, 2);
                $row->total_nilai = \App\Models\Nasabah::decimalFixed((string) $row->total_nilai, 2);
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

        $grafikBulan = TransaksiSetoran::ringkasanPerBulan();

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

    public function profileShow(Request $request): View
    {
        $admin = Auth::user();

        $search = self::kata($request);

        $query = LogAktivitas::with('user')->latest();

        self::terapkanCari(
            $query,
            ['aksi', 'objek_tipe', 'ip_address'],
            $search,
            ['user' => ['users.name']]
        );

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.profile.show', compact('admin', 'logs', 'search'));
    }
}
