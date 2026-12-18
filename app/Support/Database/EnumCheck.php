<?php

declare(strict_types=1);

namespace App\Support\Database;

use BackedEnum;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * CHECK constraints generated from PHP backed enums (rewrite plan §6.1, D-187). Status codes are `text` columns with
 * `CHECK (<column> IN (…))`; native PostgreSQL enums are not used. Changing an enum's cases is a migration that calls
 * replace() with the new list.
 *
 * Usage in a migration, after Schema::create():
 *   EnumCheck::add('schools', 'status', SchoolStatus::class);
 */
final class EnumCheck
{
    private const string IDENTIFIER = '/^[a-z_][a-z0-9_]{0,62}$/';

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public static function add(string $table, string $column, string $enum, ?string $connection = null, bool $nullable = false): void
    {
        DB::connection($connection)->statement(sprintf(
            'ALTER TABLE %s ADD CONSTRAINT %s CHECK (%s)',
            self::identifier($table),
            self::name($table, $column),
            self::condition($column, $enum, $nullable),
        ));
    }

    /**
     * Drops the constraint (if any) and adds it again with the enum's current cases.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    public static function replace(string $table, string $column, string $enum, ?string $connection = null, bool $nullable = false): void
    {
        DB::connection($connection)->statement(sprintf(
            'ALTER TABLE %s DROP CONSTRAINT IF EXISTS %s',
            self::identifier($table),
            self::name($table, $column),
        ));

        self::add($table, $column, $enum, $connection, $nullable);
    }

    /**
     * Constraint name: `<table>_<column>_check` (PostgreSQL's own default for column checks).
     */
    public static function name(string $table, string $column): string
    {
        return self::identifier($table.'_'.$column.'_check');
    }

    /**
     * SQL list of the enum's values, e.g. `'active', 'suspended'`.
     *
     * @param  class-string<BackedEnum>  $enum
     */
    public static function sqlList(string $enum): string
    {
        if (! is_subclass_of($enum, BackedEnum::class)) {
            throw new InvalidArgumentException("[{$enum}] is not a backed enum.");
        }

        $values = array_map(static function (BackedEnum $case): string {
            if (! is_string($case->value)) {
                throw new InvalidArgumentException('EnumCheck supports string-backed enums only.');
            }

            return "'".str_replace("'", "''", $case->value)."'";
        }, $enum::cases());

        if ($values === []) {
            throw new InvalidArgumentException("[{$enum}] has no cases.");
        }

        return implode(', ', $values);
    }

    /**
     * @param  class-string<BackedEnum>  $enum
     */
    private static function condition(string $column, string $enum, bool $nullable): string
    {
        $column = self::identifier($column);
        $check = $column.' IN ('.self::sqlList($enum).')';

        return $nullable ? $column.' IS NULL OR '.$check : $check;
    }

    private static function identifier(string $name): string
    {
        if (preg_match(self::IDENTIFIER, $name) !== 1) {
            throw new InvalidArgumentException("Invalid SQL identifier [{$name}].");
        }

        return $name;
    }
}
