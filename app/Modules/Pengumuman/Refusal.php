<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman;

use Illuminate\Validation\ValidationException;

/** Refuses an action of this module with a message from the lang file `Pengumuman` (`errors.*`) on one form field. */
final class Refusal
{
    public const int REASON_MIN = 5;

    public const int REASON_MAX = 255;

    /**
     * @param  array<string, string>  $replace
     *
     * @throws ValidationException
     */
    public static function on(string $field, string $error, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => (string) __('Pengumuman.errors.'.$error, $replace)]);
    }

    /**
     * The trimmed reason staff give for a step back.
     *
     * @throws ValidationException
     */
    public static function reason(string $reason): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > self::REASON_MAX) {
            self::on('reason', 'reason', ['min' => (string) self::REASON_MIN, 'max' => (string) self::REASON_MAX]);
        }

        return $reason;
    }
}
