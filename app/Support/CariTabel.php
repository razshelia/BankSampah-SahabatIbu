<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;

/**
 * Pencarian teks pada daftar bertabel.
 *
 * Aman karena: (1) kata kunci hanya diterima bila berupa teks biasa dan dipotong 80 karakter,
 * (2) nilai selalu dikirim sebagai parameter terikat, tidak pernah disambung ke SQL,
 * (3) karakter khusus LIKE (% _ dan pemisah) dinetralkan agar kata kunci dibaca apa adanya,
 * (4) nama kolom hanya berasal dari kode (daftar tetap), bukan dari masukan pengguna.
 */
final class CariTabel
{
    private const ESC = '|';

    /** Ambil kata kunci dari query string; null bila kosong atau bukan teks. */
    public static function kata(Request $request, string $kunci = 'q'): ?string
    {
        $nilai = $request->query($kunci);
        if (! is_string($nilai)) {
            return null;
        }

        $nilai = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $nilai) ?? '';
        $nilai = trim(mb_substr($nilai, 0, 80));

        return $nilai === '' ? null : $nilai;
    }

    /** Pola LIKE "mengandung" dengan karakter khusus dinetralkan. */
    public static function pola(string $kata): string
    {
        return '%'.str_replace(
            [self::ESC, '%', '_'],
            [self::ESC.self::ESC, self::ESC.'%', self::ESC.'_'],
            $kata
        ).'%';
    }

    /**
     * Tambahkan kondisi "salah satu kolom (atau kolom relasi) mengandung kata".
     *
     * @param  EloquentBuilder|QueryBuilder  $query
     * @param  list<string>  $kolom  nama kolom tetap, boleh diawali tabel (mis. "kode", "users.name")
     * @param  array<string, list<string>>  $relasi  nama relasi => kolom tetap pada relasi itu
     */
    public static function terapkan($query, array $kolom, ?string $kata, array $relasi = []): void
    {
        if ($kata === null || $kata === '') {
            return;
        }

        $pola = self::pola($kata);
        $cocok = function ($w, array $daftar) use ($pola) {
            foreach ($daftar as $k) {
                if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $k)) {
                    continue;
                }
                $w->orWhereRaw($k.' LIKE ? ESCAPE \''.self::ESC.'\'', [$pola]);
            }
        };

        $query->where(function ($w) use ($kolom, $relasi, $cocok) {
            $cocok($w, $kolom);
            foreach ($relasi as $nama => $daftar) {
                $w->orWhereHas($nama, fn ($r) => $r->where(fn ($x) => $cocok($x, $daftar)));
            }
        });
    }
}
