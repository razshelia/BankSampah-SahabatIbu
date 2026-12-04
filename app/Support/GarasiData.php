<?php

namespace App\Support;

use App\Enums\StatusNasabah;
use App\Enums\StatusPenarikan;
use App\Enums\StatusSetoran;
use App\Models\JenisSampah;
use App\Models\LogAktivitas;
use App\Models\PenarikanDana;
use App\Models\TransaksiSetoran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data nyata untuk ruangan 3D (window.GARASI di layout).
 * Alat-alat 3D menampilkan angka yang sama dengan isi halaman, dan tiap alat
 * bisa diketuk untuk pindah ke menu yang sesuai.
 */
class GarasiData
{
    /** Aman saat gagal. */
    public static function safe(User $u): array
    {
        try {
            return self::for($u);
        } catch (\Throwable $e) {
            report($e);

            return ['role' => $u->isAdmin() ? 'admin' : 'nasabah', 'uid' => $u->id, 'nama' => $u->name,
                'fokus' => 'home', 'links' => self::links($u->isAdmin()), 'label' => self::label($u->isAdmin()),
                'harga' => [], 'sig' => null];
        }
    }

    public static function for(User $u): array
    {
        $admin = $u->isAdmin();
        $rute = request()->route()?->getName() ?? '';

        $d = [
            'role'  => $admin ? 'admin' : 'nasabah',
            'uid'   => $u->id,
            'nama'  => $u->name,
            'fokus' => self::fokus($rute, $admin),
            'links' => self::links($admin),
            'label' => self::label($admin),
            'harga' => self::harga(),
        ];

        $d += $admin ? self::dataAdmin() : self::dataNasabah($u);

        // Tanda perubahan data. JS membandingkannya dengan kunjungan sebelumnya
        // untuk memutar animasi (setoran baru, penarikan berubah, harga berubah).
        $d['sig'] = [
            'setoran' => $admin ? ($d['admin']['terbaru']['k'] ?? '') : ($d['nasabah']['setoran'][0]['k'] ?? ''),
            'tarik'   => $admin ? $d['admin']['sig_tarik'] : implode('|', array_map(fn ($t) => $t['id'].':'.$t['st'], $d['nasabah']['tarik'] ?? [])),
            'harga'   => md5(json_encode($d['harga'])),
        ];

        return $d;
    }

    /** Alat mana yang disorot untuk halaman ini. */
    private static function fokus(string $rute, bool $admin): string
    {
        if ($admin) {
            return match (true) {
                str_starts_with($rute, 'admin.nasabah.')   => 'scan',
                str_starts_with($rute, 'admin.katalog.')   => 'rak',
                str_starts_with($rute, 'admin.setoran.')   => 'timbang',
                str_starts_with($rute, 'admin.penarikan.') => 'capit',
                str_starts_with($rute, 'admin.laporan.')   => 'riwayat',
                str_starts_with($rute, 'admin.profile.')   => 'struk',
                default                                    => 'home',
            };
        }

        return match (true) {
            $rute === 'nasabah.dashboard'                => 'scan',
            str_starts_with($rute, 'nasabah.setoran.')   => 'riwayat',
            str_starts_with($rute, 'nasabah.penarikan.') => 'capit',
            str_starts_with($rute, 'nasabah.katalog.')   => 'rak',
            str_starts_with($rute, 'nasabah.profile.')   => 'struk',
            default                                      => 'home',
        };
    }

    /** Alat yang diketuk -> halaman tujuan. */
    private static function links(bool $admin): array
    {
        return $admin ? [
            'scan'    => route('admin.nasabah.index'),
            'timbang' => route('admin.setoran.index'),
            'struk'   => route('admin.profile.show'),
            'riwayat' => route('admin.laporan.index'),
            'rak'     => route('admin.katalog.index'),
            'capit'   => route('admin.penarikan.index'),
        ] : [
            'scan'    => route('nasabah.dashboard'),
            'timbang' => route('nasabah.setoran.index'),
            'struk'   => route('nasabah.profile.show'),
            'riwayat' => route('nasabah.setoran.index'),
            'rak'     => route('nasabah.katalog.index'),
            'capit'   => route('nasabah.penarikan.index'),
        ];
    }

    /** Tulisan di papan kecil di atas tiap alat (bahasa sehari-hari). */
    private static function label(bool $admin): array
    {
        return $admin ? [
            'scan' => 'Nasabah', 'timbang' => 'Setoran', 'struk' => 'Profil & Log',
            'riwayat' => 'Laporan', 'rak' => 'Katalog Sampah', 'capit' => 'Penarikan',
        ] : [
            'scan' => 'Cek Saldo', 'timbang' => 'Setoran Saya', 'struk' => 'Profil Saya',
            'riwayat' => 'Buku Tabungan', 'rak' => 'Daftar Harga', 'capit' => 'Ambil Uang',
        ];
    }

    private static function harga(): array
    {
        $out = [];
        foreach (JenisSampah::where('aktif', true)->orderBy('id')->get() as $j) {
            $kini = $j->hargaBerlaku();
            if (! $kini) {
                continue;
            }
            $lalu = $j->harga()
                ->whereDate('berlaku_mulai', '<', $kini->berlaku_mulai->toDateString())
                ->orderByDesc('berlaku_mulai')->first();

            $out[] = [
                'n' => $j->nama,
                'h' => (int) Decimal::round($kini->harga_per_kg, 0),
                'p' => $lalu ? (int) Decimal::round($lalu->harga_per_kg, 0) : null,
                't' => $kini->berlaku_mulai->format('d/m/Y'),
            ];
        }

        return $out;
    }

    private static function setoran(TransaksiSetoran $t): array
    {
        return [
            'k'    => $t->kode,
            't'    => $t->tanggal?->format('d/m/Y'),
            'v'    => (int) Decimal::round($t->total_nilai, 0),
            'kg'   => Decimal::fixed((string) $t->total_berat, 2),
            'who'  => $t->nasabah?->user?->name,
            'rows' => $t->detailSetoran->map(fn ($x) => [
                'j'  => $x->jenisSampah?->nama,
                'kg' => Decimal::fixed((string) $x->berat_kg, 2),
                'v'  => (int) Decimal::round($x->subtotal, 0),
            ])->values()->all(),
        ];
    }

    private static function dataNasabah(User $u): array
    {
        $n = $u->nasabah;
        if (! $n) {
            return ['nasabah' => ['nomor' => '', 'saldo' => 0, 'tahan' => 0, 'tersedia' => 0, 'jumlah' => 0, 'berat' => 0, 'setoran' => [], 'tarik' => []]];
        }

        $berhasil = $n->transaksiSetoran()->where('status', StatusSetoran::Berhasil->value);

        return ['nasabah' => [
            'nomor'    => $n->nomor_nasabah,
            'saldo'    => (int) Decimal::round($n->saldo, 0),
            'tahan'    => (int) Decimal::round($n->saldo_ditahan, 0),
            'tersedia' => (int) Decimal::round($n->saldo_tersedia, 0),
            'jumlah'   => (clone $berhasil)->count(),
            'berat'    => self::sumDecimal(clone $berhasil, 'total_berat'),
            'setoran'  => (clone $berhasil)->with('detailSetoran.jenisSampah', 'nasabah.user')
                ->latest('tanggal')->limit(4)->get()->map(fn ($t) => self::setoran($t))->all(),
            'tarik'    => $n->penarikanDana()->latest('diajukan_pada')->limit(3)->get()->map(fn ($p) => [
                'id' => $p->kode,
                'v'  => (int) Decimal::round($p->nominal, 0),
                'st' => $p->status->value,
                'metode' => $p->metode,
            ])->all(),
        ]];
    }

    private static function dataAdmin(): array
    {
        $hari = fn () => TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)->whereDate('tanggal', today());
        $bulan = fn () => TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)
            ->whereBetween('tanggal', [now()->startOfMonth(), now()->endOfMonth()]);

        $grafik = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $grafik[] = [
                'b' => $m->format('M'),
                'v' => (int) Decimal::round(self::sumDecimal(
                    TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)
                        ->whereBetween('tanggal', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()]),
                    'total_nilai'
                ), 0),
            ];
        }

        $terbaru = TransaksiSetoran::where('status', StatusSetoran::Berhasil->value)
            ->with('detailSetoran.jenisSampah', 'nasabah.user')->latest('tanggal')->first();

        $antrian = PenarikanDana::with('nasabah.user')->whereIn('status', [StatusPenarikan::Menunggu->value, StatusPenarikan::Disetujui->value])
            ->orderBy('diajukan_pada')->limit(3)->get()->map(fn ($p) => [
                'k' => $p->kode, 'who' => $p->nasabah?->user?->name, 'v' => (int) Decimal::round($p->nominal, 0), 'st' => $p->status->value, 'metode' => $p->metode,
            ])->all();

        return ['admin' => [
            'pendaftar'      => User::where('role', 'nasabah')->where('status', StatusNasabah::Menunggu->value)->count(),
            'aktif'          => User::where('role', 'nasabah')->where('status', StatusNasabah::Aktif->value)->count(),
            'nonaktif'       => User::where('role', 'nasabah')->where('status', StatusNasabah::Nonaktif->value)->count(),
            'tarik_menunggu' => PenarikanDana::where('status', StatusPenarikan::Menunggu->value)->count(),
            'tarik_siap'     => PenarikanDana::where('status', StatusPenarikan::Disetujui->value)->count(),
            'hari_n'         => $hari()->count(),
            'hari_kg'        => self::sumDecimal($hari(), 'total_berat'),
            'hari_rp'        => (int) Decimal::round(self::sumDecimal($hari(), 'total_nilai'), 0),
            'bulan_n'        => $bulan()->count(),
            'bulan_kg'       => self::sumDecimal($bulan(), 'total_berat'),
            'bulan_rp'       => (int) Decimal::round(self::sumDecimal($bulan(), 'total_nilai'), 0),
            'grafik'         => $grafik,
            'terbaru'        => $terbaru ? self::setoran($terbaru) : null,
            'antrian'        => $antrian,
            'log'            => LogAktivitas::with('user')->latest('created_at')->limit(7)->get()->map(fn ($l) => [
                'w' => $l->created_at?->format('d/m H:i'), 'a' => $l->aksi, 'u' => $l->user?->name,
            ])->all(),
            'sig_tarik'      => PenarikanDana::orderByDesc('updated_at')->limit(5)->get()
                ->map(fn ($p) => $p->kode.':'.$p->status->value)->implode('|'),
        ]];
    }

    private static function sumDecimal(Builder $query, string $column): string
    {
        return Decimal::sum($query->pluck($column), 2);
    }
}