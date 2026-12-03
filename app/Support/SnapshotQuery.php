<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Bantu query ke kolom snapshot (kolom jsonb) pada surat peringatan & berita acara konseling.
 * Memakai operator jsonb PostgreSQL (#>>). Snapshot yang ter-encode dua kali (jadi string JSON)
 * menghasilkan NULL sehingga tidak pernah membuat query error.
 */
class SnapshotQuery
{
    /** Ekspresi SQL nilai teks pada path JSON, mis. path('edu_student_sp_letters.snapshot', 'student.class'). */
    public static function path(string $column, string $path): string
    {
        $keys = implode(',', array_map(fn ($k) => str_replace(['\\', '"'], '', $k), explode('.', $path)));

        return "({$column}::jsonb #>> '{{$keys}}')";
    }

    /** where path = nilai. Nilai kosong diabaikan. */
    public static function whereEquals(Builder $query, string $column, string $path, $value): Builder
    {
        if ($value === null || $value === '') {
            return $query;
        }

        return $query->whereRaw(self::path($column, $path) . ' = ?', [(string) $value]);
    }

    /** Kondisi LIKE pada beberapa path (untuk pencarian); dipakai di dalam closure where(). */
    public static function orLike(Builder $query, string $column, array $paths, string $keyword): Builder
    {
        foreach ($paths as $path) {
            $query->orWhereRaw(self::path($column, $path) . ' ILIKE ?', ['%' . $keyword . '%']);
        }

        return $query;
    }

    /** Nilai unik pada path JSON (untuk isi dropdown filter), terurut alami. */
    public static function options(Builder $query, string $column, string $path): Collection
    {
        return $query->whereNotNull($column)
            ->selectRaw('DISTINCT ' . self::path($column, $path) . ' AS v')
            ->pluck('v')
            ->filter(fn ($v) => $v !== null && trim((string) $v) !== '')
            ->sort_order(sort_order_NATURAL | sort_order_FLAG_CASE)
            ->values();
    }
}
