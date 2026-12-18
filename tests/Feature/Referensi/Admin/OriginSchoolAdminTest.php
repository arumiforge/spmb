<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ReferenceFixtures;

/**
 * Staff pages of the school's own origin-school list (`/admin/referensi/sekolah`): access per route, the
 * refusals of the national list and duplicates, region checks, audit rows and the main flow on two presets.
 */
const ORIGIN_BASE = 'http://a.test/admin/referensi/sekolah';

/** @return array<string, string|null> a valid form for a fixture region (Susukan, Banjarnegara). */
function originForm(array $overrides = []): array
{
    return [
        'name' => 'SDLB Contoh Harapan',
        'npsn' => null,
        'level' => 'sdlb',
        'status' => 'swasta',
        'province_code' => '33',
        'regency_code' => '33.04',
        'district_code' => '33.04.01',
        'village_code' => '33.04.01.2002',
        ...$overrides,
    ];
}

function originSchool(array $attributes = []): OriginSchoolLocal
{
    $school = new OriginSchoolLocal;
    $school->forceFill([
        'name' => 'SD Contoh Lama',
        'npsn' => null,
        'level' => 'sd',
        'status' => null,
        'province_code' => '33',
        'province_name' => 'Jawa Tengah',
        'regency_code' => '33.04',
        'regency_name' => 'Kabupaten Banjarnegara',
        'district_code' => '33.04.01',
        'district_name' => 'Susukan',
        'village_code' => null,
        'village_name' => null,
        'is_active' => true,
        ...$attributes,
    ])->save();

    return $school;
}

function staff(bool $allowed = true): User
{
    Gate::define('referensi.kelola', fn (): bool => $allowed);

    return User::factory()->create();
}

beforeEach(function (): void {
    $this->withoutVite();
    school('a');
});

/** @return array<string, array{0: string, 1: string, 2: bool}> route => method, path suffix, needs a row */
dataset('origin routes', [
    'index' => ['get', '', false],
    'store' => ['post', '', false],
    'update' => ['put', '/{id}', true],
    'deactivate' => ['post', '/{id}/nonaktifkan', true],
    'activate' => ['post', '/{id}/aktifkan', true],
]);

function originUrl(string $suffix, ?OriginSchoolLocal $row): string
{
    return ORIGIN_BASE.str_replace('{id}', (string) $row?->id, $suffix);
}

it('lets staff with the ability use every route', function (string $method, string $suffix, bool $needsRow): void {
    $row = $needsRow ? originSchool() : null;
    $user = staff();

    $response = $this->actingAs($user)->{$method}(originUrl($suffix, $row), $method === 'get' ? [] : originForm());

    $method === 'get' ? $response->assertOk() : $response->assertRedirect(ORIGIN_BASE);
})->with('origin routes');

it('refuses staff without the ability', function (string $method, string $suffix, bool $needsRow): void {
    $row = $needsRow ? originSchool() : null;

    $this->actingAs(staff(false))->{$method}(originUrl($suffix, $row), originForm())->assertForbidden();
})->with('origin routes');

it('asks guests to sign in', function (string $method, string $suffix, bool $needsRow): void {
    $row = $needsRow ? originSchool() : null;

    $this->{$method.'Json'}(originUrl($suffix, $row), originForm())->assertUnauthorized();
})->with('origin routes');

it('is not found when the module is off', function (string $method, string $suffix, bool $needsRow): void {
    $row = $needsRow ? originSchool() : null;
    $user = staff();
    resolve(ModuleManager::class)->disable('referensi');
    School::forgetCurrent();

    $this->actingAs($user)->{$method}(originUrl($suffix, $row), originForm())->assertNotFound();
})->with('origin routes');

it('lists only the rows that match the search and filters', function (): void {
    originSchool(['name' => 'SD Contoh Lama']);
    originSchool(['name' => 'MI Contoh Baru', 'level' => 'mi', 'npsn' => '12345678']);
    originSchool(['name' => 'SD Contoh Tutup', 'is_active' => false]);
    $this->actingAs(staff());

    $this->get(ORIGIN_BASE)->assertInertia(fn (Assert $page): Assert => $page
        ->component('Referensi/Sekolah')
        ->has('schools.data', 3)
        ->where('schools.meta.total', 3)
        ->where('schools.data.0.name', 'MI Contoh Baru')
        ->has('levels', 5)
        ->has('statuses', 2));

    $this->get(ORIGIN_BASE.'?q=1234')->assertInertia(fn (Assert $page): Assert => $page
        ->has('schools.data', 1)
        ->where('schools.data.0.npsn', '12345678'));

    $this->get(ORIGIN_BASE.'?q=contoh+lama')->assertInertia(fn (Assert $page): Assert => $page
        ->has('schools.data', 1)
        ->where('schools.data.0.name', 'SD Contoh Lama'));

    $this->get(ORIGIN_BASE.'?filter[status]=nonaktif')->assertInertia(fn (Assert $page): Assert => $page
        ->has('schools.data', 1)
        ->where('schools.data.0.isActive', false)
        ->where('schools.meta.filters.status', 'nonaktif'));

    $this->get(ORIGIN_BASE.'?filter[jenjang]=mi&sort=-nama')->assertInertia(fn (Assert $page): Assert => $page
        ->has('schools.data', 1)
        ->where('schools.data.0.level', 'mi')
        ->where('schools.meta.sort', '-nama'));
});

it('refuses an NPSN that is already on the national list', function (): void {
    [$npsn, $name] = ReferenceFixtures::SCHOOLS[0];
    $this->actingAs(staff());

    $this->postJson(ORIGIN_BASE, originForm(['npsn' => $npsn]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['npsn' => strtr(__('Referensi.npsnInReference'), ['{0}' => $name])]);

    school('a');
    expect(OriginSchoolLocal::query()->count())->toBe(0);
});

it('refuses an NPSN or a name the school already has', function (): void {
    $existing = originSchool(['name' => 'SDLB Contoh Harapan', 'npsn' => '12345678']);
    $this->actingAs(staff());

    $this->postJson(ORIGIN_BASE, originForm(['name' => 'SDLB Lain', 'npsn' => '12345678']))
        ->assertJsonValidationErrors(['npsn' => strtr(__('Referensi.npsnTaken'), ['{0}' => 'SDLB Contoh Harapan'])]);
    $this->postJson(ORIGIN_BASE, originForm(['name' => '  sdlb   contoh HARAPAN ']))
        ->assertJsonValidationErrors(['name' => strtr(__('Referensi.duplicate'), ['{0}' => 'Susukan'])]);
    // The same name in another district is a different school.
    $this->postJson(ORIGIN_BASE, originForm(['district_code' => '33.04.02', 'village_code' => null]))
        ->assertRedirect();
    // Saving a school with its own NPSN and name is fine.
    $this->putJson(ORIGIN_BASE.'/'.$existing->id, originForm(['npsn' => '1234 5678']))
        ->assertRedirect();

    school('a');
    expect(OriginSchoolLocal::query()->count())->toBe(2);
});

it('checks the form and the region chain', function (array $overrides, string $field): void {
    $this->actingAs(staff());

    $this->postJson(ORIGIN_BASE, originForm($overrides))->assertJsonValidationErrors($field);

    school('a');
    expect(OriginSchoolLocal::query()->count())->toBe(0);
})->with([
    'no name' => [['name' => ' '], 'name'],
    'short NPSN' => [['npsn' => '1234'], 'npsn'],
    'unknown level' => [['level' => 'smp'], 'level'],
    'no district' => [['district_code' => ''], 'district_code'],
    'regency of another province' => [['regency_code' => '34.71'], 'regency_code'],
    'district of another regency' => [['district_code' => '33.74.01'], 'district_code'],
    'village of another district' => [['village_code' => '34.71.01.1001'], 'village_code'],
    'unknown village' => [['village_code' => '33.04.01.9999'], 'village_code'],
]);

it('writes an audit row for each change and never deletes', function (): void {
    $this->actingAs(staff());

    $this->post(ORIGIN_BASE, originForm())->assertRedirect();
    school('a');
    $school = OriginSchoolLocal::query()->sole();
    $this->put(ORIGIN_BASE.'/'.$school->id, originForm(['name' => 'SDLB Contoh Harapan Baru']));
    $this->post(ORIGIN_BASE.'/'.$school->id.'/nonaktifkan');
    $this->post(ORIGIN_BASE.'/'.$school->id.'/aktifkan');

    school('a');
    $events = AuditLog::query()
        ->where('auditable_type', $school->getMorphClass())
        ->where('auditable_id', (string) $school->id)->orderBy('id')->pluck('event');

    expect($events->map(fn (AuditEvent $event): string => $event->value)->all())
        ->toBe([AuditEvent::Created->value, AuditEvent::Updated->value, AuditEvent::Updated->value, AuditEvent::Updated->value])
        ->and(OriginSchoolLocal::query()->count())->toBe(1);
});

it('adds, edits, deactivates and reactivates a school', function (string $preset): void {
    $this->artisan('spmb:preset:apply', ['preset' => $preset, '--school' => ['a'], '--overwrite' => true])
        ->assertSuccessful();
    school('a');
    $this->actingAs(staff());

    $this->from(ORIGIN_BASE)->post(ORIGIN_BASE, originForm(['npsn' => ' 1234 5678 ', 'status' => null]))
        ->assertRedirect(ORIGIN_BASE);

    school('a');
    $school = OriginSchoolLocal::query()->sole();
    expect($school->only(['name', 'npsn', 'status', 'district_name', 'village_name', 'is_active']))->toBe([
        'name' => 'SDLB Contoh Harapan',
        'npsn' => '12345678',
        'status' => null,
        'district_name' => 'Susukan',
        'village_name' => 'Derik',
        'is_active' => true,
    ]);

    $this->put(ORIGIN_BASE.'/'.$school->id, originForm([
        'name' => 'SDLB Contoh Kricak',
        'province_code' => '34',
        'regency_code' => '34.71',
        'district_code' => '34.71.01',
        'village_code' => null,
    ]))->assertRedirect();

    school('a');
    $school->refresh();
    expect($school->name)->toBe('SDLB Contoh Kricak')
        ->and($school->regency_name)->toBe('Kota Yogyakarta')
        ->and($school->village_code)->toBeNull();

    $this->post(ORIGIN_BASE.'/'.$school->id.'/nonaktifkan')->assertRedirect();
    school('a');
    expect($school->refresh()->is_active)->toBeFalse();

    $this->post(ORIGIN_BASE.'/'.$school->id.'/aktifkan')->assertRedirect();
    school('a');
    expect($school->refresh()->is_active)->toBeTrue();

    $this->get(ORIGIN_BASE)->assertInertia(fn (Assert $page): Assert => $page
        ->component('Referensi/Sekolah')
        ->where('schools.data.0.name', 'SDLB Contoh Kricak')
        ->where('schools.data.0.isActive', true));
})->with(['umum', 'demo']);
