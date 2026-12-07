<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Nasabah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AdminNasabahController extends Controller
{
    /**
     * Tampilkan daftar nasabah dengan pencarian & filter status (F-08).
     */
    public function index(Request $request): View
    {
        $search = self::kata($request);
        $status = $request->query('status');

        $query = Nasabah::with('user');

        self::terapkanCari(
            $query,
            ['nomor_nasabah', 'telepon', 'alamat'],
            $search,
            ['user' => ['users.name', 'users.email']]
        );

        if ($status) {
            $query->whereHas('user', fn ($uq) => $uq->where('status', $status));
        }

        $nasabahList = $query->latest()->paginate(15)->withQueryString();
        $jmlMenunggu = User::where('role', 'nasabah')
            ->where('status', \App\Models\User::STATUS_MENUNGGU)
            ->whereNotNull('email_verified_at')
            ->count();

        return view('admin.nasabah.index', compact('nasabahList', 'search', 'status', 'jmlMenunggu'));
    }

    /**
     * Tampilkan daftar pendaftar yang menunggu verifikasi (F-38).
     */
    public function pendaftar(Request $request): View
    {
        $search = self::kata($request);

        $query = User::with('nasabah')
            ->where('role', 'nasabah')
            ->whereNotNull('email_verified_at');

        self::terapkanCari(
            $query,
            ['users.name', 'users.email'],
            $search,
            ['nasabah' => ['nomor_nasabah', 'telepon', 'alamat']]
        );

        $pendaftarList = $query->latest()->paginate(15)->withQueryString();

        $belumVerifikasiQuery = User::with('nasabah')
            ->where('role', 'nasabah')
            ->where('status', User::STATUS_MENUNGGU)
            ->whereNull('email_verified_at');

        self::terapkanCari(
            $belumVerifikasiQuery,
            ['users.name', 'users.email'],
            $search,
            ['nasabah' => ['nomor_nasabah', 'telepon', 'alamat']]
        );

        $belumVerifikasiEmailList = $belumVerifikasiQuery->latest()->get();

        return view('admin.nasabah.pendaftar', compact('pendaftarList', 'belumVerifikasiEmailList', 'search'));
    }

    /**
     * Proses verifikasi pendaftar nasabah (F-38).
     */
    public function verifikasi(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'aksi' => ['required', 'in:setujui,tolak'],
            'alasan' => ['nullable', 'string', 'max:255', 'required_if:aksi,tolak'],
        ], [
            'aksi.required' => 'Pilih tindakan verifikasi.',
            'aksi.in' => 'Tindakan verifikasi tidak valid.',
            'alasan.required_if' => 'Isi catatan sebelum menolak pendaftaran.',
        ]);
        $setujui = $validated['aksi'] === 'setujui';
        $alasan = $validated['alasan'] ?? null;

        try {
            User::verifikasiPendaftar($user, $setujui, $alasan, Auth::user());
            $pesan = $setujui ? "Pendaftaran {$user->name} disetujui. Akunnya sekarang aktif." : "Pendaftaran {$user->name} belum disetujui.";
            return back()->with('success', $pesan);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function setujuiUlang(User $user): RedirectResponse
    {
        try {
            User::setujuiUlangPendaftar($user, Auth::user());

            return back()->with('success', "Pendaftaran {$user->name} disetujui ulang. Akunnya sekarang aktif.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function tandaiEmailTerverifikasi(User $user): RedirectResponse
    {
        try {
            User::tandaiEmailTerverifikasi($user, Auth::user());

            return back()->with('success', "Email {$user->name} ditandai terverifikasi. Pendaftaran sekarang siap disetujui.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tampilkan formulir tambah nasabah langsung oleh Admin (F-07).
     */
    public function create(): View
    {
        return view('admin.nasabah.create');
    }

    /**
     * Simpan nasabah baru yang ditambahkan langsung oleh Admin (F-07).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...Nasabah::aturanAlamat(),
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ], [
            ...Nasabah::pesanAlamat(),
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'telepon.regex' => 'Nomor telepon hanya boleh memuat angka dan tanda +.',
            'password.regex' => 'Kata sandi harus minimal 8 karakter dan memuat huruf serta angka.',
        ]);

        try {
            $user = User::tambahNasabahLangsung($validated, Auth::user());
            return redirect()->route('admin.nasabah.index')->with('success', "Akun nasabah {$user->name} sudah dibuat dan aktif.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Tampilkan formulir ubah data nasabah (F-09).
     */
    public function edit(Nasabah $nasabah): View
    {
        return view('admin.nasabah.edit', compact('nasabah'));
    }

    /**
     * Perbarui data nasabah (F-09).
     */
    public function update(Request $request, Nasabah $nasabah): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            ...Nasabah::aturanAlamat(),
        ], [
            ...Nasabah::pesanAlamat(),
            'name.required' => 'Nama lengkap wajib diisi.',
            'telepon.regex' => 'Nomor telepon hanya boleh memuat angka dan tanda +.',
        ]);

        $alamatLama = $nasabah->only(['kategori', 'blok', 'nomor_rumah', 'alamat']);
        $alamatBaru = Nasabah::normalisasiAlamat($validated);

        $nasabah->user->update(['name' => $validated['name']]);
        $nasabah->update(['telepon' => $validated['telepon'], ...$alamatBaru]);

        LogAktivitas::catat(
            aksi: 'admin_ubah_nasabah',
            objekTipe: 'Nasabah',
            objekId: $nasabah->id,
            // Teks alamat tidak ditulis ke log agar tidak tersisa setelah anonimisasi (BR-18).
            keterangan: [
                'nomor_nasabah' => $nasabah->nomor_nasabah,
                'kategori_lama' => $alamatLama['kategori'],
                'kategori_baru' => $alamatBaru['kategori'],
                'alamat_berubah' => $alamatLama['alamat'] !== $alamatBaru['alamat'],
            ],
            user: Auth::user()
        );

        return redirect()->route('admin.nasabah.index')->with('success', "Data nasabah {$nasabah->user->name} sudah diperbarui.");
    }

    /**
     * Aktifkan atau nonaktifkan nasabah (F-10).
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        try {
            User::toggleStatusAktif($user, Auth::user());
            $statusText = $user->fresh()->status === \App\Models\User::STATUS_AKTIF ? 'diaktifkan' : 'dinonaktifkan';
            return back()->with('success', "Akun {$user->name} sudah {$statusText}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Anonimisasi akun nasabah nonaktif (BR-18, F-43).
     */
    public function anonimkan(Request $request, Nasabah $nasabah): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['required', 'in:ANONIMKAN']], [
            'konfirmasi.required' => 'Ketik kata ANONIMKAN untuk mengonfirmasi tindakan ini.',
            'konfirmasi.in' => 'Ketik kata ANONIMKAN untuk mengonfirmasi tindakan ini.',
        ]);

        try {
            User::anonimisasi($nasabah, Auth::user());
            return redirect()->route('admin.nasabah.index')->with('success', "Data nasabah nomor {$nasabah->nomor_nasabah} sudah dianonimkan. Tindakan ini tidak dapat dibatalkan.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
