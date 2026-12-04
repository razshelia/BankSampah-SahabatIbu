<?php

namespace App\Models;

use Carbon\Carbon;

use App\Models\TransaksiSetoran;

use RuntimeException;

use Illuminate\Support\Facades\DB;

use Illuminate\Database\Eloquent\Collection;

use App\Models\Nasabah;

use App\Models\User;

use App\Models\HargaSampah;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSampah extends Model
{
    protected $table = 'jenis_sampah';

    protected $fillable = ['nama', 'satuan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function harga(): HasMany
    {
        return $this->hasMany(HargaSampah::class);
    }

    public function hargaSampah(): HasMany
    {
        return $this->hasMany(HargaSampah::class);
    }

    // Harga yang sedang berlaku = berlaku_mulai terbaru yang tidak melewati hari ini (BR-03)
    public function hargaBerlaku(): ?HargaSampah
    {
        return $this->harga()
            ->whereDate('berlaku_mulai', '<=', now()->toDateString())
            ->orderByDesc('berlaku_mulai')
            ->first();
    }

    public static function getKatalogBerlaku(): Collection
    {
        $jenisList = JenisSampah::where('aktif', true)->get();

        foreach ($jenisList as $jenis) {
            $jenis->setRelation('harga_berlaku', $jenis->hargaBerlaku());
        }

        return $jenisList;
    }

    public static function simpanJenisSampah(array $data, ?JenisSampah $jenis = null, ?User $admin = null): JenisSampah
    {
        return DB::transaction(function () use ($data, $jenis, $admin) {
            if ($jenis) {
                $jenis->update([
                    'nama' => $data['nama'],
                    'satuan' => $data['satuan'] ?? 'kg',
                    'aktif' => isset($data['aktif']) ? (bool) $data['aktif'] : $jenis->aktif,
                ]);

                if ($admin) {
                    LogAktivitas::catat(
                        aksi: 'ubah_jenis_sampah',
                        objekTipe: 'JenisSampah',
                        objekId: $jenis->id,
                        keterangan: ['nama' => $jenis->nama, 'aktif' => $jenis->aktif],
                        user: $admin
                    );
                }
            } else {
                $jenis = JenisSampah::create([
                    'nama' => $data['nama'],
                    'satuan' => $data['satuan'] ?? 'kg',
                    'aktif' => true,
                ]);

                if ($admin) {
                    LogAktivitas::catat(
                        aksi: 'tambah_jenis_sampah',
                        objekTipe: 'JenisSampah',
                        objekId: $jenis->id,
                        keterangan: ['nama' => $jenis->nama],
                        user: $admin
                    );
                }
            }

            return $jenis;
        });
    }

    public static function trenHarga(JenisSampah $jenis): array
    {
        $berlaku = $jenis->harga
            ->filter(fn ($h) => $h->berlaku_mulai->lte(now()->endOfDay()))
            ->sortBy('berlaku_mulai')->values()->take(-6);

        $selisih = $berlaku->count() >= 2
            ? bcsub((string) $berlaku->last()->harga_per_kg, (string) $berlaku->get($berlaku->count() - 2)->harga_per_kg, 2)
            : null;

        return ['titik' => $berlaku->map(fn ($h) => (string) $h->harga_per_kg)->all(), 'selisih' => $selisih];
    }
}
