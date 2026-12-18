<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\Contracts\SettingValue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Modules\FakeModules;
use Tests\Support\Presets\PresetFiles;

/**
 * @return array{settings: array<string, array{0: mixed, 1: mixed}>, audit: int, modules: list<string>}
 */
function presetSnapshot(School $school): array
{
    return $school->execute(static fn (): array => [
        'settings' => array_map(static fn (SettingValue $value): array => [$value->source, $value->value], resolve(SchoolSettings::class)->all()),
        'audit' => AuditLog::query()->count(),
        'modules' => resolve(ModuleManager::class)->enabled(),
    ]);
}

/**
 * Applying a preset to school A, directly or through the command, writes settings, modules, the webhook secret and
 * audit rows for A only; school B, current before and after, stays exactly as it was.
 */
it('applies a preset to one school only', function (): void {
    FakeModules::register();
    $a = school('a', makeCurrent: false);
    $b = school('b');
    resolve(SchoolSettings::class)->set('school.identity.short_name', 'Sekolah B');
    $before = presetSnapshot($b);

    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load(PresetFiles::modules()), $a, overwrite: true);
    $this->artisan('spmb:preset:apply', ['preset' => 'demo', '--school' => ['a'], '--overwrite' => true])->assertSuccessful();

    expect(School::current()?->slug)->toBe('b')
        ->and(presetSnapshot($b))->toEqual($before)
        ->and(resolve(SchoolSettings::class)->get(PresetApplier::WEBHOOK_SECRET))->toBeNull();

    $after = presetSnapshot($a);
    expect($after['settings']['school.identity.short_name'][1] ?? null)->toBe('Sekolah Demo')
        ->and($after['modules'])->not->toContain('contoh-dua')
        ->and($after['audit'])->toBeGreaterThan(0);
});

/**
 * Preset images go to school A's disk only: school B, current before and after, gets no file and no setting.
 */
it('copies preset images to one school only', function (): void {
    $a = school('a', makeCurrent: false);
    $b = school('b');
    $path = PresetFiles::withAssets(
        ['version' => 1, 'settings' => new stdClass, 'assets' => ['school.branding.logo_square' => 'assets/logo.png']],
        ['logo.png' => PresetFiles::png()],
    );

    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $a);

    expect(School::current()?->slug)->toBe('b')
        ->and(Storage::disk('school')->allFiles())->toBe([])
        ->and(resolve(SchoolSettings::class)->has('school.branding.logo_square'))->toBeFalse()
        ->and($a->execute(static fn (): array => Storage::disk('school')->allFiles()))->toBe(['branding/logo.png'])
        ->and($a->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('school.branding.logo_square')))->toBe('branding/logo.png');
});

/**
 * A preset with rows in every R8 table and an example file for a document type writes rows and files for school A
 * only: school B, current before and after, keeps its tables and disk exactly as they were.
 */
it('writes the rows and example files of a preset to one school only', function (): void {
    $a = school('a', makeCurrent: false);
    $b = school('b');
    $rows = static fn (): array => [
        AcademicYear::query()->count(),
        ClassType::query()->count(),
        ClassStatement::query()->count(),
        RegistrationWave::query()->count(),
        DocumentType::query()->count(),
    ];
    $before = [$rows(), Storage::disk('school')->allFiles(), AuditLog::query()->count()];
    $path = PresetFiles::withAssets(PresetFiles::lists(), ['formulir.pdf' => PresetFiles::pdf()]);

    $result = resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $a);

    expect(School::current()?->slug)->toBe('b')
        ->and([$rows(), Storage::disk('school')->allFiles(), AuditLog::query()->count()])->toBe($before)
        ->and($result->copiedAssets)->toBe(['templates/formulir.pdf'])
        ->and($a->execute($rows))->toBe([2, 1, 2, 2, 1])
        ->and($a->execute(static fn (): array => Storage::disk('school')->allFiles()))->toBe(['templates/formulir.pdf'])
        ->and($a->execute(static fn (): ?string => DocumentType::query()->value('template_path')))->toBe('templates/formulir.pdf');
});
