<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    private const SEARCH_ESCAPE = '|';

    public static function kata(Request $request, string $key = 'q'): ?string
    {
        $value = $request->query($key);
        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        $value = trim(mb_substr($value, 0, 80));

        return $value === '' ? null : $value;
    }

    public static function pola(string $word): string
    {
        return '%'.str_replace(
            [self::SEARCH_ESCAPE, '%', '_'],
            [self::SEARCH_ESCAPE.self::SEARCH_ESCAPE, self::SEARCH_ESCAPE.'%', self::SEARCH_ESCAPE.'_'],
            $word
        ).'%';
    }

    public static function terapkanCari($query, array $columns, ?string $word, array $relations = []): void
    {
        if ($word === null || $word === '') {
            return;
        }

        $pattern = self::pola($word);
        $matchColumns = function ($where, array $names) use ($pattern): void {
            foreach ($names as $name) {
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/', $name)) {
                    $where->orWhereRaw($name.' LIKE ? ESCAPE \''.self::SEARCH_ESCAPE.'\'', [$pattern]);
                }
            }
        };

        $query->where(function ($where) use ($columns, $relations, $matchColumns): void {
            $matchColumns($where, $columns);
            foreach ($relations as $relation => $names) {
                $where->orWhereHas($relation, fn ($related) => $related->where(fn ($nested) => $matchColumns($nested, $names)));
            }
        });
    }
}
