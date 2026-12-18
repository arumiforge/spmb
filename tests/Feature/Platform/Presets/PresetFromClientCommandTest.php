<?php

declare(strict_types=1);

use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use Illuminate\Support\Facades\File;
use Tests\Support\Presets\PresetFiles;

function clientPresetsDir(): string
{
    $directory = sys_get_temp_dir().'/spmb-presets/'.uniqid('', true);
    File::ensureDirectoryExists($directory);

    return $directory;
}

/**
 * @return array<string, mixed>
 */
function clientPreset(string $presets, string $name = 'contoh'): array
{
    /** @var array<string, mixed> */
    return json_decode((string) file_get_contents("{$presets}/{$name}/preset.json"), true, 64, JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, mixed>
 */
function fromClient(string $presets, string $dir = 'contoh', string $name = 'contoh', ?string $clients = null): array
{
    return ['dir' => $dir, 'name' => $name, '--clients' => $clients ?? base_path('tests/Fixtures/clients'), '--presets' => $presets];
}

it('builds a preset from a client folder', function (): void {
    $presets = clientPresetsDir();

    $this->artisan('spmb:preset:from-client', fromClient($presets))
        ->expectsOutputToContain('Preset [contoh] built from clients/contoh: 14 settings, 2 images.')
        ->assertSuccessful();

    $preset = clientPreset($presets);
    $standard = resolve(PresetLoader::class)->load('umum');
    $documents = array_column($preset['document_types'], null, 'code');

    expect(array_keys($preset))->toBe(['version', 'source', 'settings', 'assets', 'academic_years', 'classes', 'statements', 'waves', 'document_types', 'form', 'flows'])
        ->and($preset['source'])->toBe('clients/contoh')
        ->and($preset['settings'])->toMatchArray([
            ...$standard->settings,
            'school.identity.name' => 'Sekolah Contoh',
            'school.identity.short_name' => 'Contoh',
            'school.identity.tagline' => ['id' => 'Sekolah untuk tes'],
            'school.identity.website' => 'https://sekolah.example',
            'school.branding.brand_color' => '#336699',
            'registration.number.format' => '{YY}{G}{NNN}',
            'registration.number.scope' => 'academic_year',
        ])
        ->and($preset['assets'])->toBe(['school.branding.logo_square' => 'assets/logo.png', 'school.branding.favicon' => 'assets/logo.png'])
        ->and(file_get_contents("{$presets}/contoh/assets/logo.png"))->toBe(file_get_contents(base_path('tests/Fixtures/clients/contoh/branding/logo.png')))
        ->and($preset['academic_years'])->toBe([
            ['code' => '2027/2028', 'name' => 'Tahun Ajaran 2027/2028', 'status' => 'active', 'is_current' => false],
            ['code' => '2028/2029', 'name' => 'Tahun Ajaran 2028/2029', 'status' => 'active', 'is_current' => true],
        ])
        ->and($preset['classes'])->toBe([[
            'code' => '1', 'name' => 'Kelas Contoh', 'is_active' => true,
            'statements' => [['code' => 'siap', 'text' => 'Saya siap.', 'is_required' => true]],
        ]])
        ->and($preset['statements'])->toBe([['code' => 'data_benar', 'text' => 'Data yang saya isi benar.', 'is_required' => true]])
        ->and(array_keys($preset['waves']))->toBe(['2027/2028', '2028/2029'])
        ->and(array_keys($preset['waves']['2028/2029'][0]))->toBe(['number', 'name', 'opens_at', 'closes_at', 'quota', 'quota_mode'])
        ->and(array_keys($documents))->toBe(['akta', 'kk', 'piagam'])
        ->and($documents['akta']['is_required'])->toBeFalse()
        ->and($documents['akta']['name'])->toBe(collect($standard->section('document_types'))->firstWhere('code', 'akta')['name'])
        ->and($documents['akta']['sort_order'])->toBe(1)
        ->and($documents['piagam'])->toBe([
            'code' => 'piagam', 'name' => 'Piagam lomba', 'kind' => 'upload', 'due_self' => 'registration', 'due_assisted' => 'registration',
            'max_size_kb' => 2048, 'extensions' => 'jpg,png,pdf', 'sort_order' => 9, 'is_active' => true,
        ])
        ->and($preset['form'])->toBe('standard')
        ->and($preset['flows'])->toBe('standard')
        ->and(json_encode($preset))->not->toContain('_catatan', 'abaikan');
});

it('writes the same files when run again', function (): void {
    $presets = clientPresetsDir();
    $this->artisan('spmb:preset:from-client', fromClient($presets))->assertSuccessful();
    $first = md5_file("{$presets}/contoh/preset.json");
    $assetTime = filemtime("{$presets}/contoh/assets/logo.png");

    $this->artisan('spmb:preset:from-client', fromClient($presets))->assertSuccessful();

    expect(md5_file("{$presets}/contoh/preset.json"))->toBe($first)
        ->and(filemtime("{$presets}/contoh/assets/logo.png"))->toBe($assetTime)
        ->and(File::files("{$presets}/contoh/assets"))->toHaveCount(1);
});

it('builds a preset that loads and applies to a school', function (): void {
    $presets = clientPresetsDir();
    $this->artisan('spmb:preset:from-client', fromClient($presets))->assertSuccessful();
    $school = school('a', makeCurrent: false);

    $result = resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load("{$presets}/contoh/preset.json"), $school);

    expect($result->copiedAssets)->toBe(['branding/logo.png'])
        ->and($result->added)->toContain('school.identity.tagline', 'school.branding.logo_square');
});

it('refuses to replace a preset that was not built from the same client folder', function (): void {
    $presets = clientPresetsDir();
    $existing = PresetFiles::write(['version' => 1, 'settings' => new stdClass], 'lain');
    File::copyDirectory(dirname($existing), "{$presets}/contoh");

    $this->artisan('spmb:preset:from-client', fromClient($presets))
        ->expectsOutputToContain('exists and was not built from clients/contoh')
        ->assertFailed();

    expect(clientPreset($presets))->toBe(['version' => 1, 'settings' => []]);
});

it('refuses a missing client folder or a bad preset name', function (string $dir, string $name, string $message): void {
    $this->artisan('spmb:preset:from-client', fromClient(clientPresetsDir(), $dir, $name))
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'missing folder' => ['tidak-ada', 'contoh', 'Client folder [tidak-ada] not found'],
    'folder outside' => ['../contoh', 'contoh', 'Client folder [../contoh] not found'],
    'bad name' => ['contoh', 'Contoh Baru', 'Preset name [Contoh Baru] must be made of'],
]);

it('names the file and the key of a client folder it cannot read', function (array $setup, string $message): void {
    $clients = clientPresetsDir();
    File::ensureDirectoryExists("{$clients}/rusak");
    File::put("{$clients}/rusak/setup.json", json_encode($setup, JSON_THROW_ON_ERROR));

    $this->artisan('spmb:preset:from-client', fromClient(clientPresetsDir(), 'rusak', 'rusak', $clients))
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'unknown key' => [['murid' => []], 'key [murid]: unknown key'],
    'unknown document type without its fields' => [['documentTypes' => [['code' => 'piagam', 'name' => 'Piagam']]], 'key [documentTypes.0]: document type [piagam] is not in the standard list of the umum preset; give it kind, due_self, due_assisted, max_size_kb, extensions.'],
    'unknown number scope' => [['registration' => ['numberScope' => 'bulan']], 'key [registration.numberScope]'],
]);
