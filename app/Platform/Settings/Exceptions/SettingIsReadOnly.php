<?php

declare(strict_types=1);

namespace App\Platform\Settings\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * A setting that the server's environment sets cannot be changed from a screen (F-005). A validation error, so a
 * form shows it next to the field.
 */
final class SettingIsReadOnly extends ValidationException
{
    public const string MESSAGE = 'Diatur oleh server. Pengaturan ini tidak bisa diubah dari sini.';

    public static function for(string $key): self
    {
        return self::withMessages([$key => self::MESSAGE]);
    }
}
