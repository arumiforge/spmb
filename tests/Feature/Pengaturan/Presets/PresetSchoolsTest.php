<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\NumberPattern;
use App\Platform\Presets\Preset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetSections;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\SchoolDatabaseManager;
use Tests\Support\Presets\PresetCatalogue;

/**
 * Every preset in the presets folder passes the real checks of the R8 sections and gives a new school exactly its
 * rows and settings; applying it again changes nothing, and `--overwrite` puts back what the school changed.
 */
dataset('presets', static fn (): array => array_combine(PresetCatalogue::names(), array_map(static fn (string $name): array => [$name], PresetCatalogue::names())));

/**
 * Rows the preset should give a school, per R8 table.
 *
 * @return array<string, int>
 */
function presetRows(Preset $preset): array
{
    $list = static fn (mixed $value): array => is_array($value) ? $value : [];
    $classes = $list($preset->section('classes'));

    return [
        'academic_years' => count($list($preset->section('academic_years'))),
        'classes' => count($classes),
        'statements' => count($list($preset->section('statements'))) + array_sum(array_map(static fn (mixed $class): int => count($list(is_array($class) ? ($class['statements'] ?? null) : null)), $classes)),
        'waves' => array_sum(array_map(static fn (mixed $waves): int => count($list($waves)), $list($preset->section('waves')))),
        'document_types' => count($list($preset->section('document_types'))),
    ];
}

/**
 * @return array<string, int>
 */
function schoolRows(School $school): array
{
    return $school->execute(static fn (): array => [
        'academic_years' => AcademicYear::query()->count(),
        'classes' => ClassType::query()->count(),
        'statements' => ClassStatement::query()->count(),
        'waves' => RegistrationWave::query()->count(),
        'document_types' => DocumentType::query()->count(),
    ]);
}

it('lists the standard and demo presets', function (): void {
    expect(PresetCatalogue::names())->toContain('umum', 'demo');
});

it('passes the checks with no R8 section left pending', function (string $name): void {
    $preset = resolve(PresetLoader::class)->load($name);

    resolve(PresetApplier::class)->check($preset, school('a', makeCurrent: false));

    expect(array_intersect(array_keys(resolve(PresetSections::class)->pending($preset)), PresetCatalogue::R8_SECTIONS))->toBe([]);

    $format = $preset->settings['registration.number.format'] ?? null;

    if (is_string($format)) {
        expect(NumberPattern::validate($format))->toBe([]);
    }
})->with('presets');

it('creates a school with the rows and settings of the preset', function (string $name): void {
    $databases = resolve(SchoolDatabaseManager::class);
    $slug = 'preset-'.substr(md5($name), 0, 8);
    $database = $databases->databaseNameFor($slug);
    $databases->drop($database);
    $preset = resolve(PresetLoader::class)->load($name);

    try {
        $this->artisan('spmb:school:create', ['slug' => $slug, 'name' => 'Sekolah Uji', '--preset' => $name])->assertSuccessful();
        $school = School::query()->where('slug', $slug)->firstOrFail();

        expect(schoolRows($school))->toBe(presetRows($preset));

        $school->execute(static function () use ($preset): void {
            $settings = resolve(SchoolSettings::class);

            foreach ($preset->settings as $key => $value) {
                expect($settings->get($key))->toEqual($value, "setting [{$key}]");
            }
        });

        $again = resolve(PresetApplier::class)->apply($preset, $school);

        expect($again->changed())->toBeFalse()
            ->and(array_filter($again->sections))->toBe([]);

        $setting = array_key_exists('registration.number.format', $preset->settings) ? 'registration.number.format' : null;
        $school->execute(static function () use ($setting): void {
            ClassType::query()->orderBy('code')->firstOrFail()->update(['name' => 'Kelas Diubah']);

            if (is_string($setting)) {
                resolve(SchoolSettings::class)->set($setting, 'UBAH-{NNN}');
            }
        });

        $kept = resolve(PresetApplier::class)->apply($preset, $school);
        $restored = resolve(PresetApplier::class)->apply($preset, $school, overwrite: true);

        expect(array_filter($kept->sections))->toBe([])
            ->and($kept->kept)->toContain(...array_filter([$setting]))
            ->and($restored->sections['classes'] ?? [])->toHaveCount(1);

        $school->execute(static function () use ($preset, $setting): void {
            $first = collect(is_array($preset->section('classes')) ? $preset->section('classes') : [])->sortBy('code')->first();

            expect(ClassType::query()->orderBy('code')->firstOrFail()->name)->toBe(is_array($first) ? $first['name'] : null);

            if (is_string($setting)) {
                expect(resolve(SchoolSettings::class)->get($setting))->toBe($preset->settings[$setting]);
            }
        });
    } finally {
        School::forgetCurrent();
        $databases->drop($database);
    }
})->with('presets');
