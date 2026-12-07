<?php

namespace App\Models;


use App\Models\TransaksiSetoran;

use App\Models\PenarikanDana;

use App\Models\LogAktivitas;

use App\Models\JenisSampah;

use RuntimeException;

use Illuminate\Support\Str;

use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\DB;

use App\Mail\VerifikasiEmailMailable;
use App\Models\Nasabah;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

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

    public function hasVerifiedEmail(): bool
    {
        if (! array_key_exists('email_verified_at', $this->attributes)) {
            $this->attributes['email_verified_at'] = $this->exists
                ? $this->newQuery()->whereKey($this->getKey())->value('email_verified_at')
                : null;
        }

        return ! is_null($this->email_verified_at);
    }

    public function sendEmailVerificationNotification(): void
    {
        $expireMinutes = (int) Config::get('auth.verification.expire', 60);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($expireMinutes),
            [
                'id' => $this->getKey(),
                'hash' => sha1($this->getEmailForVerification()),
            ]
        );

        Mail::to($this->email)->send(new VerifikasiEmailMailable($this, $url, $expireMinutes));
    }

    public static function registerMandiri(array $data, bool $emailTerverifikasi = false): User
    {
        $alamat = Nasabah::normalisasiAlamat($data);

        return DB::transaction(function () use ($data, $alamat, $emailTerverifikasi) {
            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // casted as 'hashed'
                'role' => 'nasabah',
                'status' => \App\Models\User::STATUS_MENUNGGU,
                'email_verified_at' => $emailTerverifikasi ? now() : null,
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

        if ($setujui && ! $user->hasVerifiedEmail()) {
            throw new RuntimeException('Email pendaftar belum terverifikasi. Minta pendaftar mengonfirmasi email atau tandai terverifikasi terlebih dahulu.');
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

            if (! $pendaftar->hasVerifiedEmail()) {
                throw new RuntimeException('Email pendaftar belum terverifikasi. Minta pendaftar mengonfirmasi email atau tandai terverifikasi terlebih dahulu.');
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

    public static function tandaiEmailTerverifikasi(User $user, User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new RuntimeException('Hanya pengurus yang dapat menandai email terverifikasi.');
        }

        DB::transaction(function () use ($user, $admin) {
            $pendaftar = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($pendaftar->role !== 'nasabah') {
                throw new RuntimeException('Tindakan ini hanya berlaku untuk akun nasabah.');
            }

            if ($pendaftar->hasVerifiedEmail()) {
                throw new RuntimeException('Email akun ini sudah terverifikasi.');
            }

            $pendaftar->forceFill([
                'email_verified_at' => now(),
            ])->save();

            LogAktivitas::catat(
                aksi: 'admin_tandai_email_terverifikasi',
                objekTipe: 'User',
                objekId: $pendaftar->id,
                keterangan: [
                    'ditandai_oleh_id' => $admin->id,
                    'ditandai_oleh_email' => $admin->email,
                    'target_user_id' => $pendaftar->id,
                    'target_email' => $pendaftar->email,
                    'target_nama' => $pendaftar->name,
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

        if (! $user->hasVerifiedEmail()) {
            return 'verification.notice';
        }

        if (in_array($user->status, [\App\Models\User::STATUS_MENUNGGU, \App\Models\User::STATUS_DITOLAK], true)) {
            return 'account.status';
        }

        return 'nasabah.dashboard';
    }
}
