<?php

declare(strict_types=1);

namespace App\Auth;

/**
 * Sign-in names (D-206): lower case letters, digits, dot, hyphen and underscore, 3 to 32 characters.
 */
final class Username
{
    public const string PATTERN = '/^[a-z0-9._-]{3,32}$/';

    public static function isValid(string $username): bool
    {
        return preg_match(self::PATTERN, $username) === 1;
    }

    /**
     * Validation rules for a username field.
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['string', 'min:3', 'max:32', 'regex:'.self::PATTERN];
    }
}
