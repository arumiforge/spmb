<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A school-local clock time (`time` column) read and written as `H:i`, e.g. `07:30`. PostgreSQL returns `H:i:s`;
 * seconds are never used for test sessions.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class ClockTime implements CastsAttributes
{
    public const string PATTERN = '/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/';

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return is_string($value) && $value !== '' ? substr($value, 0, 5) : null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            throw new InvalidArgumentException(sprintf('The %s value must be a clock time like 07:30.', $key));
        }

        return substr($value, 0, 5).':00';
    }
}
