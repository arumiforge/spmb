<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\SupportAccess;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Testing\TestResponse;

/**
 * Support access (D-209) for tests: a school's Super Admin, an active grant and a full hand-over.
 */
final class SupportFixtures
{
    /**
     * A Super Admin of school `$key` (roles synchronised); the school stays current.
     */
    public static function superAdmin(string $key = 'a'): User
    {
        school($key);
        resolve(RoleSynchronizer::class)->sync();

        $user = User::factory()->twoFactor()->create(['name' => 'Bu Kepala '.strtoupper($key)]);
        $user->assignRole(SchoolRole::SuperAdmin->value);

        return $user;
    }

    /**
     * An active grant of school `$key`, started by its Super Admin through the service (mirrors the settings).
     */
    public static function grant(string $key = 'a', SchoolRole $role = SchoolRole::AdminSekolah, int $hours = 24): SupportGrant
    {
        $admin = self::superAdmin($key);

        return resolve(SupportAccess::class)->start($admin, Date::now()->addHours($hours), $role);
    }

    public static function platformAdmin(string $name = 'Rina Platform'): PlatformUser
    {
        return PlatformUser::factory()->twoFactor()->create(['name' => $name]);
    }

    /**
     * "Masuk" on the central host: returns the signed hand-over URL on the school's primary domain.
     */
    public static function handoverUrl(SupportGrant $grant, PlatformUser $admin): string
    {
        School::forgetCurrent();
        resolve('auth')->forgetGuards();

        $response = test()->actingAs($admin, 'platform')
            ->post('http://localhost/akses-dukungan/'.$grant->id.'/masuk')
            ->assertRedirect();

        // The next request starts without the platform user (like a new browser on the school host).
        resolve('auth')->forgetGuards();
        test()->flushSession();

        return (string) $response->headers->get('Location');
    }

    /**
     * Opens the hand-over URL and keeps the school session cookie for the next requests.
     */
    public static function enter(string $url): TestResponse
    {
        resolve('auth')->forgetGuards();
        $response = test()->get($url);
        $cookie = $response->getCookie((string) config('session.cookie'));

        if ($cookie !== null) {
            test()->withCookie((string) config('session.cookie'), (string) $cookie->getValue());
        }

        return $response;
    }
}
