<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\Preset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetResult;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Presets\PresetFiles;

function assetPreset(string $logo = 'logo.png'): string
{
    return PresetFiles::withAssets([
        'version' => 1,
        'settings' => new stdClass,
        'assets' => ['school.branding.logo_square' => 'assets/'.$logo, 'school.branding.favicon' => 'assets/'.$logo],
    ], [$logo => PresetFiles::png()]);
}

function applyAssets(string $path, School $school, bool $overwrite = false, bool $dryRun = false): PresetResult
{
    return resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $school, $overwrite, $dryRun);
}

/**
 * @return array{logo: mixed, file: ?string, audit: int}
 */
function assetState(School $school, string $file = 'branding/logo.png'): array
{
    return $school->execute(static fn (): array => [
        'logo' => resolve(SchoolSettings::class)->get('school.branding.logo_square'),
        'file' => Storage::disk('school')->exists($file) ? Storage::disk('school')->get($file) : null,
        'audit' => AuditLog::query()->count(),
    ]);
}

it('copies the images to the school disk and names them in their settings', function (): void {
    $school = school('a', makeCurrent: false);

    $result = applyAssets(assetPreset(), $school);

    expect($result->added)->toBe(['school.branding.logo_square', 'school.branding.favicon', PresetApplier::WEBHOOK_SECRET])
        ->and($result->copiedAssets)->toBe(['branding/logo.png'])
        ->and(assetState($school))->toMatchArray(['logo' => 'branding/logo.png', 'file' => PresetFiles::png()])
        ->and($school->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('school.branding.favicon')))->toBe('branding/logo.png')
        ->and($school->execute(static fn (): int => AuditLog::query()->where('event', AuditEvent::SettingChanged)->count()))->toBe(3);
});

it('changes nothing when the same assets are applied again', function (bool $overwrite): void {
    $school = school('a', makeCurrent: false);
    $path = assetPreset();
    applyAssets($path, $school);
    $before = assetState($school);

    $result = applyAssets($path, $school, $overwrite);

    expect($result->copiedAssets)->toBe([])
        ->and($result->added)->toBe([])
        ->and($result->overwritten)->toBe([])
        ->and($result->changed())->toBeFalse()
        ->and(assetState($school))->toBe($before);
})->with(['add missing only' => false, 'overwrite' => true]);

it('keeps an image the school chose unless asked to overwrite', function (): void {
    $school = school('a', makeCurrent: false);
    $school->execute(static function (): void {
        Storage::disk('school')->put('branding/milik-sekolah.png', PresetFiles::png('blue'));
        resolve(SchoolSettings::class)->set('school.branding.logo_square', 'branding/milik-sekolah.png');
    });

    $kept = applyAssets(assetPreset(), $school);

    expect($kept->kept)->toContain('school.branding.logo_square')
        ->and(assetState($school)['logo'])->toBe('branding/milik-sekolah.png');

    $overwritten = applyAssets(assetPreset(), $school, overwrite: true);

    expect($overwritten->overwritten)->toBe(['school.branding.logo_square'])
        ->and(assetState($school)['logo'])->toBe('branding/logo.png')
        ->and(assetState($school, 'branding/milik-sekolah.png')['file'])->toBe(PresetFiles::png('blue'));
});

it('replaces a changed image file with overwrite', function (): void {
    $school = school('a', makeCurrent: false);
    applyAssets(assetPreset(), $school);
    $path = PresetFiles::withAssets(
        ['version' => 1, 'settings' => new stdClass, 'assets' => ['school.branding.logo_square' => 'assets/logo.png']],
        ['logo.png' => PresetFiles::png('blue')],
    );

    expect(applyAssets($path, $school)->copiedAssets)->toBe([])
        ->and(assetState($school)['file'])->toBe(PresetFiles::png());

    $result = applyAssets($path, $school, overwrite: true);

    expect($result->copiedAssets)->toBe(['branding/logo.png'])
        ->and($result->overwritten)->toBe(['school.branding.logo_square'])
        ->and(assetState($school)['file'])->toBe(PresetFiles::png('blue'));
});

it('only lists the images in a dry run', function (): void {
    $school = school('a', makeCurrent: false);
    $before = assetState($school);

    $result = applyAssets(assetPreset(), $school, dryRun: true);

    expect($result->copiedAssets)->toBe(['branding/logo.png'])
        ->and($result->added)->toContain('school.branding.logo_square')
        ->and(assetState($school))->toBe($before)
        ->and($school->execute(static fn (): array => Storage::disk('school')->allFiles()))->toBe([]);
});

it('refuses assets it cannot use safely', function (array $assets, array $files, string $message): void {
    $path = PresetFiles::withAssets(['version' => 1, 'settings' => ['school.identity.short_name' => 'Uji'], 'assets' => $assets], $files);

    expect(fn (): Preset => resolve(PresetLoader::class)->load($path))->toThrow(InvalidPreset::class, $message);
})->with([
    'path out of the preset folder' => [['school.branding.logo_square' => 'assets/../preset.json'], [], 'key [assets.school.branding.logo_square]: must be "assets/<file>"'],
    'path in a sub folder' => [['school.branding.logo_square' => 'assets/a/logo.png'], [], 'key [assets.school.branding.logo_square]: must be "assets/<file>"'],
    'absolute path' => [['school.branding.logo_square' => '/etc/logo.png'], [], 'must be "assets/<file>"'],
    'missing file' => [['school.branding.logo_square' => 'assets/tidak-ada.png'], [], 'file [assets/tidak-ada.png] not found'],
    'not an image' => [['school.branding.logo_square' => 'assets/logo.png'], ['logo.png' => '<?php echo 1;'], 'is not an image'],
    'svg' => [['school.branding.logo_square' => 'assets/logo.svg'], ['logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>'], 'must be "assets/<file>"'],
    'not an image setting' => [['school.identity.name' => 'assets/logo.png'], ['logo.png' => PresetFiles::png()], 'not an image setting'],
    'unknown setting' => [['school.tidak_ada' => 'assets/logo.png'], ['logo.png' => PresetFiles::png()], 'not an image setting'],
    'value not a string' => [['school.branding.logo_square' => 1], [], 'must be "assets/<file>"'],
]);

it('refuses a setting named both in settings and in assets', function (): void {
    $path = PresetFiles::withAssets([
        'version' => 1,
        'settings' => ['school.branding.logo_square' => 'branding/lain.png'],
        'assets' => ['school.branding.logo_square' => 'assets/logo.png'],
    ], ['logo.png' => PresetFiles::png()]);

    expect(fn (): Preset => resolve(PresetLoader::class)->load($path))
        ->toThrow(InvalidPreset::class, 'key [assets.school.branding.logo_square]: is also in "settings"');
});

it('refuses a symbolic link that leaves the preset folder', function (): void {
    $path = PresetFiles::withAssets(['version' => 1, 'settings' => new stdClass, 'assets' => ['school.branding.logo_square' => 'assets/logo.png']], []);
    $outside = dirname($path, 2).'/luar.png';
    file_put_contents($outside, PresetFiles::png());
    symlink($outside, dirname($path).'/assets/logo.png');

    expect(fn (): Preset => resolve(PresetLoader::class)->load($path))->toThrow(InvalidPreset::class, 'not found in the preset folder');
});
