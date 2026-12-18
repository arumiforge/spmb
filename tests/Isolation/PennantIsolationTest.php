<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Tenancy\Tasks\ScopePennantTask;
use Illuminate\Support\Facades\DB;
use Laravel\Pennant\Feature;
use Tests\Support\Modules\FakeModules;

beforeEach(function (): void {
    FakeModules::register();
});

/**
 * Pennant keeps resolved values in memory; switching schools in one process must not carry them over.
 */
it('keeps module switches per school when schools switch in one process', function (): void {
    $a = school('a');
    resolve(ModuleManager::class)->disable('contoh-satu');
    $b = school('b');
    resolve(ModuleManager::class)->enable('contoh-satu');

    foreach ([[$a, false], [$b, true], [$a, false], [$b, true]] as [$school, $on]) {
        /** @var School $school */
        $school->makeCurrent();

        expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBe($on)
            ->and(Feature::active(ModuleRegistry::feature('contoh-satu')))->toBe($on);
    }

    School::forgetCurrent();
    expect(resolve(ModuleManager::class)->isEnabled('contoh-satu'))->toBeFalse();
});

it('stores the switch in the school database, scoped to the school', function (): void {
    $a = school('a');
    resolve(ModuleManager::class)->disable('contoh-satu');

    $rows = DB::connection('tenant')->table('features')->get(['name', 'scope', 'value']);
    expect($rows->pluck('name')->all())->toContain('module:contoh-satu')
        ->and($rows->pluck('scope')->unique()->all())->toBe([ScopePennantTask::scope($a)]);

    school('b');
    expect(DB::connection('tenant')->table('features')->where('name', 'module:contoh-satu')->value('value'))
        ->not->toBe('false');
});

it('answers module routes per school across requests in one application', function (): void {
    $this->withoutVite();
    school('a');
    resolve(ModuleManager::class)->disable('contoh-satu');
    school('b');
    School::forgetCurrent();

    foreach ([['a', 404], ['b', 200], ['a', 404], ['b', 200]] as [$slug, $status]) {
        $this->get('http://'.$slug.'.test/contoh-satu')->assertStatus($status);
        expect(School::current())->toBeNull();
    }
});
