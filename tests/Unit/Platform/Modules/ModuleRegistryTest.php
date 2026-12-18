<?php

declare(strict_types=1);

use App\Platform\Modules\ModuleRegistry;
use App\Platform\Modules\ModuleServiceProvider;
use Illuminate\Foundation\Application;
use Tests\Support\Modules\FakeModules;

/**
 * Registers a throw-away module with the given key, core flag and permissions.
 *
 * @param  array<string, string>  $permissions
 */
function fakeModule(string $key, bool $core = false, array $permissions = []): void
{
    $module = new class(app(), $key, $core, $permissions) extends ModuleServiceProvider
    {
        /** @param array<string, string> $declared */
        public function __construct(Application $app, private readonly string $moduleKey, private readonly bool $core, private readonly array $declared)
        {
            parent::__construct($app);
        }

        public function key(): string
        {
            return $this->moduleKey;
        }

        public function label(): string
        {
            return 'Modul Uji';
        }

        public function isCore(): bool
        {
            return $this->core;
        }

        public function permissions(): array
        {
            return $this->declared;
        }
    };

    app()->register($module, force: true);
}

function registry(): ModuleRegistry
{
    return resolve(ModuleRegistry::class);
}

it('lists registered modules and the core list', function (): void {
    FakeModules::register();

    expect(registry()->has('contoh-satu'))->toBeTrue()
        ->and(registry()->has('pengaturan'))->toBeTrue()
        ->and(registry()->has('tidak-ada'))->toBeFalse()
        ->and(registry()->switchable())->toContain('contoh-dua', 'contoh-satu')->not->toContain('riwayat')
        ->and(registry()->keys())->toContain('contoh-satu', 'riwayat', 'pengguna')
        ->and(registry()->label('contoh-dua'))->toBe('Contoh Dua')
        ->and(registry()->isCore('riwayat'))->toBeTrue()
        ->and(registry()->isCore('contoh-satu'))->toBeFalse()
        ->and(ModuleRegistry::feature('contoh-satu'))->toBe('module:contoh-satu');
});

it('rejects a badly formed key', function (string $key): void {
    fakeModule($key);

    expect(fn (): array => registry()->all())->toThrow(InvalidArgumentException::class, 'must be lower case');
})->with(['Contoh', 'contoh_satu', 'contoh--satu', '-contoh', 'contoh1']);

it('rejects a key registered twice', function (): void {
    fakeModule('kembar');
    fakeModule('kembar');

    expect(fn (): array => registry()->all())->toThrow(InvalidArgumentException::class, 'registered twice');
});

it('rejects a core module missing from the core list', function (): void {
    fakeModule('bukan-inti', core: true);

    expect(fn (): array => registry()->all())->toThrow(InvalidArgumentException::class, 'is not in ModuleRegistry::CORE');
});

it('rejects permissions that are not in the permission registry', function (array $permissions): void {
    fakeModule('izin', permissions: $permissions);

    expect(fn (): array => registry()->all())->toThrow(InvalidArgumentException::class);
})->with([
    'unknown key' => [['izin.terbang' => 'Terbang']],
    'other label' => [['perlengkapan.view' => 'Lihat perlengkapan']],
]);
