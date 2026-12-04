<?php

namespace App\Models;

use RuntimeException;

use Illuminate\Support\Facades\DB;

use Illuminate\Database\Eloquent\Collection;

use App\Models\Nasabah;

use App\Models\User;

use App\Models\JenisSampah;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaSampah extends Model
{
    protected $table = 'harga_sampah';

    protected $fillable = ['jenis_sampah_id', 'harga_per_kg', 'berlaku_mulai', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['harga_per_kg' => 'decimal:2', 'berlaku_mulai' => 'date'];
    }

    public function jenisSampah(): BelongsTo
    {
        return $this->belongsTo(JenisSampah::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public static function tambahHarga(int $jenisSampahId, string $hargaPerKg, string $berlakuMulai, User $admin): HargaSampah
    {
        if (! \App\Models\Nasabah::decimalFits($hargaPerKg, '9999999999.99', 2) || bccomp($hargaPerKg, '0', 2) <= 0) {
            throw new RuntimeException('Harga per satuan harus lebih dari 0.');
        }

        $jenis = JenisSampah::findOrFail($jenisSampahId);

        return DB::transaction(function () use ($jenis, $hargaPerKg, $berlakuMulai, $admin) {
            $harga = HargaSampah::query()
                ->where('jenis_sampah_id', $jenis->id)
                ->whereDate('berlaku_mulai', $berlakuMulai)
                ->first() ?? new HargaSampah([
                    'jenis_sampah_id' => $jenis->id,
                    'berlaku_mulai' => $berlakuMulai,
                ]);

            $hargaBaru = ! $harga->exists;
            $hargaSebelumnya = $harga->harga_per_kg;
            $harga->harga_per_kg = \App\Models\Nasabah::decimalFixed($hargaPerKg, 2);

            if ($hargaBaru) {
                $harga->dibuat_oleh = $admin->id;
            }

            $harga->save();

            $keterangan = [
                'jenis_sampah' => $jenis->nama,
                'harga_per_kg' => $harga->harga_per_kg,
                'berlaku_mulai' => $berlakuMulai,
            ];

            if ($hargaBaru) {
                $keterangan['dibuat_oleh'] = $admin->email;
            } else {
                $keterangan['harga_sebelumnya'] = $hargaSebelumnya;
                $keterangan['diubah_oleh'] = $admin->email;
            }

            LogAktivitas::catat(
                aksi: $hargaBaru ? 'tambah_harga_sampah' : 'ubah_harga_sampah',
                objekTipe: 'HargaSampah',
                objekId: $harga->id,
                keterangan: $keterangan,
                user: $admin
            );

            return $harga;
        });
    }
}
