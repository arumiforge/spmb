<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportAccess;
use App\Central\Support\SupportSessionEndReason;
use App\Models\User;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Plans\PlanPeriod;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Date;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SupportFixtures;

/**
 * Support access (D-209): the grant service, the school page and the platform page.
 */
function access(): SupportAccess
{
    return resolve(SupportAccess::class);
}

it('offers only roles without interview or security permissions, Admin Sekolah first by default', function (): void {
    school('a');

    $roles = access()->allowedRoles();

    expect($roles)->toContain(SchoolRole::AdminSekolah)
        ->and($roles)->not->toContain(SchoolRole::SuperAdmin)
        ->and(SupportAccess::DEFAULT_ROLE)->toBe(SchoolRole::AdminSekolah);
});

it('starts a grant, mirrors the settings and audits it in both logs', function (): void {
    $admin = SupportFixtures::superAdmin();
    $this->actingAs($admin);

    $grant = access()->start($admin, Date::now()->addDays(2), SchoolRole::Panitia);

    expect($grant->isActive())->toBeTrue()
        ->and($grant->role)->toBe(SchoolRole::Panitia)
        ->and($grant->granted_by_name)->toBe($admin->name)
        ->and(resolve(SchoolSettings::class)->get('support.access.enabled'))->toBeTrue()
        ->and(resolve(SchoolSettings::class)->get('support.access.until')?->timestamp)->toBe($grant->until->timestamp)
        ->and(CentralAuditLog::query()->where('auditable_id', (string) $grant->id)->where('school_id', school('a')->id)->exists())->toBeTrue()
        ->and(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeTrue();

    access()->end($admin);

    expect($grant->refresh()->ended_at)->not->toBeNull()
        ->and($grant->ended_by)->toBe($admin->name)
        ->and(resolve(SchoolSettings::class)->get('support.access.enabled'))->toBeFalse()
        ->and(access()->activeGrant())->toBeNull();
});

it('refuses a grant past the platform limit, in the past, for a forbidden role or without the plan', function (): void {
    $admin = SupportFixtures::superAdmin();

    expect(fn (): SupportGrant => access()->start($admin, Date::now()->addDays(access()->maxGrantDays() + 1)))->toThrow(LogicException::class)
        ->and(fn (): SupportGrant => access()->start($admin, Date::now()->subMinute()))->toThrow(LogicException::class)
        ->and(fn (): SupportGrant => access()->start($admin, Date::now()->addDay(), SchoolRole::SuperAdmin))->toThrow(LogicException::class);

    $plan = Plan::query()->create(['code' => 'tanpa', 'name' => 'Tanpa', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::SupportAccess, false);
    school('a')->forceFill(['plan_id' => $plan->id])->save();
    resolve(PlanLimits::class)->flush();

    expect(fn (): SupportGrant => access()->start($admin, Date::now()->addDay()))->toThrow(LogicException::class)
        ->and(SupportGrant::query()->count())->toBe(0);
});

it('counts a grant past its end time as ended and puts the mirror right', function (): void {
    $grant = SupportFixtures::grant(hours: 1);

    $this->travel(2)->hours();

    expect($grant->refresh()->isActive())->toBeFalse()
        ->and(access()->activeGrant())->toBeNull();

    access()->syncSettings();

    expect(resolve(SchoolSettings::class)->get('support.access.enabled'))->toBeFalse();
});

it('shows the school page to a Super Admin and switches access on and off', function (): void {
    $admin = SupportFixtures::superAdmin();
    School::forgetCurrent();

    $this->actingAs($admin)->get('http://a.test/pengguna/keamanan/akses-dukungan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Dukungan/AksesDukungan', false)
            ->where('grant', null)
            ->where('planAllows', true)
            ->where('defaultRole', 'admin-sekolah')
            ->has('roles')
            ->has('sessions', 0)
            ->etc());

    $until = Date::now()->setTimezone('Asia/Jakarta')->addDays(3)->format('Y-m-d\TH:i');

    $this->actingAs($admin)->post('http://a.test/pengguna/keamanan/akses-dukungan', ['until' => $until, 'role' => 'panitia'])
        ->assertRedirect();

    school('a');
    expect(access()->activeGrant()?->role)->toBe(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->actingAs($admin)->postJson('http://a.test/pengguna/keamanan/akses-dukungan', [
        'until' => Date::now()->addDays(30)->format('Y-m-d\TH:i'),
    ])->assertJsonValidationErrors('until');

    $this->actingAs($admin)->postJson('http://a.test/pengguna/keamanan/akses-dukungan', ['until' => $until, 'role' => 'super-admin'])
        ->assertJsonValidationErrors('role');

    $this->actingAs($admin)->delete('http://a.test/pengguna/keamanan/akses-dukungan')->assertRedirect();

    school('a');
    expect(access()->activeGrant())->toBeNull();
});

it('keeps the school page from staff without the security permission', function (): void {
    SupportFixtures::superAdmin();
    $staff = User::factory()->create();
    $staff->assignRole(SchoolRole::AdminSekolah->value);
    School::forgetCurrent();

    $this->actingAs($staff)->get('http://a.test/pengguna/keamanan/akses-dukungan')->assertForbidden();
    $this->actingAs($staff)->post('http://a.test/pengguna/keamanan/akses-dukungan', ['until' => '2030-01-01T10:00'])->assertForbidden();
});

it('lists past support sessions on the school page and ends an open one', function (): void {
    $grant = SupportFixtures::grant();
    $admin = User::query()->where('name', 'Bu Kepala A')->firstOrFail();
    $platformAdmin = SupportFixtures::platformAdmin('Rina Platform');
    $session = SupportSession::factory()->create(['support_grant_id' => $grant->id, 'platform_user_id' => $platformAdmin->id]);
    School::forgetCurrent();

    $this->actingAs($admin)->get('http://a.test/pengguna/keamanan/akses-dukungan')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('sessions', 1)
            ->where('sessions.0.platformUserName', 'Rina Platform')
            ->where('sessions.0.open', true)
            ->etc());

    $this->actingAs($admin)->delete('http://a.test/pengguna/keamanan/akses-dukungan/sesi/'.$session->id)->assertRedirect();

    expect($session->refresh()->ended_at)->not->toBeNull()
        ->and($session->end_reason)->toBe(SupportSessionEndReason::EndedBySchool);
});

it('lists active grants on the platform page without any school data', function (): void {
    $grant = SupportFixtures::grant('a');
    SupportFixtures::grant('b', hours: 1);
    School::forgetCurrent();
    $this->travel(2)->hours();

    $this->actingAs(SupportFixtures::platformAdmin(), 'platform')->get('http://localhost/akses-dukungan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/AksesDukungan', false)
            ->has('grants', 1)
            ->where('grants.0.id', $grant->id)
            ->where('grants.0.schoolName', 'Sekolah A')
            ->where('grants.0.role', 'admin-sekolah')
            ->etc());
});

it('asks a guest on the central host to sign in', function (): void {
    $this->getJson('http://localhost/akses-dukungan')->assertUnauthorized();
    $this->postJson('http://localhost/akses-dukungan/1/masuk')->assertUnauthorized();
});
