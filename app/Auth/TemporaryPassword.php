<?php

declare(strict_types=1);

namespace App\Auth;

use Illuminate\Support\Str;

/**
 * Temporary passwords for new accounts and admin resets (D-207): shown once, never emailed, and the account gets
 * `password_change_required`. Sixteen letters and digits: easy to read out and type, no look-alike symbols.
 */
final class TemporaryPassword
{
    public const int LENGTH = 16;

    public static function generate(): string
    {
        return Str::password(self::LENGTH, symbols: false);
    }
}
