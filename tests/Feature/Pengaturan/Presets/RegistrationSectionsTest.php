<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Presets\AcademicYearsSection;
use App\Modules\Pengaturan\Presets\ClassesSection;
use App\Modules\Pengaturan\Presets\DocumentTypesSection;
use App\Modules\Pengaturan\Presets\StatementsSection;
use App\Modules\Pengaturan\Presets\WavesSection;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetResult;
use App\Platform\Presets\PresetSections;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Presets\PresetCatalogue;
use Tests\Support\Presets\PresetFiles;

/**
 * The preset sections of the R8 tables (D-225): checked with the rules of the Save* actions (problems in English,
 * `section.index.field: …`), written through the actions, exported in the preset shape, with document example files
 * copied from the preset's `assets` folder.
 */
function listsPreset(array $changes = [], string $pdf = ''): string
{
    return PresetFiles::withAssets([...PresetFiles::lists(), ...$changes], ['formulir.pdf' => $pdf !== '' ? $pdf : PresetFiles::pdf()]);
}

function applyLists(string $path, bool $overwrite = false, bool $dryRun = false): PresetResult
{
    return resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), school('a', makeCurrent: false), $overwrite, $dryRun);
}

it('registers a section for every R8 table', function (): void {
    expect(array_map(static fn (string $key): string => resolve(PresetSections::class)->get($key)::class, PresetCatalogue::R8_SECTIONS))->toBe([
        AcademicYearsSection::class, ClassesSection::class, StatementsSection::class, WavesSection::class, DocumentTypesSection::class,
    ]);
});

it('writes every section through the actions and exports it in the preset shape', function (): void {
    $school = school('a', makeCurrent: false);
    $preset = PresetFiles::lists();

    $result = applyLists(listsPreset());
    $export = resolve(PresetSections::class)->export($school);

    expect($result->sections['classes'])->toBe(['added class 1 (Kelas Uji)', 'added statement siap for class 1'])
        ->and($result->sections['waves'])->toBe(['added wave 1 of 2027/2028', 'added wave 2 of 2027/2028'])
        ->and(array_keys($export['document_types'][0]))->toBe(DocumentTypesSection::KEYS)
        ->and(array_keys($export['waves']['2027/2028'][0]))->toBe(WavesSection::KEYS)
        ->and($export['document_types'][0]['template_name'])->toBe('formulir.pdf')
        ->and($school->execute(static fn (): int => AuditLog::query()->count()))->toBeGreaterThanOrEqual(8);

    foreach (PresetCatalogue::R8_SECTIONS as $key) {
        expect(PresetCatalogue::described($preset[$key], $export[$key]))->toBe($preset[$key], "section [{$key}]");
    }
});

it('changes nothing when applied again and replaces changed rows only with overwrite', function (): void {
    $school = school('a', makeCurrent: false);
    applyLists(listsPreset());
    $school->execute(static fn (): bool => ClassType::query()->firstOrFail()->update(['name' => 'Diubah']));

    $again = applyLists(listsPreset());
    $dryRun = applyLists(listsPreset(), overwrite: true, dryRun: true);

    expect(array_filter($again->sections))->toBe([])
        ->and($dryRun->sections['classes'])->toBe(['would change class 1 (Kelas Uji)'])
        ->and($school->execute(static fn (): string => ClassType::query()->firstOrFail()->name))->toBe('Diubah');

    $overwritten = applyLists(listsPreset(), overwrite: true);

    expect($overwritten->sections['classes'])->toBe(['changed class 1 (Kelas Uji)'])
        ->and(array_filter($overwritten->sections))->toHaveKey('classes')
        ->and($school->execute(static fn (): string => ClassType::query()->firstOrFail()->name))->toBe('Kelas Uji');
});

it('writes nothing in a dry run', function (): void {
    $school = school('a', makeCurrent: false);

    $result = applyLists(listsPreset(), dryRun: true);

    expect($result->sections['academic_years'])->toBe(['would add academic year 2027/2028', 'would add academic year 2028/2029'])
        ->and($result->copiedAssets)->toBe(['templates/formulir.pdf'])
        ->and($school->execute(static fn (): array => [AcademicYear::query()->count(), ClassType::query()->count(), RegistrationWave::query()->count(), DocumentType::query()->count()]))->toBe([0, 0, 0, 0])
        ->and($school->execute(static fn (): array => Storage::disk(PrefixStorageTask::DISK)->allFiles()))->toBe([]);
});

it('replaces a changed example file only with overwrite', function (): void {
    $school = school('a', makeCurrent: false);
    applyLists(listsPreset());
    $newer = PresetFiles::pdf('baru');

    expect(applyLists(listsPreset(pdf: $newer))->copiedAssets)->toBe([])
        ->and($school->execute(static fn (): string => (string) Storage::disk(PrefixStorageTask::DISK)->get('templates/formulir.pdf')))->toBe(PresetFiles::pdf())
        ->and(applyLists(listsPreset(pdf: $newer), overwrite: true)->copiedAssets)->toBe(['templates/formulir.pdf'])
        ->and($school->execute(static fn (): string => (string) Storage::disk(PrefixStorageTask::DISK)->get('templates/formulir.pdf')))->toBe($newer);
});

it('reports problems with the rules of the actions', function (array $changes, string $problem): void {
    expect(fn (): PresetResult => applyLists(listsPreset($changes)))->toThrow(InvalidPreset::class, $problem);

    expect(school('a', makeCurrent: false)->execute(static fn (): int => ClassType::query()->count()))->toBe(0);
})->with([
    'class code' => [['classes' => [['code' => 12, 'name' => 'Kelas']]], 'key [classes]: classes.0.code: '],
    'unknown class key' => [['classes' => [['code' => 1, 'name' => 'Kelas', 'warna' => 'hijau']]], 'classes.0.warna: '],
    'nested statement' => [['classes' => [['code' => 1, 'name' => 'Kelas', 'statements' => [['code' => 'siap']]]]], 'classes.0.statements.0.text: '],
    'duplicate class' => [['classes' => [['code' => 1, 'name' => 'A'], ['code' => 1, 'name' => 'B']]], 'key [classes]: classes'],
    'two current years' => [['academic_years' => [
        ['code' => '2027/2028', 'name' => 'A', 'status' => 'active', 'is_current' => true],
        ['code' => '2028/2029', 'name' => 'B', 'status' => 'active', 'is_current' => true],
    ]], 'key [academic_years]: '],
    'wave closes first' => [['waves' => ['2027/2028' => [['number' => 1, 'name' => 'G', 'opens_at' => '2027-03-01 08:00', 'closes_at' => '2027-02-01 08:00', 'quota_mode' => 'none']]]], 'waves.2027/2028.0.closes_at: '],
    'wave time' => [['waves' => ['2027/2028' => [['number' => 1, 'name' => 'G', 'opens_at' => '1 Maret', 'closes_at' => '2027-04-01 08:00', 'quota_mode' => 'none']]]], 'waves.2027/2028.0.opens_at: '],
    'wave year format' => [['waves' => ['2027' => [['number' => 1, 'name' => 'G', 'opens_at' => '2027-03-01 08:00', 'closes_at' => '2027-04-01 08:00', 'quota_mode' => 'none']]]], 'key [waves]: '],
    'template outside assets' => [['document_types' => [[...PresetFiles::lists()['document_types'][0], 'template' => 'assets/../preset.json']]], 'document_types.0.template: '],
    'template path given' => [['document_types' => [[...PresetFiles::lists()['document_types'][0], 'template_path' => 'templates/x.pdf']]], 'document_types.0.template_path: '],
    'template without file' => [['document_types' => [[...PresetFiles::lists()['document_types'][0], 'template' => 'assets/lain.pdf']]], 'document_types.0.template: '],
    'shown without template' => [['document_types' => [[...PresetFiles::lists()['document_types'][0], 'template' => null]]], 'document_types.0.template_enabled: '],
    'extension' => [['document_types' => [[...PresetFiles::lists()['document_types'][0], 'extensions' => 'exe']]], 'document_types.0.extensions'],
]);

it('refuses an example file whose content is not a document', function (): void {
    expect(fn (): PresetResult => applyLists(listsPreset(pdf: PresetFiles::png())))->toThrow(InvalidPreset::class, 'document_types.0.template: ');
});

it('refuses an example file that is a symbolic link', function (): void {
    $path = listsPreset();
    $outside = dirname($path, 2).'/rahasia.pdf';
    File::put($outside, PresetFiles::pdf());
    File::delete(dirname($path).'/assets/formulir.pdf');
    symlink($outside, dirname($path).'/assets/formulir.pdf');

    expect(fn (): PresetResult => applyLists($path))->toThrow(InvalidPreset::class, 'document_types.0.template: ');
});

it('refuses waves for an academic year the school does not have', function (): void {
    $path = listsPreset(['academic_years' => []]);

    expect(fn (): PresetResult => applyLists($path))->toThrow(InvalidPreset::class, '2027/2028');

    expect(school('a', makeCurrent: false)->execute(static fn (): int => ClassType::query()->count()))->toBe(0);
});
