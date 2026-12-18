<?php

declare(strict_types=1);

namespace App\Modules\Profil\Support;

use App\Auth\Accounts;
use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in account the Profil page works on: school staff on a school host, a Platform Admin on the central
 * host (Accounts::current()). The hidden support user of a Platform Admin (D-209) may look at the page but never
 * change how the account signs in: it has no password of its own, and its two-step verification and passkeys
 * belong to nobody.
 */
final class OwnAccount
{
    public static function current(): User|PlatformUser
    {
        $user = Accounts::current();
        abort_if($user === null, 403);

        return $user;
    }

    /**
     * The account, refused (403) for a support user.
     */
    public static function changeable(): User|PlatformUser
    {
        $user = self::current();
        abort_if(Accounts::isSupport($user), 403, self::copy('supportRefused'));

        return $user;
    }

    /**
     * Checks the account's own password, typed again before a security change (field `password`).
     */
    public static function confirmPassword(Request $request, User|PlatformUser $user): void
    {
        $data = $request->validate(
            ['password' => ['required', 'string', 'max:255']],
            ['password.required' => self::copy('confirmRequired')],
        );

        if (! is_string($data['password']) || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => self::copy('passwordWrong')]);
        }
    }

    /**
     * A line of lang/<locale>/Profil.php.
     *
     * @param  array<string, string|int>  $replace
     */
    public static function copy(string $key, array $replace = []): string
    {
        $line = __('Profil.'.$key, $replace);

        return is_string($line) ? $line : 'Profil.'.$key;
    }
}
