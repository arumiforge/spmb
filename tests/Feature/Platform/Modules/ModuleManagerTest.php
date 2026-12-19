<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\Exceptions\ModuleException;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Plans\Exceptions\PlanLimitExceeded;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Events\SettingChanged;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Event;
use Tests\Support\Modules\ContohSatuModule;
use Tests\Support\Modules\FakeModules;

beforeEach(function (): void {
    FakeModules::register();
});

function modules(): ModuleManager
{
    return resolve(ModuleManager::class);
}

/**
 * @param  list<string>  $modules
 */
function planWithModules(School $school, array $modules): Plan
{
    $plan = Plan::query()->create(['code' => 'paket-'.$school->slug, 'name' => 'Paket Uji']);
    $plan->setLimit(PlanLimitKey::Modules, $modules);
    $school->forceFill(['plan_id' => $plan->id])->save();

    return $plan;
}

/**
 * @param  list<string>  $abilities
 */
function userWith(array $abilities): Authorizable
{
    return new readonly class($abilities) implements Authorizable
    {
        /** @param list<string> $abilities */
        public function __construct(private array $abilities) {}

        public function can($abilities, $arguments = []): bool
        {
            return in_array($abilities, $this->abilities, true);
        }
    };
}

it('turns a module on by default when the plan allows it', function (): void {
    school('a');

    expect(modules()->isEnabled('contoh-satu'))->toBeTrue()
        ->and(modules()->isEnabled('contoh-dua'))->toBeTrue()
        ->and(modules()->enabled())->toContain('contoh-satu', 'contoh-dua', ...ModuleRegistry::CORE);
});

it('switches a module per school', function (): void {
    school('a');
    modules()->disable('contoh-satu');

    expect(modules()->isEnabled('contoh-satu'))->toBeFalse()
        ->and(modules()->enabled())->not->toContain('contoh-satu');

    school('b');
    expect(modules()->isEnabled('contoh-satu'))->toBeTrue();

    school('a');
    expect(modules()->isEnabled('contoh-satu'))->toBeFalse();

    modules()->enable('contoh-satu');
    expect(modules()->isEnabled('contoh-satu'))->toBeTrue();
});

it('keeps core modules on', function (): void {
    school('a');

    expect(modules()->isEnabled('pengaturan'))->toBeTrue()
        ->and(modules()->isCore('riwayat'))->toBeTrue()
        ->and(fn () => modules()->disable('riwayat'))
        ->toThrow(ModuleException::class, 'Fitur Riwayat adalah fitur utama dan selalu menyala, jadi tidak bisa dimatikan.')
        ->and(modules()->isEnabled('riwayat'))->toBeTrue();
});

it('refuses unknown modules', function (): void {
    school('a');

    expect(modules()->isEnabled('tidak-ada'))->toBeFalse()
        ->and(fn () => modules()->enable('tidak-ada'))->toThrow(ModuleException::class, 'Fitur "tidak-ada" tidak dikenal.');
});

it('caps modules by the school plan', function (): void {
    $a = school('a');
    planWithModules($a, ['contoh-satu']);

    expect(modules()->isEnabled('contoh-satu'))->toBeTrue()
        ->and(modules()->isEnabled('contoh-dua'))->toBeFalse()
        ->and(fn () => modules()->enable('contoh-dua'))
        ->toThrow(PlanLimitExceeded::class, 'Fitur Contoh Dua belum termasuk dalam paket sekolah Anda.');

    $switchable = array_values(array_diff(modules()->enabled(), ModuleRegistry::CORE));
    expect($switchable)->toBe(['contoh-satu']);

    // A school without a plan is not capped.
    school('b');
    expect(modules()->isEnabled('contoh-dua'))->toBeTrue();
});

it('switches several modules at once and reports one setting change', function (): void {
    $a = school('a');
    $before = modules()->enabled();
    Event::fake([SettingChanged::class]);

    modules()->sync([...ModuleRegistry::CORE, 'contoh-dua']);

    expect(modules()->isEnabled('contoh-satu'))->toBeFalse()
        ->and(modules()->isEnabled('contoh-dua'))->toBeTrue();

    Event::assertDispatchedTimes(SettingChanged::class, 1);
    Event::assertDispatched(function (SettingChanged $event) use ($a, $before): bool {
        $after = [...ModuleRegistry::CORE, 'contoh-dua'];
        sort($before);
        sort($after);

        return $event->scope === SettingScope::School
            && $event->key === ModuleManager::SETTING
            && $event->old === $before
            && $event->new === $after
            && $event->schoolId === $a->id
            && $event->actor->toArray() === resolve(AuditActorResolver::class)->current()->toArray();
    });
});

it('does not report a change when nothing changes', function (): void {
    school('a');
    Event::fake([SettingChanged::class]);

    modules()->enable('contoh-satu');

    Event::assertNotDispatched(SettingChanged::class);
});

it('hides menus and guide sections of modules that are off', function (): void {
    school('a');
    $keys = static fn (array $items): array => fakeOrCoreKeys($items);

    expect($keys(modules()->menu()))->toBe(['contoh-dua', 'contoh-satu', 'pengguna', 'contoh-satu-rahasia', 'keamanan', 'langganan', 'riwayat', 'panduan'])
        ->and($keys(modules()->guideSections()))->toBe(['contoh-dua', 'profil', 'contoh-satu', 'pengguna', 'contoh-satu-umum', 'keamanan']);

    modules()->disable('contoh-satu');

    expect($keys(modules()->menu()))->toBe(['contoh-dua', 'pengguna', 'keamanan', 'langganan', 'riwayat', 'panduan'])
        ->and($keys(modules()->guideSections()))->toBe(['contoh-dua', 'profil', 'pengguna', 'keamanan']);
});

it('filters menus by permission and guide sections by role', function (): void {
    school('a');
    $keys = static fn (array $items): array => fakeOrCoreKeys($items);

    expect($keys(modules()->menu(userWith([]))))->toBe(['contoh-dua', 'contoh-satu', 'panduan'])
        ->and($keys(modules()->menu(userWith(['perlengkapan.view']))))->toContain('contoh-satu-rahasia')
        ->and($keys(modules()->guideSections('panitia')))->toBe(['contoh-dua', 'profil', 'contoh-satu', 'contoh-satu-umum'])
        ->and($keys(modules()->guideSections('bendahara')))->toBe(['contoh-dua', 'profil', 'contoh-satu-umum']);
});

it('answers 404 on a module route when the module is off', function (): void {
    $this->withoutVite();
    school('a');
    modules()->disable('contoh-satu');
    school('b');
    School::forgetCurrent();

    $this->get('http://a.test/contoh-satu')->assertNotFound();
    $this->get('http://a.test/contoh-dua')->assertOk()->assertSeeText('dua');
    $this->get('http://b.test/contoh-satu')->assertOk()->assertSeeText('satu');
    $this->get('http://localhost/contoh-satu')->assertNotFound();
});

it('runs scheduled module work only for schools where the module is on', function (): void {
    school('a');
    modules()->disable('contoh-satu');
    school('b');
    School::forgetCurrent();

    $module = resolve(ModuleRegistry::class)->get('contoh-satu');
    assert($module instanceof ContohSatuModule);
    $module->runScheduledWork();

    expect($module->ranFor)->toContain('b')->not->toContain('a')
        ->and(School::current())->toBeNull();
});

/**
 * Keys of the menu items or guide sections of the fake modules and the core ones (named after the module, plus the
 * Pengguna module's `keamanan` entry): real modules a stage adds are left out so these cases keep testing the
 * registry, not today's module list.
 *
 * @param  list<MenuItem|GuideSection>  $items
 * @return list<string>
 */
function fakeOrCoreKeys(array $items): array
{
    $keys = array_map(static fn (MenuItem|GuideSection $item): string => $item->key, $items);

    return array_values(array_filter(
        $keys,
        static fn (string $key): bool => str_starts_with($key, 'contoh-') || in_array($key, [...ModuleRegistry::CORE, 'keamanan'], true),
    ));
}
