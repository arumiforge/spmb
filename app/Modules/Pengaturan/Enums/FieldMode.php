<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/**
 * How a form field is asked (D-037, D-228): the applicant must fill it, may leave it empty, only staff fill it (not on
 * the public form), or it is not asked at all.
 */
enum FieldMode: string
{
    case Required = 'required';
    case Optional = 'optional';
    case Staff = 'staff';
    case Hidden = 'hidden';

    /** Whether the public form shows the field. */
    public function isPublic(): bool
    {
        return $this === self::Required || $this === self::Optional;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $mode): string => $mode->value, self::cases());
    }
}
