<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\Preset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetResult;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\Events\SettingChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Modules\FakeModules;
use Tests\Support\Presets\PresetFiles;

function applyPreset(string $preset, School $school, bool $overwrite = false, bool $dryRun = false): PresetResult
{
    return resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($preset), $school, $overwrite, $dryRun);
}

function presetSetting(School $school, string $key): mixed
{
    return $school->execute(static fn (): mixed => resolve(SchoolSettings::class)->get($key));
}

function presetAuditCount(School $school): int
{
    return $school->execute(static fn (): int => AuditLog::query()->count());
}

it('applies each shipped preset to a fresh school', function (string $name): void {
    $school = school('a', makeCurrent: false);
    $preset = resolve(PresetLoader::class)->load($name);

    $result = applyPreset($name, $school);

    expect($result->added)->toBe([...array_keys($preset->settings), PresetApplier::WEBHOOK_SECRET])
        ->and($result->kept)->toBe([])
        ->and($result->overwritten)->toBe([])
        ->and($result->modules)->toBe(PresetResult::MODULES_NOT_IN_PRESET)
        ->and($result->generatedWebhookSecret)->toBeTrue();

    $school->execute(function () use ($preset): void {
        $settings = resolve(SchoolSettings::class);

        foreach (array_keys($preset->settings) as $key) {
            expect($settings->has($key))->toBeTrue("{$key} is stored");
        }

        expect($settings->get(PresetApplier::WEBHOOK_SECRET))->toBeString()->toHaveLength(PresetApplier::WEBHOOK_SECRET_LENGTH)
            ->and(DB::connection('tenant')->table('settings')->where('key', PresetApplier::WEBHOOK_SECRET)->value('encrypted'))->toBeTrue();

        $audit = AuditLog::query()->where('event', AuditEvent::SettingChanged)->get();
        expect($audit)->toHaveCount(count($preset->settings) + 1)
            ->and($audit->pluck('actor_type')->unique()->all())->toBe([AuditActorType::Console])
            ->and($audit->pluck('actor_name')->unique()->all())->toBe([PresetApplier::ACTOR]);
    });
})->with(['umum', 'demo']);

it('changes nothing when the same preset is applied again', function (bool $overwrite): void {
    FakeModules::register();
    $school = school('a', makeCurrent: false);
    $other = school('b', makeCurrent: false);
    applyPreset('demo', $school);
    applyPreset(PresetFiles::modules(), $other);
    $audits = [presetAuditCount($school), presetAuditCount($other)];
    $secret = presetSetting($school, PresetApplier::WEBHOOK_SECRET);

    Event::fake([SettingChanged::class]);
    $demo = applyPreset('demo', $school, $overwrite);
    $modules = applyPreset(PresetFiles::modules(), $other, $overwrite);

    Event::assertNotDispatched(SettingChanged::class);
    expect($demo->added)->toBe([])
        ->and($demo->overwritten)->toBe([])
        ->and($demo->changed())->toBeFalse()
        ->and($modules->changed())->toBeFalse()
        ->and($modules->modules)->toBe($overwrite ? PresetResult::MODULES_UNCHANGED : PresetResult::MODULES_KEPT)
        ->and([presetAuditCount($school), presetAuditCount($other)])->toBe($audits)
        ->and(presetSetting($school, PresetApplier::WEBHOOK_SECRET))->toBe($secret);
})->with(['add missing only' => false, 'overwrite' => true]);

it('keeps stored values by default and lets the file win with overwrite', function (): void {
    $school = school('a', makeCurrent: false);
    $school->execute(static function (): void {
        resolve(SchoolSettings::class)->set('school.identity.short_name', 'Milik Sekolah');
        resolve(SchoolSettings::class)->set(PresetApplier::WEBHOOK_SECRET, 'rahasia-yang-sudah-ada');
    });

    $result = applyPreset('demo', $school);

    expect($result->kept)->toBe(['school.identity.short_name'])
        ->and($result->generatedWebhookSecret)->toBeFalse()
        ->and(presetSetting($school, 'school.identity.short_name'))->toBe('Milik Sekolah');

    $result = applyPreset('demo', $school, overwrite: true);

    expect($result->overwritten)->toBe(['school.identity.short_name'])
        ->and($result->added)->toBe([])
        ->and(count($result->kept))->toBe(count(resolve(PresetLoader::class)->load('demo')->settings) - 1)
        ->and(presetSetting($school, 'school.identity.short_name'))->toBe('Sekolah Demo')
        ->and(presetSetting($school, PresetApplier::WEBHOOK_SECRET))->toBe('rahasia-yang-sudah-ada');
});

it('writes nothing in a dry run', function (): void {
    FakeModules::register();
    $school = school('a', makeCurrent: false);

    $result = applyPreset(PresetFiles::modules(), $school, dryRun: true);

    expect($result->dryRun)->toBeTrue()
        ->and($result->added)->toBe(['school.identity.short_name', PresetApplier::WEBHOOK_SECRET])
        ->and($result->modules)->toBe(PresetResult::MODULES_SYNCED)
        ->and(fakeModulesOnly($result->modulesOff))->toBe(['contoh-dua'])
        ->and(presetAuditCount($school))->toBe(0)
        ->and($school->execute(static fn (): array => resolve(ModuleManager::class)->enabled()))->toContain('contoh-dua')
        ->and($school->execute(static fn (): bool => resolve(SchoolSettings::class)->has(PresetApplier::WEBHOOK_SECRET)))->toBeFalse();
});

it('syncs modules once in the default mode and always with overwrite', function (): void {
    FakeModules::register();
    $school = school('a', makeCurrent: false);
    $enabled = static fn (): array => $school->execute(static fn (): array => resolve(ModuleManager::class)->enabled());

    $result = applyPreset(PresetFiles::modules(), $school);

    expect($result->modules)->toBe(PresetResult::MODULES_SYNCED)
        ->and(fakeModulesOnly($result->modulesOff))->toBe(['contoh-dua'])
        ->and($enabled())->not->toContain('contoh-dua')
        ->and($enabled())->toContain('contoh-satu');

    // The school chooses its modules afterwards; the default mode leaves that choice alone.
    $school->execute(static fn () => resolve(ModuleManager::class)->enable('contoh-dua'));

    expect(applyPreset(PresetFiles::modules(), $school)->modules)->toBe(PresetResult::MODULES_KEPT)
        ->and($enabled())->toContain('contoh-dua');

    $result = applyPreset(PresetFiles::modules(), $school, overwrite: true);

    expect($result->modules)->toBe(PresetResult::MODULES_SYNCED)
        ->and(fakeModulesOnly($result->modulesOff))->toBe(['contoh-dua'])
        ->and($enabled())->not->toContain('contoh-dua');
});

it('refuses modules and languages the plan does not include, before writing anything', function (PlanLimitKey $limit, mixed $allowed, string $preset, string $message): void {
    FakeModules::register();
    $school = school('a', makeCurrent: false);
    $plan = Plan::query()->create(['code' => 'paket-kecil', 'name' => 'Paket Kecil']);
    $plan->setLimit($limit, $allowed);
    $school->forceFill(['plan_id' => $plan->id])->save();

    expect(fn (): PresetResult => applyPreset($preset, $school))->toThrow(InvalidPreset::class, $message)
        ->and(presetAuditCount($school))->toBe(0);
})->with([
    'module' => [PlanLimitKey::Modules, ['contoh-dua'], PresetFiles::modules(), 'key [modules]: module [contoh-satu] is not in the plan of school [a]'],
    'language' => [PlanLimitKey::Languages, ['id'], 'demo', 'key [settings.school.languages]: [en] is not in plan.languages of school [a]'],
]);

it('reports the sections that later stages apply', function (): void {
    $school = school('a', makeCurrent: false);
    $path = PresetFiles::write(['version' => 1, 'settings' => new stdClass, 'lists' => ['pekerjaan' => ['Guru']]]);

    expect(applyPreset($path, $school)->notAppliedYet)->toBe(['lists' => 1])
        ->and(resolve(PresetLoader::class)->load($path))->toBeInstanceOf(Preset::class);
});

/**
 * Keeps the fake modules of FakeModules: real modules a stage adds are switched by the preset as well.
 *
 * @param  list<string>  $keys
 * @return list<string>
 */
function fakeModulesOnly(array $keys): array
{
    return array_values(array_filter($keys, static fn (string $key): bool => str_starts_with($key, 'contoh-')));
}
