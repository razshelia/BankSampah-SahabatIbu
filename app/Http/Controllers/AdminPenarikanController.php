<?php

namespace App\Http\Controllers;

use App\Models\PenarikanDana;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AdminPenarikanController extends Controller
{
    /**
     * Tampilkan daftar pengajuan penarikan dana dengan filter status.
     */
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $search = self::kata($request);

        $query = PenarikanDana::with(['nasabah.user', 'pemroses']);

        self::terapkanCari(
            $query,
            ['penarikan_dana.kode', 'penarikan_dana.nama_bank', 'penarikan_dana.nama_pemilik'],
            $search,
            ['nasabah' => ['nomor_nasabah'], 'nasabah.user' => ['users.name']]
        );

        if ($status) {
            $query->where('status', $status);
        }

        $penarikanList = $query->orderBy('diajukan_pada', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.penarikan.index', compact('penarikanList', 'status', 'search'));
    }

    /**
     * Admin menyetujui pengajuan penarikan dana (F-29).
     */
    public function setujui(PenarikanDana $penarikan): RedirectResponse
    {
        try {
            PenarikanDana::setujuiPenarikan($penarikan, Auth::user());
            $pesan = $penarikan->metode === 'transfer'
                ? "Pengajuan {$penarikan->kode} disetujui. Lanjutkan transfer ke rekening tujuan."
                : "Pengajuan {$penarikan->kode} disetujui. Siapkan uang tunai untuk diserahkan kepada nasabah.";
            return back()->with('success', $pesan);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Admin menolak pengajuan penarikan dana dengan alasan wajib (F-29).
     */
    public function tolak(Request $request, PenarikanDana $penarikan): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'max:255'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan penarikan dana wajib diisi.',
        ]);

        try {
            PenarikanDana::tolakPenarikan(
                $penarikan,
                $validated['alasan_penolakan'],
                Auth::user()
            );

            return back()->with('success', "Pengajuan {$penarikan->kode} ditolak. Dana yang ditahan sudah kembali ke saldo nasabah.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Admin konfirmasi pencairan dana tunai / transfer (F-30).
     */
    public function cairkan(Request $request, PenarikanDana $penarikan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_referensi' => ['nullable', 'string', 'max:255'],
        ], [
            'catatan_referensi.string' => 'Catatan referensi harus berupa teks.',
        ]);

        try {
            PenarikanDana::cairkanPenarikan(
                $penarikan,
                Auth::user(),
                $validated['catatan_referensi'] ?? null
            );

            $pesan = $penarikan->metode === 'transfer'
                ? "Transfer untuk pengajuan {$penarikan->kode} sudah dikonfirmasi. Saldo nasabah sudah diperbarui."
                : "Penarikan tunai {$penarikan->kode} sudah dikonfirmasi. Saldo nasabah sudah diperbarui.";

            return back()->with('success', $pesan);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
