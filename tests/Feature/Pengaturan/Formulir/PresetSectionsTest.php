<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Enums\FormStatus;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\FormDefinition;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Platform\Presets\PresetResult;
use App\Platform\Presets\PresetSections;
use Tests\Support\Presets\PresetFiles;

/**
 * Preset sections `form` and `flows` (D-225, D-228): standard and custom round trips, idempotence, overwrite.
 */

/**
 * @param  array<string, mixed>  $sections
 */
function formulirApplyPreset(School $school, array $sections, bool $overwrite = false, bool $dryRun = false): PresetResult
{
    $path = PresetFiles::write(['version' => 1, 'settings' => new stdClass, ...$sections]);

    return resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($path), $school, $overwrite, $dryRun);
}

/**
 * @return array<string, mixed>
 */
function formulirCustomForm(): array
{
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][5]['mode'] = 'required';
    $definition['steps'][0]['sections'][0]['fields'][0]['label'] = ['id' => 'Nama lengkap anak'];
    $definition['steps'][2]['sections'][0]['fields'][] = [
        'key' => 'school_status', 'custom' => true, 'type' => 'choice', 'mode' => 'optional', 'label' => ['id' => 'Status sekolah asal'],
        'choices' => [['value' => 'negeri', 'label' => ['id' => 'Negeri']], ['value' => 'swasta', 'label' => ['id' => 'Swasta']]],
    ];

    return $definition;
}

/**
 * @return list<array<string, mixed>>
 */
function formulirCustomFlows(): array
{
    $stages = StandardFlow::definition()['stages'];
    $stages[2]['enabled'] = false;
    $stages[3]['enabled'] = true;
    $stages[5]['options']['with_payment'] = true;

    return [['key' => StandardFlow::APPLICANT, 'stages' => $stages]];
}

it('applies the standard form and flows and exports them as standard', function (): void {
    $school = school('a', makeCurrent: false);

    $result = formulirApplyPreset($school, ['form' => 'standard', 'flows' => 'standard']);
    $export = resolve(PresetSections::class)->export($school);

    expect($result->sections['form'] ?? [])->toBe(['published form version 1 (standard)'])
        ->and($result->sections['flows'] ?? [])->toBe([])
        ->and($export['form'])->toBe('standard')
        ->and($export['flows'])->toBe('standard')
        ->and($school->execute(static fn (): bool => StandardForm::matches(FormDefinition::published()->definition ?? [])))->toBeTrue()
        ->and($school->execute(static fn (): int => Flow::query()->count()))->toBe(0);
});

it('round-trips a custom form and custom flows', function (): void {
    $school = school('a', makeCurrent: false);
    formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => formulirCustomFlows()]);
    $export = resolve(PresetSections::class)->export($school);

    expect($export['form'])->toBe(FormDefinitionValidator::normalise(formulirCustomForm()))
        ->and($export['flows'])->toBe(formulirCustomFlows());

    $fresh = school('b', makeCurrent: false);
    formulirApplyPreset($fresh, ['form' => $export['form'], 'flows' => $export['flows']]);

    expect(resolve(PresetSections::class)->export($fresh)['form'])->toBe($export['form'])
        ->and(resolve(PresetSections::class)->export($fresh)['flows'])->toBe($export['flows']);
});

it('changes nothing when the same form and flows are applied again', function (): void {
    $school = school('a', makeCurrent: false);
    formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => formulirCustomFlows()]);
    $audits = $school->execute(static fn (): int => AuditLog::query()->count());

    $again = formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => formulirCustomFlows()], overwrite: true);

    expect($again->sections['form'] ?? [])->toBe([])
        ->and($again->sections['flows'] ?? [])->toBe([])
        ->and($school->execute(static fn (): int => AuditLog::query()->count()))->toBe($audits)
        ->and($school->execute(static fn (): int => FormDefinition::query()->count()))->toBe(1);
});

it('keeps a different published form unless overwrite, then publishes a new version', function (): void {
    $school = school('a', makeCurrent: false);
    formulirApplyPreset($school, ['form' => 'standard', 'flows' => 'standard']);

    $kept = formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => formulirCustomFlows()]);

    expect($kept->sections['form'] ?? [])->toBe([])
        ->and($kept->sections['flows'] ?? [])->toBe(['added flow applicant']);

    $dry = formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => 'standard'], overwrite: true, dryRun: true);

    expect($dry->sections['form'] ?? [])->toBe(['replaced form version 1 with version 2'])
        ->and($dry->sections['flows'] ?? [])->toBe(['replaced flow applicant'])
        ->and($school->execute(static fn (): int => FormDefinition::query()->count()))->toBe(1);

    formulirApplyPreset($school, ['form' => formulirCustomForm(), 'flows' => 'standard'], overwrite: true);

    expect($school->execute(static fn (): array => FormDefinition::query()->orderBy('version')->pluck('status')->all()))
        ->toBe([FormStatus::Archived, FormStatus::Published])
        ->and(resolve(PresetSections::class)->export($school)['flows'])->toBe('standard');
});

it('refuses an invalid form or flows section before writing, in English', function (array $sections, string $problem): void {
    $school = school('a', makeCurrent: false);

    try {
        formulirApplyPreset($school, $sections);
        $this->fail('The preset should be refused.');
    } catch (InvalidPreset $exception) {
        expect($exception->getMessage())->toContain($problem);
    }

    expect($school->execute(static fn (): int => FormDefinition::query()->count()))->toBe(0);
})->with([
    'form neither standard nor a definition' => [['form' => 'custom'], 'form: must be "standard"'],
    'fixed field hidden' => [['form' => (function (): array {
        $definition = StandardForm::definition();
        $definition['steps'][0]['sections'][0]['fields'][0]['mode'] = 'hidden';

        return $definition;
    })()], 'form.steps.0.sections.0.fields.0.mode: "Full name" is always required'],
    'flows not a list' => [['flows' => 'custom'], 'flows: must be "standard"'],
    'unknown flow' => [['flows' => [['key' => 'transfer', 'stages' => []]]], 'flows.0.key: must be one of applicant'],
    'registration off' => [['flows' => (function (): array {
        $stages = StandardFlow::definition()['stages'];
        $stages[0]['enabled'] = false;

        return [['key' => 'applicant', 'stages' => $stages]];
    })()], 'flows.0.stages.0.enabled: The stage "Registration" is always used'],
]);
