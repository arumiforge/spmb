<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\RunStatus;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * `/`, `/en` and `/ar` on the central hosts (D-166, D-167): the portal front page and the Platform Admin home are
 * bound to the central hosts (a school's host keeps its own pages), carry no school's branding or data (also not
 * after a school's request in the same worker, Octane), and the Platform Admin home reads central tables only.
 */
beforeEach(function (): void {
    $this->withoutVite();
    config(['inertia.ssr.enabled' => false]);
});

it('leaves a school host its own home page in every language', function (string $path): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $this->get('http://a.test'.$path)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Beranda', shouldExist: false)
            ->missing('contact')
            ->etc());
})->with(['/', '/en', '/ar']);

it('shows no school branding on the front page, also right after a school request', function (string $path): void {
    schoolSetting('a', 'school.identity.name', 'Sekolah Rahasia A');
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $this->get('http://a.test'.$path)->assertSee('Sekolah Rahasia A');
    expect(School::current())->toBeNull();

    $this->get('http://localhost'.$path)
        ->assertOk()
        ->assertDontSee('Sekolah Rahasia A')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Landing', shouldExist: false)
            ->where('school.name', config('app.name'))
            ->where('features', [])
            ->where('can', [])
            ->etc());
})->with(['/', '/en', '/ar']);

it('reads only central tables for the Platform Admin home', function (): void {
    $a = school('a', makeCurrent: false);
    school('b', makeCurrent: false);
    ProvisioningRun::query()->forceCreate(['school_id' => $a->id, 'status' => RunStatus::Done, 'options' => []]);

    $connections = [];
    DB::listen(static function (QueryExecuted $query) use (&$connections): void {
        $connections[$query->connectionName] = true;
    });

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://localhost/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Beranda')
            ->missing('runs.0.database_name')
            ->missing('runs.0.options')
            ->missing('runs.0.temporary_password')
            ->etc());

    expect(array_keys($connections))->not->toContain('tenant')
        ->and(School::current())->toBeNull();
});

it('never shows the Platform Admin home on a school host', function (): void {
    school('a', makeCurrent: false);

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Beranda', shouldExist: false)
            ->missing('schools')
            ->missing('runs')
            ->missing('failedDomains')
            ->etc());
});
