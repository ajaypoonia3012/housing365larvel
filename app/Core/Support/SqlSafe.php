<?php

namespace App\Core\Support;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

final class SqlSafe
{
    public const LIKE_ESCAPE = '!';

    /**
     * Escape LIKE wildcards (%, _, and the escape character itself) so user input is matched literally.
     */
    public static function escapeLike(string $value, string $escapeChar = self::LIKE_ESCAPE): string
    {
        return str_replace(
            [$escapeChar, '%', '_'],
            [$escapeChar . $escapeChar, $escapeChar . '%', $escapeChar . '_'],
            $value
        );
    }

    /**
     * Apply a parameterized LIKE constraint with safe wildcard escaping across one or more allowlisted columns.
     *
     * @param  array<int, string>|string  $columns
     */
    public static function whereLike(
        Builder $query,
        array|string $columns,
        string $value,
        bool $prefixWildcard = true,
        bool $suffixWildcard = true,
        bool $caseInsensitive = false
    ): Builder {
        $cols = is_array($columns) ? $columns : [$columns];
        foreach ($cols as $col) {
            self::assertIdentifier($col);
        }

        $escaped = self::escapeLike($value);
        $pattern = ($prefixWildcard ? '%' : '') . ($caseInsensitive ? mb_strtolower($escaped) : $escaped) . ($suffixWildcard ? '%' : '');
        $escapeSql = self::LIKE_ESCAPE;

        return $query->where(function (Builder $sub) use ($cols, $pattern, $caseInsensitive, $escapeSql): void {
            foreach ($cols as $index => $col) {
                $sql = $caseInsensitive
                    ? "LOWER({$col}) LIKE ? ESCAPE '{$escapeSql}'"
                    : "{$col} LIKE ? ESCAPE '{$escapeSql}'";

                if ($index === 0) {
                    $sub->whereRaw($sql, [$pattern]);
                } else {
                    $sub->orWhereRaw($sql, [$pattern]);
                }
            }
        });
    }

    /**
     * Strictly normalize user query input; rejects arrays/objects that could cause type or binding errors.
     */
    public static function stringInput(mixed $value, int $maxLength = 150): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, $maxLength);
    }

    /**
     * Strictly allowlist SQL sort column from a predefined map.
     *
     * @param  array<string, string>  $allowlist  Map of public sort key => SQL column name
     */
    public static function allowlistedSortColumn(?string $key, array $allowlist, string $defaultKey): string
    {
        $resolvedKey = ($key !== null && array_key_exists($key, $allowlist)) ? $key : $defaultKey;
        $column = $allowlist[$resolvedKey];
        self::assertIdentifier($column);

        return $column;
    }

    public static function sortDirection(?string $direction, string $default = 'asc'): string
    {
        $normalized = strtolower(trim((string) $direction));

        return in_array($normalized, ['asc', 'desc'], true) ? $normalized : $default;
    }

    private static function assertIdentifier(string $identifier): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $identifier)) {
            throw new InvalidArgumentException("Invalid SQL identifier: {$identifier}");
        }
    }
}
