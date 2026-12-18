<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Central\Support\SupportAccess;
use App\Console\Commands\Testing\BrowserFixture;
use App\Models\User;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Support access (D-209) switched on in the current school (`--school`): a new Super Admin starts a grant.
 * `$data`: `role` (default admin-sekolah), `hours` (default 2).
 */
final class SupportGrant implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        $school = School::current() ?? throw new RuntimeException('Run the support-grant fixture with --school.');
        resolve(RoleSynchronizer::class)->sync();

        $user = User::factory()->create(['name' => 'Kepala '.Str::random(6)]);
        $user->assignRole(SchoolRole::SuperAdmin->value);

        $role = SchoolRole::from(is_string($data['role'] ?? null) ? $data['role'] : SchoolRole::AdminSekolah->value);
        $hours = is_int($data['hours'] ?? null) ? $data['hours'] : 2;

        $grant = resolve(SupportAccess::class)->start($user, Date::now()->addHours($hours), $role);

        return [
            'grantId' => $grant->id,
            'schoolName' => $school->name,
            'superAdminId' => $user->id,
        ];
    }
}
