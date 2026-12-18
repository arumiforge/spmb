<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Checklist\ChecklistItem;
use App\Modules\Pengaturan\Checklist\SetupChecklist;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The setup checklist on the school dashboard (D-203, D-227): items registered by Pengaturan, computed per request
 * from the school's data, shown only to staff who may set up the school and filtered by each item's permission.
 */
const CHECKLIST_KEYS = ['identity', 'logo', 'academic_year', 'classes', 'wave', 'documents', 'form', 'team'];

/**
 * The `checklist` prop of `/dasbor` for the user (school `a`).
 *
 * @return array{items: list<array{key: string, label: string, hint: string, done: bool, url: string|null}>, done: int, total: int}|null
 */
function dashboardChecklist(User $user): ?array
{
    /** @var array{items: list<array{key: string, label: string, hint: string, done: bool, url: string|null}>, done: int, total: int}|null $checklist */
    $checklist = test()->actingAs($user, 'web')->get('http://a.test/dasbor')->assertOk()->inertiaProps('checklist');
    school('a');

    return $checklist;
}

/**
 * Done state per item key, computed in the current school.
 *
 * @return array<string, bool>
 */
function checklistState(): array
{
    app()->forgetScopedInstances();
    $items = resolve(SetupChecklist::class)->items();

    return array_combine(
        array_map(static fn (ChecklistItem $item): string => $item->key(), $items),
        array_map(static fn (ChecklistItem $item): bool => $item->done(), $items),
    );
}

it('registers the R8 items in order', function (): void {
    expect(array_map(static fn (ChecklistItem $item): string => $item->key(), resolve(SetupChecklist::class)->items()))
        ->toBe(CHECKLIST_KEYS);
});

it('shows every item open in an empty school, each with its label, hint and page', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Dasbor')
            ->where('checklist.done', 0)
            ->where('checklist.total', 8)
            ->where('checklist.items.0.key', 'identity')
            ->where('checklist.items.0.label', 'Lengkapi identitas sekolah')
            ->where('checklist.items.0.done', false)
            ->where('checklist.items.0.url', '/pengaturan/sekolah')
            ->where('checklist.items.1.url', '/pengaturan/tampilan')
            ->where('checklist.items.6.url', '/pengaturan/formulir')
            ->where('checklist.items.7.url', '/pengguna')
            ->where('t.PengaturanChecklist.progress', '{done} dari {total} selesai'));

    school('a');
    $checklist = dashboardChecklist($admin);

    expect(array_column($checklist['items'] ?? [], 'key'))->toBe(CHECKLIST_KEYS)
        ->and(array_filter(array_column($checklist['items'] ?? [], 'done')))->toBe([])
        ->and(array_filter(array_column($checklist['items'] ?? [], 'hint'), static fn (string $hint): bool => $hint === ''))->toBe([]);
});

it('hides the link of a page that does not exist yet', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    foreach (dashboardChecklist($admin)['items'] ?? [] as $item) {
        $route = collect(resolve(SetupChecklist::class)->items())->first(static fn (ChecklistItem $candidate): bool => $candidate->key() === $item['key']);
        assert($route instanceof ChecklistItem);

        expect($item['url'])->toBe(Route::has($route->route()) ? route($route->route(), absolute: false) : null);
    }
});

it('marks each item done once its data exists', function (string $key, Closure $complete): void {
    school('a');
    StaffAccounts::make(SchoolRole::AdminSekolah);

    expect(checklistState()[$key])->toBeFalse();

    $complete();

    $state = checklistState();

    expect($state[$key])->toBeTrue()
        ->and(array_keys(array_filter($state)))->toBe([$key]);
})->with([
    'identity' => ['identity', static function (): void {
        resolve(SchoolSettings::class)->set('school.identity.address', 'Jalan Contoh 1');
        resolve(SchoolSettings::class)->set('school.identity.whatsapp', '081234567890');
    }],
    'logo' => ['logo', static fn () => resolve(SchoolSettings::class)->set('school.branding.logo_square', 'branding/logo-uji.png')],
    'academic year' => ['academic_year', static fn () => AcademicYear::factory()->current()->create()],
    'classes' => ['classes', static fn () => ClassType::factory()->create()],
    'documents' => ['documents', static fn () => DocumentType::factory()->create()],
    'form' => ['form', static fn () => FormDefinition::factory()->create()],
    'team' => ['team', static fn () => User::factory()->create()],
]);

it('needs an address and a way to reach the school for the identity', function (): void {
    school('a');
    $settings = resolve(SchoolSettings::class);

    $settings->set('school.identity.address', 'Jalan Contoh 1');
    expect(checklistState()['identity'])->toBeFalse();

    resolve(SchoolSettings::class)->set('school.identity.email', 'panitia@sekolah.example');
    expect(checklistState()['identity'])->toBeTrue();
});

it('counts only open or upcoming switched-on waves of the current year', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->create();
    $other = AcademicYear::factory()->create();

    RegistrationWave::factory()->for($year)->between(now()->subMonth()->toDateTimeString(), now()->subDay()->toDateTimeString())->create();
    RegistrationWave::factory()->for($year)->number(2)->create(['is_active' => false]);
    RegistrationWave::factory()->for($other)->create();

    expect(checklistState()['wave'])->toBeFalse();

    RegistrationWave::factory()->for($year)->number(3)->between(now()->addWeek()->toDateTimeString(), now()->addMonth()->toDateTimeString())->create();

    expect(checklistState()['wave'])->toBeTrue();
});

it('does not count inactive classes, inactive documents, a draft form or deactivated accounts', function (): void {
    school('a');
    StaffAccounts::make(SchoolRole::AdminSekolah);
    ClassType::factory()->inactive()->create();
    DocumentType::factory()->create(['is_active' => false]);
    FormDefinition::factory()->draft(1)->create();
    User::factory()->create(['deactivated_at' => now()]);

    expect(array_filter(checklistState()))->toBe([]);
});

it('shows each user only the items of their permissions', function (array $permissions, array $keys): void {
    school('a');
    $user = StaffAccounts::make(permissions: $permissions);

    expect(array_column(dashboardChecklist($user)['items'] ?? [], 'key'))->toBe($keys);
})->with([
    'school identity only' => [['dasbor.view', 'pengaturan.sekolah'], ['identity', 'logo']],
    'registration only' => [['dasbor.view', 'pengaturan.pendaftaran'], ['academic_year', 'classes', 'wave', 'documents', 'form']],
    'registration and staff accounts' => [['dasbor.view', 'pengaturan.pendaftaran', 'pengguna.view', 'pengguna.create'], ['academic_year', 'classes', 'wave', 'documents', 'form', 'team']],
]);

it('does not show the checklist to staff who cannot set up the school', function (): void {
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $accounts = StaffAccounts::make(permissions: ['dasbor.view', 'pengguna.view', 'pengguna.create']);

    $response = $this->actingAs($panitia, 'web')->get('http://a.test/dasbor')->assertOk();

    expect($response->inertiaProps('checklist'))->toBeNull()
        ->and($response->inertiaProps('t'))->not->toHaveKey('PengaturanChecklist');

    school('a');
    expect(dashboardChecklist($accounts))->toBeNull()
        ->and(resolve(SetupChecklist::class)->shownTo($accounts))->toBeFalse();
});

it('counts every item done once the school is set up', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $settings = resolve(SchoolSettings::class);
    $settings->set('school.identity.address', 'Jalan Contoh 1');
    $settings->set('school.identity.phone', '0291123456');
    $settings->set('school.branding.logo_landscape', 'branding/logo-lebar.png');
    $year = AcademicYear::factory()->current()->create();
    RegistrationWave::factory()->for($year)->create();
    ClassType::factory()->create();
    DocumentType::factory()->create();
    FormDefinition::factory()->create();
    User::factory()->create();

    $checklist = dashboardChecklist($admin);

    expect($checklist['done'] ?? null)->toBe(8)->and($checklist['total'] ?? null)->toBe(8);
});

it('completes identity, year, classes, documents and form for a school made from the demo preset', function (): void {
    $school = school('a', makeCurrent: false);
    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load('demo'), $school);

    $school->makeCurrent();
    $state = checklistState();

    expect(array_intersect_key($state, array_flip(['identity', 'academic_year', 'classes', 'documents', 'form'])))
        ->each->toBeTrue();

    School::forgetCurrent();
});

it('is one registry per process that holds only the registered items', function (): void {
    $checklist = resolve(SetupChecklist::class);

    expect(resolve(SetupChecklist::class))->toBe($checklist)
        ->and(array_map(static fn (ReflectionProperty $property): string => $property->getName(), new ReflectionClass($checklist)->getProperties()))->toBe(['items']);
});
