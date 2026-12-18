<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * TESTING ONLY: a new account for the sign-in specs, with a random username and the password `rahasia-uji-123`.
 * With `--school` it is school staff, without it a Platform Admin. Data (all optional):
 * - `role`: a school role value (`super-admin` must turn on two-step verification by default);
 * - `twoFactorSecret`: two-step verification already on, with this authenticator secret;
 * - `mustChangePassword`: the password is a temporary one.
 */
final class AuthAccount implements BrowserFixture
{
    public const string PASSWORD = 'rahasia-uji-123';

    public function __invoke(array $data): array
    {
        $username = 'uji.'.Str::lower(Str::random(8));
        $attributes = [
            'name' => 'Uji '.Str::ucfirst(Str::lower(Str::random(6))),
            'username' => $username,
            'email' => $username.'@contoh.test',
            'password' => self::PASSWORD,
        ];

        $factory = School::current() instanceof School ? User::factory() : PlatformUser::factory();

        if (isset($data['twoFactorSecret']) && is_string($data['twoFactorSecret'])) {
            $factory = $factory->twoFactor($data['twoFactorSecret']);
        }

        if (($data['mustChangePassword'] ?? false) === true) {
            $factory = $factory->mustChangePassword();
        }

        $account = $factory->create($attributes);

        if ($account instanceof User && isset($data['role']) && is_string($data['role'])) {
            resolve(RoleSynchronizer::class)->sync();
            $account->assignRole(SchoolRole::from($data['role'])->value);
        }

        return [
            'name' => $account->name,
            'username' => $username,
            'email' => $attributes['email'],
            'password' => self::PASSWORD,
        ];
    }
}
