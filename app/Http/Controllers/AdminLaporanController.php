<?php

namespace App\Http\Controllers;

use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminLaporanController extends Controller
{
    /**
     * Tampilkan halaman rekap laporan operasional (F-31, F-32).
     */
    public function index(Request $request): View
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $rekap = TransaksiSetoran::getRekapPeriode($startDate, $endDate);
        $rekapJenis = TransaksiSetoran::getRekapPerJenisSampah($startDate, $endDate);
        $rekapNasabah = TransaksiSetoran::getRekapSetoranPerNasabah($startDate, $endDate);

        $cariSetoran = self::kata($request, 'q_setoran');
        $cariPenarikan = self::kata($request, 'q_penarikan');

        $setoranQuery = TransaksiSetoran::with('nasabah.user')
            ->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->whereBetween('tanggal', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()]);
        self::terapkanCari(
            $setoranQuery,
            ['transaksi_setoran.kode'],
            $cariSetoran,
            ['nasabah' => ['nomor_nasabah'], 'nasabah.user' => ['users.name']]
        );
        $setoranList = $setoranQuery->orderBy('tanggal', 'desc')
            ->paginate(10, ['*'], 'setoran_page')
            ->withQueryString();

        $penarikanQuery = PenarikanDana::with('nasabah.user')
            ->where('status', \App\Models\PenarikanDana::STATUS_DICAIRKAN)
            ->whereBetween('dicairkan_pada', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()]);
        self::terapkanCari(
            $penarikanQuery,
            ['penarikan_dana.kode'],
            $cariPenarikan,
            ['nasabah' => ['nomor_nasabah'], 'nasabah.user' => ['users.name']]
        );
        $penarikanList = $penarikanQuery->orderBy('dicairkan_pada', 'desc')
            ->paginate(10, ['*'], 'penarikan_page')
            ->withQueryString();

        return view('admin.laporan.index', compact('rekap', 'rekapJenis', 'rekapNasabah', 'setoranList', 'penarikanList', 'startDate', 'endDate', 'cariSetoran', 'cariPenarikan'));
    }

    /** Ekspor daftar setoran sebagai Office Open XML Excel (F-33). */
    public function exportSetoran(Request $request): Response
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $excel = TransaksiSetoran::exportSetoranExcel($startDate, $endDate);
        $fileName = 'laporan-bank-sampah-setoran-'.now()->format('Ymd-His').'.xlsx';

        return response($excel, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /** Ekspor daftar penarikan dicairkan sebagai Office Open XML Excel (F-33). */
    public function exportPenarikan(Request $request): Response
    {
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $excel = TransaksiSetoran::exportPenarikanExcel($startDate, $endDate);
        $fileName = 'laporan-bank-sampah-penarikan-'.now()->format('Ymd-His').'.xlsx';

        return response($excel, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    /**
     * Halaman cetak ramah browser (PDF via browser print, F-33).
     */
    public function cetak(Request $request): View
    {
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $rekap = TransaksiSetoran::getRekapPeriode($startDate, $endDate);
        $rekapJenis = TransaksiSetoran::getRekapPerJenisSampah($startDate, $endDate);
        $rekapNasabah = TransaksiSetoran::getRekapSetoranPerNasabah($startDate, $endDate);

        $setoranList = TransaksiSetoran::with('nasabah.user')
            ->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->whereBetween('tanggal', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()])
            ->orderBy('tanggal', 'desc')
            ->get();

        $penarikanList = PenarikanDana::with('nasabah.user')
            ->where('status', \App\Models\PenarikanDana::STATUS_DICAIRKAN)
            ->whereBetween('dicairkan_pada', [Carbon::parse($startDate)->startOfDay(), Carbon::parse($endDate)->endOfDay()])
            ->orderBy('dicairkan_pada', 'desc')
            ->get();

        return view('admin.laporan.cetak', compact('rekap', 'rekapJenis', 'rekapNasabah', 'setoranList', 'penarikanList', 'startDate', 'endDate'));
    }
}
