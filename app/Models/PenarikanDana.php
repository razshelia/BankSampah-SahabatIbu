<?php

namespace App\Models;

use RuntimeException;

use Illuminate\Support\Facades\DB;

use App\Models\User;

use App\Models\Nasabah;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenarikanDana extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DICAIRKAN = 'dicairkan';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $table = 'penarikan_dana';

    // status dan kolom pemrosesan diubah lewat service (BR-08, BR-09).
    protected $fillable = [
        'kode',
        'nasabah_id',
        'nominal',
        'metode',
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik',
        'catatan_referensi',
        'diajukan_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal'        => 'decimal:2',
            'diajukan_pada'  => 'datetime',
            'diproses_pada'  => 'datetime',
            'dicairkan_pada' => 'datetime',
            'status'         => 'string',
        ];
    }

    public function nasabah(): BelongsTo
    {
        return $this->belongsTo(Nasabah::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function diprosesOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function getNomorPenarikanAttribute(): ?string
    {
        return $this->kode;
    }

    /**
     * Nomor rekening tersamar (masked) untuk keamanan log / tampilan umum.
     */
    public function getNomorRekeningMaskedAttribute(): ?string
    {
        if (empty($this->nomor_rekening)) {
            return null;
        }

        $length = strlen($this->nomor_rekening);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - 4) . substr($this->nomor_rekening, -4);
    }

    public static function ajukanPenarikan(
        Nasabah $nasabah,
        string $nominal,
        string $metode = 'tunai',
        ?string $namaBank = null,
        ?string $nomorRekening = null,
        ?string $namaPemilik = null
    ): PenarikanDana {
        if (! \App\Models\Nasabah::decimalFits($nominal, '999999999999.99', 2, true) || bccomp($nominal, '0', 2) <= 0) {
            throw new RuntimeException('Jumlah penarikan harus lebih dari 0.');
        }

        if ($metode === 'transfer') {
            if (empty(trim($namaBank ?? '')) || empty(trim($nomorRekening ?? '')) || empty(trim($namaPemilik ?? ''))) {
                throw new RuntimeException('Lengkapi bank atau e-wallet tujuan, nomor rekening, dan nama pemilik.');
            }
        } else {
            $metode = 'tunai';
            $namaBank = null;
            $nomorRekening = null;
            $namaPemilik = null;
        }

        $nominalFormatted = \App\Models\Nasabah::decimalFixed($nominal, 2);

        return DB::transaction(function () use ($nasabah, $nominalFormatted, $metode, $namaBank, $nomorRekening, $namaPemilik) {
            $lockedNasabah = Nasabah::with('user')->where('id', $nasabah->id)->lockForUpdate()->firstOrFail();

            if ($lockedNasabah->user->status !== \App\Models\User::STATUS_AKTIF) {
                throw new RuntimeException('Akun nasabah harus aktif sebelum dapat mengajukan penarikan.');
            }

            $batasMaksimalUmum = (string) config('app.bank_sampah.penarikan.batas_maksimal_umum', '100000');
            if (
                $lockedNasabah->kategori === 'umum'
                && $batasMaksimalUmum > 0
                && bccomp($nominalFormatted, \App\Models\Nasabah::decimalFixed($batasMaksimalUmum, 2), 2) > 0
            ) {
                throw new RuntimeException(
                    'Ditolak: batas maksimal penarikan untuk nasabah umum adalah Rp '
                    .\App\Models\Nasabah::decimalFormat($batasMaksimalUmum, 2, ',', '.').'.'
                );
            }

            $saldoTersedia = bcsub((string) $lockedNasabah->saldo, (string) $lockedNasabah->saldo_ditahan, 2);

            if (bccomp($nominalFormatted, $saldoTersedia, 2) > 0) {
                throw new RuntimeException('Ditolak: saldo tidak mencukupi. Saldo tersedia saat ini Rp '.\App\Models\Nasabah::decimalFormat($saldoTersedia, 2, ',', '.').'.');
            }

            // Tahan saldo
            $lockedNasabah->saldo_ditahan = bcadd((string) $lockedNasabah->saldo_ditahan, $nominalFormatted, 2);
            $lockedNasabah->save();

            $penarikan = new PenarikanDana;
            $penarikan->forceFill([
                'kode' => self::generateKode(),
                'nasabah_id' => $lockedNasabah->id,
                'nominal' => $nominalFormatted,
                'metode' => $metode,
                'nama_bank' => $namaBank,
                'nomor_rekening' => $nomorRekening,
                'nama_pemilik' => $namaPemilik,
                'status' => \App\Models\PenarikanDana::STATUS_MENUNGGU,
                'diajukan_pada' => now(),
            ]);
            $penarikan->save();

            // Masking nomor rekening untuk log agar tidak menyimpan nomor rekening utuh (Privasi & Keamanan)
            $maskedRekening = null;
            if ($nomorRekening) {
                $len = strlen($nomorRekening);
                $maskedRekening = $len <= 4 ? '****' : str_repeat('*', $len - 4).substr($nomorRekening, -4);
            }

            $keteranganLog = [
                'kode' => $penarikan->kode,
                'nominal' => $nominalFormatted,
                'nomor_nasabah' => $lockedNasabah->nomor_nasabah,
                'metode' => $metode,
            ];

            if ($metode === 'transfer') {
                $keteranganLog['nama_bank'] = $namaBank;
                $keteranganLog['nomor_rekening'] = $maskedRekening;
                $keteranganLog['nama_pemilik'] = $namaPemilik;
            }

            LogAktivitas::catat(
                aksi: 'pengajuan_penarikan_dana',
                objekTipe: 'PenarikanDana',
                objekId: $penarikan->id,
                keterangan: $keteranganLog,
                user: $lockedNasabah->user
            );

            return $penarikan;
        });
    }

    public static function batalkanOlehNasabah(PenarikanDana $penarikan, Nasabah $nasabah): void
    {
        if ($penarikan->nasabah_id !== $nasabah->id) {
            throw new RuntimeException('Ibu hanya dapat membatalkan pengajuan milik sendiri.');
        }

        if ($penarikan->status !== \App\Models\PenarikanDana::STATUS_MENUNGGU) {
            throw new RuntimeException('Pengajuan hanya dapat dibatalkan saat statusnya Menunggu.');
        }

        DB::transaction(function () use ($penarikan, $nasabah) {
            $lockedNasabah = Nasabah::where('id', $nasabah->id)->lockForUpdate()->firstOrFail();

            // Kembalikan saldo ditahan
            $lockedNasabah->saldo_ditahan = bcsub((string) $lockedNasabah->saldo_ditahan, (string) $penarikan->nominal, 2);
            $lockedNasabah->save();

            $penarikan->forceFill([
                'status' => \App\Models\PenarikanDana::STATUS_DIBATALKAN,
            ])->save();

            LogAktivitas::catat(
                aksi: 'penarikan_dibatalkan_nasabah',
                objekTipe: 'PenarikanDana',
                objekId: $penarikan->id,
                keterangan: [
                    'kode' => $penarikan->kode,
                    'nominal' => (string) $penarikan->nominal,
                ],
                user: $nasabah->user
            );
        });
    }

    public static function setujuiPenarikan(PenarikanDana $penarikan, User $admin): void
    {
        if ($penarikan->status !== \App\Models\PenarikanDana::STATUS_MENUNGGU) {
            throw new RuntimeException('Pengajuan hanya dapat disetujui saat statusnya Menunggu.');
        }

        DB::transaction(function () use ($penarikan, $admin) {
            $penarikan->forceFill([
                'status' => \App\Models\PenarikanDana::STATUS_DISETUJUI,
                'diproses_oleh' => $admin->id,
                'diproses_pada' => now(),
            ])->save();

            LogAktivitas::catat(
                aksi: 'penarikan_disetujui_admin',
                objekTipe: 'PenarikanDana',
                objekId: $penarikan->id,
                keterangan: [
                    'kode' => $penarikan->kode,
                    'diproses_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }

    public static function tolakPenarikan(PenarikanDana $penarikan, string $alasan, User $admin): void
    {
        if ($penarikan->status !== \App\Models\PenarikanDana::STATUS_MENUNGGU) {
            throw new RuntimeException('Pengajuan hanya dapat ditolak saat statusnya Menunggu.');
        }

        if (empty(trim($alasan))) {
            throw new RuntimeException('Isi alasan penolakan penarikan.');
        }

        DB::transaction(function () use ($penarikan, $alasan, $admin) {
            $lockedNasabah = Nasabah::where('id', $penarikan->nasabah_id)->lockForUpdate()->firstOrFail();

            // Kembalikan saldo ditahan
            $lockedNasabah->saldo_ditahan = bcsub((string) $lockedNasabah->saldo_ditahan, (string) $penarikan->nominal, 2);
            $lockedNasabah->save();

            $penarikan->forceFill([
                'status' => \App\Models\PenarikanDana::STATUS_DITOLAK,
                'alasan_penolakan' => $alasan,
                'diproses_oleh' => $admin->id,
                'diproses_pada' => now(),
            ])->save();

            LogAktivitas::catat(
                aksi: 'penarikan_ditolak_admin',
                objekTipe: 'PenarikanDana',
                objekId: $penarikan->id,
                keterangan: [
                    'kode' => $penarikan->kode,
                    'alasan' => $alasan,
                    'diproses_oleh' => $admin->email,
                ],
                user: $admin
            );
        });
    }

    public static function cairkanPenarikan(PenarikanDana $penarikan, User $admin, ?string $catatanReferensi = null): void
    {
        if ($penarikan->status !== \App\Models\PenarikanDana::STATUS_DISETUJUI) {
            throw new RuntimeException('Penarikan hanya dapat dicairkan setelah disetujui.');
        }

        DB::transaction(function () use ($penarikan, $admin, $catatanReferensi) {
            $lockedNasabah = Nasabah::where('id', $penarikan->nasabah_id)->lockForUpdate()->firstOrFail();

            // Kurangi saldo utama dan saldo ditahan secara bersamaan
            $lockedNasabah->saldo = bcsub((string) $lockedNasabah->saldo, (string) $penarikan->nominal, 2);
            $lockedNasabah->saldo_ditahan = bcsub((string) $lockedNasabah->saldo_ditahan, (string) $penarikan->nominal, 2);
            $lockedNasabah->save();

            $updateData = [
                'status' => \App\Models\PenarikanDana::STATUS_DICAIRKAN,
                'dicairkan_pada' => now(),
            ];
            if ($catatanReferensi !== null && trim($catatanReferensi) !== '') {
                $updateData['catatan_referensi'] = trim($catatanReferensi);
            }

            $penarikan->forceFill($updateData)->save();

            $keteranganLog = [
                'kode' => $penarikan->kode,
                'nominal' => (string) $penarikan->nominal,
                'metode' => $penarikan->metode,
                'nomor_nasabah' => $lockedNasabah->nomor_nasabah,
                'dicairkan_oleh' => $admin->email,
            ];

            if ($penarikan->catatan_referensi) {
                $keteranganLog['catatan_referensi'] = $penarikan->catatan_referensi;
            }

            LogAktivitas::catat(
                aksi: 'penarikan_dicairkan_admin',
                objekTipe: 'PenarikanDana',
                objekId: $penarikan->id,
                keterangan: $keteranganLog,
                user: $admin
            );
        });
    }

    public static function generateKode(): string
    {
        $datePrefix = 'TRK-'.now()->format('Ymd').'-';
        $countToday = PenarikanDana::where('kode', 'like', $datePrefix.'%')->count() + 1;

        do {
            $kode = $datePrefix.sprintf('%04d', $countToday);
            $exists = PenarikanDana::where('kode', $kode)->exists();
            if ($exists) {
                $countToday++;
            }
        } while ($exists);

        return $kode;
    }
}
