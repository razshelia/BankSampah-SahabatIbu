<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

use App\Models\TransaksiSetoran;

use App\Models\PenarikanDana;

use App\Models\LogAktivitas;

use App\Models\JenisSampah;

use RuntimeException;

use Illuminate\Support\Str;

use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\DB;

use App\Models\Nasabah;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// MENGGANTIKAN app/Models/User.php bawaan Laravel.
class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';
    public const STATUS_DITOLAK = 'ditolak';

    // Hanya kolom aman yang boleh diisi massal. role, status, must_change_password,
    // verified_by, dan verified_at TIDAK boleh diisi dari input pengguna (BR-12, BR-14).
    protected $fillable = ['name', 'email', 'password', 'google_id'];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'verified_at'          => 'datetime',
            'password'             => 'hashed',
            'must_change_password' => 'boolean',
            'status'               => 'string',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public function nasabah(): HasOne
    {
        return $this->hasOne(Nasabah::class);
    }

    public function diverifikasiOleh()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class);
    }

    public function setoranDiproses(): HasMany
    {
        return $this->hasMany(TransaksiSetoran::class, 'admin_id');
    }

    public function penarikanDiproses(): HasMany
    {
        return $this->hasMany(PenarikanDana::class, 'diproses_oleh');
    }

    public static function registerMandiri(array $data): User
    {
        $alamat = Nasabah::normalisasiAlamat($data);

        return DB::transaction(function () use ($data, $alamat) {
            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // casted as 'hashed'
                'role' => 'nasabah',
                'status' => \App\Models\User::STATUS_MENUNGGU,
                'email_verified_at' => now(), // otomatis verified di sistem lokal/prototipe atau lewat mail
            ]);
            $user->save();

            $nasabah = Nasabah::forceCreate([
                'user_id' => $user->id,
                'nomor_nasabah' => self::generateNomorNasabah(),
                'telepon' => $data['telepon'],
                ...$alamat,
                'saldo' => 0,
                'saldo_ditahan' => 0,
            ]);

            LogAktivitas::catat(
                aksi: 'registrasi_mandiri',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: [
                    'persetujuan_privasi' => true,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'kategori' => $nasabah->kategori,
                ],
                user: $user
            );

            return $user;
        });
    }

    public static function lengkapiProfilGoogle(User $user, array $data): Nasabah
    {
        $alamat = Nasabah::normalisasiAlamat($data);

        return DB::transaction(function () use ($user, $data, $alamat) {
            $nasabah = $user->nasabah;

            if (! $nasabah) {
                $nasabah = Nasabah::forceCreate([
                    'user_id' => $user->id,
                    'nomor_nasabah' => self::generateNomorNasabah(),
                    'telepon' => $data['telepon'],
                    ...$alamat,
                    'saldo' => 0,
                    'saldo_ditahan' => 0,
                ]);
            } else {
                $nasabah->update([
                    'telepon' => $data['telepon'],
                    ...$alamat,
                ]);
            }

            LogAktivitas::catat(
                aksi: 'lengkapi_profil_google',
                objekTipe: 'Nasabah',
                objekId: $nasabah->id,
                keterangan: [
                    'persetujuan_privasi' => true,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                ],
                user: $user
            );

            return $nasabah;
        });
    }

    public static function tambahNasabahLangsung(array $data, User $admin): User
    {
        $alamat = Nasabah::normalisasiAlamat($data);

        return DB::transaction(function () use ($data, $admin, $alamat) {
            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'] ?? 'Password123!',
                'role' => 'nasabah',
                'status' => \App\Models\User::STATUS_AKTIF,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'email_verified_at' => now(),
            ]);
            $user->save();

            $nasabah = Nasabah::forceCreate([
                'user_id' => $user->id,
                'nomor_nasabah' => self::generateNomorNasabah(),
                'telepon' => $data['telepon'],
                ...$alamat,
                'saldo' => 0,
                'saldo_ditahan' => 0,
            ]);

            LogAktivitas::catat(
                aksi: 'admin_tambah_nasabah',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: [
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'dibuat_oleh' => $admin->email,
                ],
                user: $admin
            );

            return $user;
        });
    }

    public static function verifikasiPendaftar(User $user, bool $setujui, ?string $alasan, User $admin): void
    {
        if ($user->status !== \App\Models\User::STATUS_MENUNGGU) {
            throw new RuntimeException('Pendaftaran ini tidak lagi berstatus Menunggu.');
        }

        DB::transaction(function () use ($user, $setujui, $alasan, $admin) {
            if ($setujui) {
                $user->forceFill([
                    'status' => \App\Models\User::STATUS_AKTIF,
                    'alasan_penolakan' => null,
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ])->save();

                LogAktivitas::catat(
                    aksi: 'verifikasi_nasabah_disetujui',
                    objekTipe: 'User',
                    objekId: $user->id,
                    keterangan: ['diverifikasi_oleh' => $admin->email],
                    user: $admin
                );
            } else {
                if (empty(trim($alasan ?? ''))) {
                    throw new RuntimeException('Isi catatan sebelum menolak pendaftaran.');
                }

                $user->forceFill([
                    'status' => \App\Models\User::STATUS_DITOLAK,
                    'alasan_penolakan' => $alasan,
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ])->save();

                LogAktivitas::catat(
                    aksi: 'verifikasi_nasabah_ditolak',
                    objekTipe: 'User',
                    objekId: $user->id,
                    keterangan: [
                        'alasan' => $alasan,
                        'diverifikasi_oleh' => $admin->email,
                    ],
                    user: $admin
                );
            }
        });
    }

    public static function ajukanUlangPendaftaran(User $user, array $data): void
    {
        $alamat = Nasabah::normalisasiAlamat($data);

        DB::transaction(function () use ($user, $data, $alamat) {
            $pendaftar = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($pendaftar->role !== 'nasabah' || $pendaftar->status !== \App\Models\User::STATUS_DITOLAK) {
                throw new RuntimeException('Hanya pendaftaran yang ditolak yang dapat diajukan ulang.');
            }

            $nasabah = $pendaftar->nasabah()->first();

            if ($nasabah) {
                $nasabah->update(['telepon' => $data['telepon'], ...$alamat]);
            } else {
                $nasabah = Nasabah::forceCreate([
                    'user_id' => $pendaftar->id,
                    'nomor_nasabah' => self::generateNomorNasabah(),
                    'telepon' => $data['telepon'],
                    ...$alamat,
                    'saldo' => 0,
                    'saldo_ditahan' => 0,
                ]);
            }

            $pendaftar->forceFill([
                'name' => $data['name'],
                'status' => \App\Models\User::STATUS_MENUNGGU,
                'alasan_penolakan' => null,
                'verified_by' => null,
                'verified_at' => null,
            ])->save();

            LogAktivitas::catat(
                aksi: 'pendaftaran_diajukan_ulang',
                objekTipe: 'User',
                objekId: $pendaftar->id,
                keterangan: [
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'kategori' => $alamat['kategori'],
                ],
                user: $pendaftar
            );
        });
    }

    public static function setujuiUlangPendaftar(User $user, User $admin): void
    {
        DB::transaction(function () use ($user, $admin) {
            $pendaftar = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($pendaftar->role !== 'nasabah' || $pendaftar->status !== \App\Models\User::STATUS_DITOLAK) {
                throw new RuntimeException('Hanya pendaftaran yang ditolak yang dapat disetujui ulang.');
            }

            $pendaftar->forceFill([
                'status' => \App\Models\User::STATUS_AKTIF,
                'alasan_penolakan' => null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            LogAktivitas::catat(
                aksi: 'verifikasi_nasabah_disetujui_ulang',
                objekTipe: 'User',
                objekId: $pendaftar->id,
                keterangan: [
                    'status_sebelumnya' => \App\Models\User::STATUS_DITOLAK,
                    'status_baru' => \App\Models\User::STATUS_AKTIF,
                    'diverifikasi_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }

    public static function toggleStatusAktif(User $user, User $admin): void
    {
        if (! in_array($user->status, [\App\Models\User::STATUS_AKTIF, \App\Models\User::STATUS_NONAKTIF], true)) {
            throw new RuntimeException('Status hanya dapat diubah untuk akun Aktif atau Nonaktif.');
        }

        DB::transaction(function () use ($user, $admin) {
            $newStatus = $user->status === \App\Models\User::STATUS_AKTIF
                ? \App\Models\User::STATUS_NONAKTIF
                : \App\Models\User::STATUS_AKTIF;
            $user->forceFill(['status' => $newStatus])->save();

            LogAktivitas::catat(
                aksi: $newStatus === \App\Models\User::STATUS_AKTIF ? 'aktifkan_nasabah' : 'nonaktifkan_nasabah',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: ['diubah_oleh' => $admin->email],
                user: $admin
            );
        });
    }

    public static function anonimisasi(Nasabah $nasabah, User $admin): void
    {
        $user = $nasabah->user;

        if ($user->status !== \App\Models\User::STATUS_NONAKTIF) {
            throw new RuntimeException('Akun harus berstatus Nonaktif sebelum datanya dapat dianonimkan.');
        }

        if (bccomp((string) $nasabah->saldo, '0', 2) !== 0 || bccomp((string) $nasabah->saldo_ditahan, '0', 2) !== 0) {
            throw new RuntimeException('Data belum dapat dianonimkan karena saldo nasabah belum nol.');
        }

        $adaPenarikanAktif = $nasabah->penarikanDana()
            ->whereIn('status', [\App\Models\PenarikanDana::STATUS_MENUNGGU, \App\Models\PenarikanDana::STATUS_DISETUJUI])
            ->exists();

        if ($adaPenarikanAktif) {
            throw new RuntimeException('Data belum dapat dianonimkan karena masih ada pengajuan penarikan yang diproses.');
        }

        DB::transaction(function () use ($user, $nasabah, $admin) {
            $anonName = 'Anonim-' . $nasabah->id;
            $anonEmail = 'anonim' . $nasabah->id . '@banksampah.local';

            $user->forceFill([
                'name' => $anonName,
                'email' => $anonEmail,
                'password' => Hash::make(Str::random(32)),
                'google_id' => null,
            ])->save();

            $nasabah->update([
                'telepon' => '-',
                'alamat' => '-',
                'blok' => null,
                'nomor_rumah' => null,
            ]);

            // Kosongkan IP address dan User Agent pada log aktivitas akun ini untuk privasi (BR-18)
            $user->logAktivitas()->update([
                'ip_address' => null,
                'user_agent' => null,
            ]);

            LogAktivitas::catat(
                aksi: 'data_dianonimkan',
                objekTipe: 'User',
                objekId: $user->id,
                keterangan: [
                    'nasabah_id' => $nasabah->id,
                    'nomor_nasabah' => $nasabah->nomor_nasabah,
                    'dianonimkan_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }

    public static function generateNomorNasabah(): string
    {
        $lastId = Nasabah::max('id') ?? 0;
        $nextNumber = $lastId + 1;

        do {
            $nomor = sprintf('NSB-%04d', $nextNumber);
            $exists = Nasabah::where('nomor_nasabah', $nomor)->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $nomor;
    }

    public static function garasiDataSafe(User $u): array
    {
        try {
            return self::buildGarasiData($u);
        } catch (\Throwable $e) {
            report($e);

            return ['role' => $u->isAdmin() ? 'admin' : 'nasabah', 'uid' => $u->id, 'nama' => $u->name,
                'fokus' => 'home', 'links' => self::links($u->isAdmin()), 'label' => self::label($u->isAdmin()),
                'harga' => [], 'sig' => null];
        }
    }

    public static function buildGarasiData(User $u): array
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
                'h' => (int) \App\Models\Nasabah::decimalRound($kini->harga_per_kg, 0),
                'p' => $lalu ? (int) \App\Models\Nasabah::decimalRound($lalu->harga_per_kg, 0) : null,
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
            'v'    => (int) \App\Models\Nasabah::decimalRound($t->total_nilai, 0),
            'kg'   => \App\Models\Nasabah::decimalFixed((string) $t->total_berat, 2),
            'who'  => $t->nasabah?->user?->name,
            'rows' => $t->detailSetoran->map(fn ($x) => [
                'j'  => $x->jenisSampah?->nama,
                'kg' => \App\Models\Nasabah::decimalFixed((string) $x->berat_kg, 2),
                'v'  => (int) \App\Models\Nasabah::decimalRound($x->subtotal, 0),
            ])->values()->all(),
        ];
    }

    private static function dataNasabah(User $u): array
    {
        $n = $u->nasabah;
        if (! $n) {
            return ['nasabah' => ['nomor' => '', 'saldo' => 0, 'tahan' => 0, 'tersedia' => 0, 'jumlah' => 0, 'berat' => 0, 'setoran' => [], 'tarik' => []]];
        }

        $berhasil = $n->transaksiSetoran()->where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL);

        return ['nasabah' => [
            'nomor'    => $n->nomor_nasabah,
            'saldo'    => (int) \App\Models\Nasabah::decimalRound($n->saldo, 0),
            'tahan'    => (int) \App\Models\Nasabah::decimalRound($n->saldo_ditahan, 0),
            'tersedia' => (int) \App\Models\Nasabah::decimalRound($n->saldo_tersedia, 0),
            'jumlah'   => (clone $berhasil)->count(),
            'berat'    => self::sumDecimal(clone $berhasil, 'total_berat'),
            'setoran'  => (clone $berhasil)->with('detailSetoran.jenisSampah', 'nasabah.user')
                ->latest('tanggal')->limit(4)->get()->map(fn ($t) => self::setoran($t))->all(),
            'tarik'    => $n->penarikanDana()->latest('diajukan_pada')->limit(3)->get()->map(fn ($p) => [
                'id' => $p->kode,
                'v'  => (int) \App\Models\Nasabah::decimalRound($p->nominal, 0),
                'st' => $p->status,
                'metode' => $p->metode,
            ])->all(),
        ]];
    }

    private static function dataAdmin(): array
    {
        $hari = fn () => TransaksiSetoran::where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)->whereDate('tanggal', today());
        $bulan = fn () => TransaksiSetoran::where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->whereBetween('tanggal', [now()->startOfMonth(), now()->endOfMonth()]);

        $grafik = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $grafik[] = [
                'b' => $m->format('M'),
                'v' => (int) \App\Models\Nasabah::decimalRound(self::sumDecimal(
                    TransaksiSetoran::where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
                        ->whereBetween('tanggal', [$m->copy()->startOfMonth(), $m->copy()->endOfMonth()]),
                    'total_nilai'
                ), 0),
            ];
        }

        $terbaru = TransaksiSetoran::where('status', \App\Models\TransaksiSetoran::STATUS_BERHASIL)
            ->with('detailSetoran.jenisSampah', 'nasabah.user')->latest('tanggal')->first();

        $antrian = PenarikanDana::with('nasabah.user')->whereIn('status', [\App\Models\PenarikanDana::STATUS_MENUNGGU, \App\Models\PenarikanDana::STATUS_DISETUJUI])
            ->orderBy('diajukan_pada')->limit(3)->get()->map(fn ($p) => [
                'k' => $p->kode, 'who' => $p->nasabah?->user?->name, 'v' => (int) \App\Models\Nasabah::decimalRound($p->nominal, 0), 'st' => $p->status, 'metode' => $p->metode,
            ])->all();

        return ['admin' => [
            'pendaftar'      => User::where('role', 'nasabah')->where('status', \App\Models\User::STATUS_MENUNGGU)->count(),
            'aktif'          => User::where('role', 'nasabah')->where('status', \App\Models\User::STATUS_AKTIF)->count(),
            'nonaktif'       => User::where('role', 'nasabah')->where('status', \App\Models\User::STATUS_NONAKTIF)->count(),
            'tarik_menunggu' => PenarikanDana::where('status', \App\Models\PenarikanDana::STATUS_MENUNGGU)->count(),
            'tarik_siap'     => PenarikanDana::where('status', \App\Models\PenarikanDana::STATUS_DISETUJUI)->count(),
            'hari_n'         => $hari()->count(),
            'hari_kg'        => self::sumDecimal($hari(), 'total_berat'),
            'hari_rp'        => (int) \App\Models\Nasabah::decimalRound(self::sumDecimal($hari(), 'total_nilai'), 0),
            'bulan_n'        => $bulan()->count(),
            'bulan_kg'       => self::sumDecimal($bulan(), 'total_berat'),
            'bulan_rp'       => (int) \App\Models\Nasabah::decimalRound(self::sumDecimal($bulan(), 'total_nilai'), 0),
            'grafik'         => $grafik,
            'terbaru'        => $terbaru ? self::setoran($terbaru) : null,
            'antrian'        => $antrian,
            'log'            => LogAktivitas::with('user')->latest('created_at')->limit(7)->get()->map(fn ($l) => [
                'w' => $l->created_at?->format('d/m H:i'), 'a' => $l->aksi, 'u' => $l->user?->name,
            ])->all(),
            'sig_tarik'      => PenarikanDana::orderByDesc('updated_at')->limit(5)->get()
                ->map(fn ($p) => $p->kode.':'.$p->status)->implode('|'),
        ]];
    }

    private static function sumDecimal(Builder $query, string $column): string
    {
        return \App\Models\Nasabah::decimalSum($query->pluck($column), 2);
    }

    public static function loginRoute(User $user, bool $cekGantiSandi = true): string
    {
        if ($cekGantiSandi && $user->must_change_password) {
            return 'password.change.form';
        }

        if ($user->role === 'admin') {
            return 'admin.dashboard';
        }

        if (! $user->nasabah || empty($user->nasabah->telepon) || empty($user->nasabah->alamat)) {
            return 'profile.complete.form';
        }

        if (in_array($user->status, [\App\Models\User::STATUS_MENUNGGU, \App\Models\User::STATUS_DITOLAK], true)) {
            return 'account.status';
        }

        return 'nasabah.dashboard';
    }
}
