<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Actions\SaveFlow;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\Flow;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Validation\ValidationException;

/**
 * Flows as data (D-228): stages in a fixed order, switches and options, registration and announcement always on.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @param  callable(list<array<string, mixed>>): list<array<string, mixed>>  $change
 * @return array<string, list<string>>
 */
function formulirFlowErrors(callable $change): array
{
    try {
        resolve(SaveFlow::class)->handle(['stages' => $change(StandardFlow::definition()['stages'])]);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('follows the standard flow until a school saves one', function (): void {
    expect(StandardFlow::current())->toBe(StandardFlow::definition())
        ->and(StandardFlow::enabled('test'))->toBeTrue()
        ->and(StandardFlow::enabled('interview'))->toBeFalse()
        ->and(array_column(StandardFlow::definition()['stages'], 'key'))
        ->toBe(['registration', 'documents', 'test', 'interview', 'announcement', 'reregistration']);
});

it('saves switches and options, normalised and audited', function (): void {
    $flow = resolve(SaveFlow::class)->handle(['stages' => [
        ['key' => 'registration', 'enabled' => true],
        ['key' => 'documents', 'enabled' => true, 'options' => ['check_by_staff' => false]],
        ['key' => 'test', 'enabled' => false, 'options' => []],
        ['key' => 'interview', 'enabled' => true, 'options' => ['with_parents' => true]],
        ['key' => 'announcement', 'enabled' => true, 'options' => ['show_scores' => true]],
        ['key' => 'reregistration', 'enabled' => true],
    ]]);

    expect(StandardFlow::enabled('test'))->toBeFalse()
        ->and(StandardFlow::enabled('interview'))->toBeTrue()
        ->and(StandardFlow::current()['stages'][1]['options'])->toBe(['check_by_staff' => false])
        ->and(StandardFlow::current()['stages'][5]['options'])->toBe(['with_payment' => false])
        ->and(AuditLog::query()->where('auditable_type', $flow->getMorphClass())->where('auditable_id', (string) $flow->id)->count())->toBe(1);

    resolve(SaveFlow::class)->handle(StandardFlow::definition());

    expect(Flow::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('auditable_type', $flow->getMorphClass())->where('auditable_id', (string) $flow->id)->pluck('event')->last())
        ->toBe(AuditEvent::Updated);
});

it('keeps registration and the announcement on', function (string $stage, int $index): void {
    $errors = formulirFlowErrors(function (array $stages) use ($index): array {
        $stages[$index]['enabled'] = false;

        return $stages;
    });

    expect($errors)->toHaveKey("definition.stages.{$index}.enabled")
        ->and($errors["definition.stages.{$index}.enabled"][0])->toContain(__('PengaturanFormulir.stages.'.$stage.'.title'));
})->with([['registration', 0], ['announcement', 4]]);

it('refuses unknown, missing, repeated or reordered stages and unknown options', function (callable $change, string $path): void {
    expect(formulirFlowErrors($change))->toHaveKey('definition.'.$path);
})->with([
    'unknown stage' => [fn (array $s): array => [...$s, ['key' => 'payment', 'enabled' => true]], 'stages.6.key'],
    'missing stage' => [fn (array $s): array => array_slice($s, 0, 5), 'stages'],
    'repeated stage' => [fn (array $s): array => [...$s, $s[2]], 'stages.6.key'],
    'reordered' => [fn (array $s): array => [$s[0], $s[2], $s[1], $s[3], $s[4], $s[5]], 'stages'],
    'unknown option' => [function (array $s): array {
        $s[2]['options']['minimum_score'] = true;

        return $s;
    }, 'stages.2.options.minimum_score'],
    'option not a switch' => [function (array $s): array {
        $s[2]['options']['has_scores'] = 'yes';

        return $s;
    }, 'stages.2.options.has_scores'],
    'enabled not a switch' => [function (array $s): array {
        $s[1]['enabled'] = 'on';

        return $s;
    }, 'stages.1.enabled'],
]);

it('ignores a broken stored flow and follows the standard one', function (): void {
    Flow::factory()->create(['definition' => ['stages' => [['key' => 'registration', 'enabled' => false]]]]);

    expect(StandardFlow::current())->toBe(StandardFlow::definition());
});
