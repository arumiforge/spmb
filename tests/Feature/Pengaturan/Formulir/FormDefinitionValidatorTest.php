<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\FieldMode;
use App\Modules\Pengaturan\Forms\FieldCatalogue;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Forms\StandardForm;

/**
 * Field catalogue, standard form and the form definition checks (D-228). No database needed.
 */

/**
 * @param  callable(array<string, mixed>): array<string, mixed>  $change
 * @return array<string, string>
 */
function formulirProblems(callable $change, string $locale = 'id'): array
{
    return resolve(FormDefinitionValidator::class)->problems($change(StandardForm::definition()), $locale);
}

/**
 * @param  array<string, mixed>  $definition
 * @param  array<string, mixed>  $field
 * @return array<string, mixed>
 */
function formulirWithField(array $definition, array $field, int $step = 0, int $section = 0): array
{
    $definition['steps'][$step]['sections'][$section]['fields'][] = $field;

    return $definition;
}

/**
 * @param  array<string, mixed>  $definition
 * @return array<string, mixed>
 */
function formulirSetMode(array $definition, string $key, string $mode): array
{
    foreach ($definition['steps'] as $s => $step) {
        foreach ($step['sections'] as $c => $section) {
            foreach ($section['fields'] ?? [] as $f => $field) {
                if ($field['key'] === $key) {
                    $definition['steps'][$s]['sections'][$c]['fields'][$f]['mode'] = $mode;
                }
            }
        }
    }

    return $definition;
}

/**
 * @param  array<string, mixed>  $definition
 * @return array<string, mixed>
 */
function formulirWithout(array $definition, string $key): array
{
    foreach ($definition['steps'] as $s => $step) {
        foreach ($step['sections'] as $c => $section) {
            if (isset($section['fields'])) {
                $definition['steps'][$s]['sections'][$c]['fields'] = array_values(array_filter(
                    $section['fields'],
                    static fn (array $field): bool => $field['key'] !== $key,
                ));
            }
        }
    }

    return $definition;
}

it('accepts the standard form', function (): void {
    expect(formulirProblems(fn (array $d): array => $d))->toBe([])
        ->and(StandardForm::matches(StandardForm::definition()))->toBeTrue();
});

it('puts every built-in field in the standard form once with its default mode', function (): void {
    $fields = array_column(array_column(FormDefinitionValidator::fields(StandardForm::definition()), 'field'), 'mode', 'key');

    expect(array_keys($fields))->toEqualCanonicalizing(array_keys(FieldCatalogue::all()));

    foreach (FieldCatalogue::all() as $key => $field) {
        expect($fields[$key])->toBe($field->defaultMode->value);
    }
});

it('gives every built-in field a label in three languages and its default among its modes', function (): void {
    foreach (FieldCatalogue::all() as $field) {
        expect($field->label)->toHaveKeys(['id', 'en', 'ar'])
            ->and($field->allows($field->defaultMode))->toBeTrue();
    }

    expect(FieldCatalogue::fixed())->toContain('full_name', 'birth_date', 'contact_phone', 'class_type_id')
        ->and(FieldCatalogue::get('nik')?->allows(FieldMode::Hidden))->toBeFalse()
        ->and(FieldCatalogue::get('nisn')?->personal)->toBeTrue();
});

it('refuses an unknown built-in field', function (): void {
    $problems = formulirProblems(fn (array $d): array => formulirWithField($d, ['key' => 'hobby', 'mode' => 'optional']));

    expect($problems)->toHaveKey('steps.0.sections.0.fields.12.key')
        ->and($problems['steps.0.sections.0.fields.12.key'])->toContain('hobby');
});

it('refuses a field asked twice', function (): void {
    $problems = formulirProblems(fn (array $d): array => formulirWithField($d, ['key' => 'religion', 'mode' => 'optional'], 1, 0));

    expect($problems)->toHaveKey('steps.1.sections.0.fields.3.key');
});

it('refuses duplicate step and section keys', function (): void {
    $problems = formulirProblems(function (array $d): array {
        $d['steps'][1]['key'] = 'student';
        $d['steps'][1]['sections'][1]['key'] = 'father';

        return $d;
    });

    expect($problems)->toHaveKeys(['steps.1.key', 'steps.1.sections.1.key']);
});

it('refuses a mode the field does not allow', function (): void {
    expect(formulirProblems(fn (array $d): array => formulirSetMode($d, 'full_name', 'optional')))
        ->toHaveKey('steps.0.sections.0.fields.0.mode')
        ->and(formulirProblems(fn (array $d): array => formulirSetMode($d, 'nik', 'hidden')))
        ->toHaveKey('steps.0.sections.0.fields.5.mode')
        ->and(formulirProblems(fn (array $d): array => formulirSetMode($d, 'religion', 'maybe')))
        ->toHaveKey('steps.0.sections.0.fields.7.mode')
        ->and(formulirProblems(fn (array $d): array => formulirSetMode($d, 'nisn', 'hidden')))->toBe([]);
});

it('needs every fixed field', function (): void {
    $problems = formulirProblems(fn (array $d): array => formulirWithout($d, 'birth_date'));

    expect($problems)->toHaveKey('steps')
        ->and($problems['steps'])->toContain('Tanggal lahir');
});

it('keeps at least one parent name on the public form', function (): void {
    $problems = formulirProblems(function (array $d): array {
        $d = formulirSetMode($d, 'father_name', 'staff');
        $d = formulirSetMode($d, 'mother_name', 'hidden');

        return formulirSetMode($d, 'guardian_name', 'hidden');
    });

    expect($problems)->toHaveKey('steps')
        ->and(formulirProblems(fn (array $d): array => formulirSetMode($d, 'father_name', 'hidden')))->toBe([]);
});

it('accepts custom fields of the simple types', function (string $type): void {
    $field = ['key' => 'own_question', 'custom' => true, 'type' => $type, 'mode' => 'optional', 'label' => ['id' => 'Pertanyaan']];

    if ($type === 'choice') {
        $field['choices'] = [['value' => 'a', 'label' => ['id' => 'Satu']], ['value' => 'b', 'label' => ['id' => 'Dua']]];
    }

    expect(formulirProblems(fn (array $d): array => formulirWithField($d, $field)))->toBe([]);
})->with(['text', 'number', 'choice', 'date', 'yes_no']);

it('checks custom fields', function (array $field, string $path): void {
    $base = ['key' => 'own_question', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Pertanyaan']];

    expect(formulirProblems(fn (array $d): array => formulirWithField($d, [...$base, ...$field])))
        ->toHaveKey('steps.0.sections.0.fields.12.'.$path);
})->with([
    'unknown type' => [['type' => 'file'], 'type'],
    'choice without choices' => [['type' => 'choice'], 'choices'],
    'choice with one choice' => [['type' => 'choice', 'choices' => [['value' => 'a', 'label' => ['id' => 'A']]]], 'choices'],
    'duplicate choice' => [['type' => 'choice', 'choices' => [['value' => 'a', 'label' => ['id' => 'A']], ['value' => 'a', 'label' => ['id' => 'B']]]], 'choices.1.value'],
    'choice without label' => [['type' => 'choice', 'choices' => [['value' => 'a', 'label' => ['id' => 'A']], ['value' => 'b', 'label' => ['en' => 'B']]]], 'choices.1.label.id'],
    'no Indonesian label' => [['label' => ['en' => 'Question']], 'label.id'],
    'key of a built-in field' => [['key' => 'religion'], 'key'],
    'bad key' => [['key' => 'Own Question'], 'key'],
    'long label' => [['label' => ['id' => str_repeat('a', 151)]], 'label.id'],
]);

it('needs Indonesian labels on steps and sections', function (): void {
    $problems = formulirProblems(function (array $d): array {
        $d['steps'][0]['label'] = ['en' => 'Student'];
        $d['steps'][0]['sections'][1]['label']['id'] = ' ';

        return $d;
    });

    expect($problems)->toHaveKeys(['steps.0.label.id', 'steps.0.sections.1.label.id']);
});

it('checks the step and section structure', function (): void {
    expect(resolve(FormDefinitionValidator::class)->problems('standard'))->toHaveKey('steps')
        ->and(resolve(FormDefinitionValidator::class)->problems(['steps' => []]))->toHaveKey('steps')
        ->and(formulirProblems(function (array $d): array {
            $d['steps'][2]['sections'] = [];

            return $d;
        }))->toHaveKey('steps.2.sections')
        ->and(formulirProblems(function (array $d): array {
            $d['steps'][0]['sections'][] = ['key' => 'more_documents', 'label' => ['id' => 'Berkas lagi'], 'kind' => 'documents'];

            return $d;
        }))->toHaveKey('steps.3.sections.1.kind');
});

it('needs visible_if to point to an earlier yes or no field', function (): void {
    expect(formulirProblems(fn (array $d): array => formulirWithField($d, ['key' => 'own_question', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Pertanyaan'], 'visible_if' => ['field' => 'religion', 'equals' => true]])))
        ->toHaveKey('steps.0.sections.0.fields.12.visible_if')
        ->and(formulirProblems(fn (array $d): array => formulirWithField($d, ['key' => 'own_question', 'custom' => true, 'type' => 'text', 'mode' => 'optional', 'label' => ['id' => 'Pertanyaan'], 'visible_if' => ['field' => 'has_guardian', 'equals' => true]], 1, 3)))
        ->toBe([]);
});

it('writes the problems in English for the Platform Admin', function (): void {
    $problems = formulirProblems(fn (array $d): array => formulirSetMode($d, 'full_name', 'hidden'), 'en');

    expect($problems['steps.0.sections.0.fields.0.mode'])->toBe('"Full name" is always required from future students.');
});

it('normalises labels equal to the catalogue and empty translations away', function (): void {
    $definition = StandardForm::definition();
    $definition['steps'][0]['sections'][0]['fields'][0]['label'] = ['id' => 'Nama lengkap', 'en' => '', 'ar' => null];
    $definition['steps'][0]['sections'][0]['fields'][1]['label'] = ['id' => 'Jenis kelamin anak'];

    $normalised = FormDefinitionValidator::normalise($definition);

    expect($normalised['steps'][0]['sections'][0]['fields'][0])->toBe(['key' => 'full_name', 'mode' => 'required'])
        ->and($normalised['steps'][0]['sections'][0]['fields'][1]['label'])->toBe(['id' => 'Jenis kelamin anak'])
        ->and(StandardForm::matches($definition))->toBeFalse();
});
