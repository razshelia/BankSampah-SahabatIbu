<?php

namespace App\Models;

use InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nasabah extends Model
{
    protected $table = 'nasabah';

    public const ALAMAT_PERUMAHAN = 'Perumahan Taman Gading';
    public const KATEGORI_WARGA = 'warga';
    public const KATEGORI_UMUM = 'umum';


    protected $fillable = ['user_id', 'nomor_nasabah', 'telepon', 'kategori', 'blok', 'nomor_rumah', 'alamat'];

    protected function casts(): array
    {
        return ['saldo' => 'decimal:2', 'saldo_ditahan' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaksiSetoran(): HasMany
    {
        return $this->hasMany(TransaksiSetoran::class);
    }

    public function setoran(): HasMany
    {
        return $this->hasMany(TransaksiSetoran::class);
    }

    public function penarikanDana(): HasMany
    {
        return $this->hasMany(PenarikanDana::class);
    }

    public function penarikan(): HasMany
    {
        return $this->hasMany(PenarikanDana::class);
    }


    public function getSaldoTersediaAttribute(): string
    {
        return bcsub((string) $this->saldo, (string) $this->saldo_ditahan, 2);
    }

    public static function normalisasiAlamat(array $data): array
    {
        if (($data['kategori'] ?? self::KATEGORI_WARGA) === self::KATEGORI_UMUM) {
            return [
                'kategori' => self::KATEGORI_UMUM,
                'blok' => null,
                'nomor_rumah' => null,
                'alamat' => trim((string) ($data['alamat'] ?? '')),
            ];
        }

        $blok = strtoupper(trim((string) $data['blok']));
        $nomor = strtoupper(trim((string) $data['nomor_rumah']));

        return [
            'kategori' => self::KATEGORI_WARGA,
            'blok' => $blok,
            'nomor_rumah' => $nomor,
            'alamat' => "Blok {$blok} No. {$nomor}, ".self::ALAMAT_PERUMAHAN,
        ];
    }

    public static function aturanAlamat(): array
    {
        return [
            'kategori' => ['required', 'in:warga,umum'],
            'blok' => ['nullable', 'required_if:kategori,warga', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-]+$/'],
            'nomor_rumah' => ['nullable', 'required_if:kategori,warga', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\/]+$/'],
            'alamat' => ['nullable', 'required_if:kategori,umum', 'string', 'max:255'],
        ];
    }

    public static function pesanAlamat(): array
    {
        return [
            'kategori.required' => 'Pilih status domisili: warga Taman Gading atau umum.',
            'kategori.in' => 'Status domisili tidak valid.',
            'blok.required_if' => 'Blok wajib diisi untuk warga Taman Gading.',
            'blok.regex' => 'Blok hanya boleh berisi huruf, angka, dan tanda minus.',
            'nomor_rumah.required_if' => 'Nomor rumah wajib diisi untuk warga Taman Gading.',
            'nomor_rumah.regex' => 'Nomor rumah hanya boleh berisi huruf, angka, garis miring, dan tanda minus.',
            'alamat.required_if' => 'Alamat lengkap wajib diisi untuk nasabah umum.',
        ];
    }

    public static function decimalFits(string|int $value, string $maximum, int $scale, bool $wholeNumber = false): bool
    {
        $value = (string) $value;
        if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
            return false;
        }

        $fraction = str_contains($value, '.') ? substr(strrchr($value, '.'), 1) : '';

        return strlen($fraction) <= $scale
            && (! $wholeNumber || trim($fraction, '0') === '')
            && bccomp(bcadd($value, '0', $scale), $maximum, $scale) <= 0;
    }

    public static function decimalFixed(string|int $value, int $scale): string
    {
        $value = (string) $value;
        if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
            throw new InvalidArgumentException('Invalid decimal value.');
        }

        return bcadd($value, '0', $scale);
    }

    public static function decimalRound(string|int|float $value, int $scale): string
    {
        if (is_float($value)) {
            if (! is_finite($value)) {
                throw new InvalidArgumentException('Invalid decimal value.');
            }

            $value = number_format($value, max($scale + 2, 8), '.', '');
        }

        $value = (string) $value;
        if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
            throw new InvalidArgumentException('Invalid decimal value.');
        }

        [, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $rounded = self::decimalFixed($value, $scale);

        if (isset($fraction[$scale]) && $fraction[$scale] >= '5') {
            $increment = $scale === 0 ? '1' : '0.'.str_repeat('0', $scale - 1).'1';
            $rounded = bcadd($rounded, $increment, $scale);
        }

        return $rounded;
    }

    public static function decimalFormat(
        string|int|float $value,
        int $scale,
        string $decimalSeparator = '.',
        string $thousandsSeparator = ','
    ): string {
        $rounded = self::decimalRound($value, $scale);
        [$whole, $fraction] = array_pad(explode('.', $rounded, 2), 2, '');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', $thousandsSeparator, $whole);

        return $scale === 0 ? $whole : $whole.$decimalSeparator.$fraction;
    }

    public static function decimalSum(iterable $values, int $scale): string
    {
        $total = $scale === 0 ? '0' : '0.'.str_repeat('0', $scale);

        foreach ($values as $value) {
            $value = (string) $value;
            if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
                throw new InvalidArgumentException('Invalid decimal value.');
            }

            $total = bcadd($total, $value, $scale);
        }

        return $total;
    }
}
