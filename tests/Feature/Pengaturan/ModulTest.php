<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Modules\FakeModules;
use Tests\Support\StaffAccounts;

/**
 * "Modul" (`/pengaturan/modul`, `sistem.modul`): core modules are always on; the others are switched through the
 * ModuleManager, only within the plan, each switch audited as a change of `school.modules`.
 */
beforeEach(function (): void {
    FakeModules::register();
});

/** @param list<string> $modules */
function moduleScreenPlan(array $modules): void
{
    $school = School::current();
    assert($school instanceof School);

    $plan = Plan::query()->create(['code' => 'modul-layar', 'name' => 'Paket modul']);
    $plan->setLimit(PlanLimitKey::Modules, $modules);
    $school->forceFill(['plan_id' => $plan->id])->save();
    resolve(PlanLimits::class)->flush();
}

it('lists core modules first and the others with their state and plan', function (): void {
    school('a');
    moduleScreenPlan(['contoh-satu']);
    resolve(ModuleManager::class)->enable('contoh-satu');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->get('http://a.test/pengaturan/modul')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Modul')
            ->where('title', 'Fitur')
            ->has('breadcrumbs', 2)
            ->where('modules.0.core', true)
            ->where('modules', function (Collection $modules): bool {
                $riwayat = $modules->firstWhere('key', 'riwayat');
                $satu = $modules->firstWhere('key', 'contoh-satu');
                $dua = $modules->firstWhere('key', 'contoh-dua');

                return $riwayat['core'] === true && $riwayat['enabled'] === true
                    && $satu['core'] === false && $satu['enabled'] === true && $satu['allowed'] === true
                    && $satu['url'] === '/pengaturan/modul/contoh-satu'
                    && $dua['allowed'] === false && $dua['enabled'] === false;
            }));
});

it('lets only people with sistem.modul in', function (): void {
    school('a');
    resolve(ModuleManager::class)->disable('contoh-satu');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/modul')->assertForbidden();
    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/modul/contoh-satu', ['enabled' => true])->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->get('http://a.test/pengaturan/modul')->assertRedirect('http://a.test/masuk');

    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeFalse();
});

it('switches a module off and on, audited', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeTrue();

    $off = $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/modul/contoh-satu', ['enabled' => false])
        ->assertRedirect('/pengaturan/modul');
    expect(StaffAccounts::flash($off)['success'] ?? null)->toBe('Contoh Satu sudah dimatikan.');

    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeFalse();

    $on = $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/modul/contoh-satu', ['enabled' => true])
        ->assertRedirect('/pengaturan/modul');
    expect(StaffAccounts::flash($on)['success'] ?? null)->toBe('Contoh Satu sudah diaktifkan.');

    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeTrue()
        ->and(AuditLog::query()->where('event', 'setting_changed')->where('auditable_id', 'school.modules')->count())->toBe(2);
});

it('refuses a module outside the plan in friendly words', function (): void {
    school('a');
    moduleScreenPlan(['contoh-satu']);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $response = $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/modul/contoh-dua', ['enabled' => true])
        ->assertRedirect('/pengaturan/modul');

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Fitur Contoh Dua belum termasuk dalam paket sekolah Anda.');
    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('contoh-dua'))->toBeFalse()
        ->and(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeFalse();
});

it('keeps a core module on', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $response = $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/modul/riwayat', ['enabled' => false])
        ->assertRedirect('/pengaturan/modul');

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Riwayat selalu aktif dan tidak bisa dimatikan.');
    school('a');
    expect(resolve(ModuleManager::class)->isEnabled('riwayat'))->toBeTrue();
});

it('answers 404 for an unknown module and validates the switch', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->put('http://a.test/pengaturan/modul/tidak-ada', ['enabled' => true])->assertNotFound();
    $this->actingAs($owner, 'web')->putJson('http://a.test/pengaturan/modul/contoh-satu', ['enabled' => 'mungkin'])
        ->assertJsonValidationErrors('enabled');
});
