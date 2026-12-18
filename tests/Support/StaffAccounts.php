<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Plans\Models\Plan;
use Illuminate\Testing\TestResponse;
use Inertia\Support\SessionKey;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff accounts for the Pengguna tests: the current school's roles written once, then users with given roles.
 */
final class StaffAccounts
{
    /**
     * A staff user of the current school with the given roles (and direct permissions). A Super Admin gets two-step
     * verification, which the role always requires (D-207), so it reaches the page; other roles start without it.
     *
     * @param  list<string>  $permissions
     */
    public static function make(SchoolRole|array $roles = [], array $permissions = [], array $attributes = []): User
    {
        self::roles();

        $roles = is_array($roles) ? $roles : [$roles];
        $factory = in_array(SchoolRole::SuperAdmin, $roles, true) ? User::factory()->twoFactor() : User::factory();

        $user = $factory->create($attributes);
        $user->syncRoles(array_map(static fn (SchoolRole $role): string => $role->value, $roles));

        if ($permissions !== []) {
            $user->givePermissionTo($permissions);
        }

        return $user->fresh() ?? $user;
    }

    /**
     * Writes the role and permission rows of the current school (idempotent).
     */
    public static function roles(): void
    {
        resolve(RoleSynchronizer::class)->sync();
    }

    /**
     * Inertia flash data of a redirect (`success`, `error`, `temporaryPassword`). Read from the request's own session
     * store: the app's store is replaced when the school is forgotten at the end of the request (PrefixCacheTask).
     * Each request needs its own `actingAs()`, and `school()` again before touching the school's database.
     *
     * @param  TestResponse<Response>  $response
     * @return array<string, mixed>
     */
    public static function flash(TestResponse $response): array
    {
        /** @var array<string, mixed> $flash */
        $flash = $response->baseRequest->session()->get(SessionKey::FLASH_DATA, []);

        return $flash;
    }

    /**
     * Puts the current school on a plan that allows `$staff` staff accounts.
     */
    public static function limit(int $staff): void
    {
        $school = School::current();
        assert($school instanceof School);

        $plan = Plan::query()->create(['code' => 'batas-'.$staff, 'name' => 'Batas '.$staff]);
        $plan->setLimit('staff_accounts', $staff);
        $school->forceFill(['plan_id' => $plan->id])->save();
    }
}
