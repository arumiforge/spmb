<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Form;

use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Enums\FieldType;
use App\Modules\Pengaturan\Enums\SectionKind;
use App\Modules\Pengaturan\Forms\FormDefinitionValidator;
use App\Modules\Pengaturan\Forms\StandardForm;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\FormDefinition;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The public registration form of the current school (D-228, D-241): the published form definition (or the standard
 * form while a school has none; nothing is written from a public request) as steps → sections → fields. Only fields in
 * mode required or optional are shown and accepted: staff and hidden fields never come from public input. The
 * documents section lists the document types asked at registration for the draft's method (`due_self` or
 * `due_assisted`, D-118); the statements section the active statements of the chosen class (and those for every
 * class).
 *
 * A draft stores its answers per step (`data.<step>.<field>`); rules of a step are checked against all answers, so a
 * `visible_if` on an earlier step works. Occupation, education and income are never fields (D-126, D-161).
 */
final readonly class ApplicantForm
{
    /** Answer key of the accepted statement codes (in the step with the statements section). */
    public const string STATEMENTS = 'statements';

    /**
     * @param  list<array{key: string, label: array<string, string>, sections: list<array{key: string, label: array<string, string>, kind: SectionKind, fields: list<FormField>}>}>  $steps
     * @param  list<int>  $classTypeIds  active classes (the class field's choices)
     */
    public function __construct(public ?FormDefinition $version, private array $steps, private array $classTypeIds) {}

    /**
     * The form a new draft starts with: the published version, or the standard form.
     */
    public static function current(): self
    {
        return self::fromVersion(FormDefinition::published());
    }

    /**
     * The form of a draft: the version it started with while that still exists, else the current one.
     */
    public static function forDraft(RegistrationDraft $draft): self
    {
        $version = $draft->form_definition_id === null ? null : FormDefinition::query()->find($draft->form_definition_id);

        return $version instanceof FormDefinition ? self::fromVersion($version) : self::current();
    }

    public static function fromVersion(?FormDefinition $version): self
    {
        $definition = FormDefinitionValidator::normalise($version instanceof FormDefinition ? $version->definition : StandardForm::definition());
        $steps = [];

        foreach ($definition['steps'] as $step) {
            $sections = [];

            foreach (is_array($step['sections'] ?? null) ? $step['sections'] : [] as $section) {
                if (! is_array($section)) {
                    continue;
                }

                $fields = [];

                foreach (is_array($section['fields'] ?? null) ? $section['fields'] : [] as $entry) {
                    $field = is_array($entry) ? FormField::fromDefinition($entry) : null;

                    if ($field instanceof FormField) {
                        $fields[] = $field;
                    }
                }

                $sections[] = [
                    'key' => self::string($section['key'] ?? null),
                    'label' => self::texts($section['label'] ?? null),
                    'kind' => SectionKind::tryFrom(self::string($section['kind'] ?? null)) ?? SectionKind::Fields,
                    'fields' => $fields,
                ];
            }

            $steps[] = ['key' => self::string($step['key'] ?? null), 'label' => self::texts($step['label'] ?? null), 'sections' => $sections];
        }

        /** @var list<int> $classTypeIds */
        $classTypeIds = ClassType::query()->active()->pluck('id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->values()->all();

        return new self($version, $steps, $classTypeIds);
    }

    /**
     * @return list<string>
     */
    public function stepKeys(): array
    {
        return array_column($this->steps, 'key');
    }

    public function hasStep(string $stepKey): bool
    {
        return in_array($stepKey, $this->stepKeys(), true);
    }

    /** The step after `$stepKey`, null after the last one. */
    public function nextStep(string $stepKey): ?string
    {
        $keys = $this->stepKeys();
        $index = array_search($stepKey, $keys, true);

        return $index === false ? null : ($keys[$index + 1] ?? null);
    }

    /**
     * Every field placed in the form (any mode), in form order.
     *
     * @return list<FormField>
     */
    public function fields(?string $stepKey = null): array
    {
        $fields = [];

        foreach ($this->steps as $step) {
            if ($stepKey !== null && $step['key'] !== $stepKey) {
                continue;
            }

            foreach ($step['sections'] as $section) {
                array_push($fields, ...$section['fields']);
            }
        }

        return $fields;
    }

    /**
     * Fields the applicant sees and may fill (required or optional).
     *
     * @return list<FormField>
     */
    public function publicFields(?string $stepKey = null): array
    {
        return array_values(array_filter($this->fields($stepKey), static fn (FormField $field): bool => $field->isPublic()));
    }

    public function field(string $key): ?FormField
    {
        foreach ($this->fields() as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Keys of the school's own public fields (their answers go to `registrations.custom_fields`).
     *
     * @return list<string>
     */
    public function customKeys(): array
    {
        return array_values(array_map(
            static fn (FormField $field): string => $field->key,
            array_filter($this->publicFields(), static fn (FormField $field): bool => $field->custom),
        ));
    }

    /** The step that holds a section of `$kind`, if any. */
    public function stepWith(SectionKind $kind): ?string
    {
        foreach ($this->steps as $step) {
            foreach ($step['sections'] as $section) {
                if ($section['kind'] === $kind) {
                    return $step['key'];
                }
            }
        }

        return null;
    }

    /**
     * Server rules of one step (D-228). Partial: nothing is required (autosave).
     *
     * @return array<string, list<mixed>>
     */
    public function rulesForStep(string $stepKey, RegistrationDraft $draft, bool $partial = false): array
    {
        $rules = [];

        foreach ($this->publicFields($stepKey) as $field) {
            $rules = [...$rules, ...FieldRules::for($field, $partial, $this->classTypeIds)];
        }

        if ($this->stepWith(SectionKind::Statements) === $stepKey) {
            $rules = [...$rules, ...$this->statementRules($draft, $partial)];
        }

        return $rules;
    }

    /**
     * Rules of the whole form, for the final check before submit.
     *
     * @return array<string, list<mixed>>
     */
    public function rulesForAll(RegistrationDraft $draft): array
    {
        $rules = [];

        foreach ($this->stepKeys() as $stepKey) {
            $rules = [...$rules, ...$this->rulesForStep($stepKey, $draft)];
        }

        return $rules;
    }

    /**
     * The answers of one step as sent by the page, cleaned (AnswerNormaliser); keys outside the step's public fields
     * (staff and hidden fields included) are dropped.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalise(string $stepKey, array $input): array
    {
        $values = AnswerNormaliser::normalise($this->publicFields($stepKey), $input);

        if ($this->stepWith(SectionKind::Statements) === $stepKey && array_key_exists(self::STATEMENTS, $input)) {
            $given = $input[self::STATEMENTS];
            $values[self::STATEMENTS] = is_array($given) ? array_values(array_filter($given, is_string(...))) : $given;
        }

        return $values;
    }

    /**
     * Checks the answers of one step against the draft's other answers. A full check returns the errors of every
     * field; a partial one (autosave) keeps the valid answers and returns the problems of the others.
     *
     * @param  array<array-key, mixed>  $input
     * @return array{values: array<string, mixed>, errors: array<string, list<string>>}
     */
    public function check(string $stepKey, RegistrationDraft $draft, array $input, bool $partial = false): array
    {
        $values = $this->normalise($stepKey, $input);
        $context = self::answers($draft);

        foreach ($this->publicFields($stepKey) as $field) {
            unset($context[$field->key]);
        }

        $rules = $this->rulesForStep($stepKey, $draft, $partial);
        [$validated, $errors] = $this->validate([...$context, ...$values], $rules, $draft->locale);

        if ($errors === []) {
            return ['values' => $this->onlyKeys($validated, $rules), 'errors' => []];
        }

        if (! $partial) {
            return ['values' => [], 'errors' => $errors];
        }

        foreach (array_keys($errors) as $key) {
            unset($values[explode('.', $key)[0]]);
        }

        [$validated, $retry] = $this->validate([...$context, ...$values], $rules, $draft->locale);

        return ['values' => $retry === [] ? $this->onlyKeys($validated, $rules) : [], 'errors' => $errors];
    }

    /**
     * Problems of the whole draft (empty when it can be submitted), keyed by field.
     *
     * @return array<string, list<string>>
     */
    public function problems(RegistrationDraft $draft): array
    {
        return $this->validate(self::answers($draft), $this->rulesForAll($draft), $draft->locale)[1];
    }

    /**
     * Every answer of a draft in one list (`data.<step>.<key>` flattened; later steps win).
     *
     * @return array<string, mixed>
     */
    public static function answers(RegistrationDraft $draft): array
    {
        $answers = [];

        foreach ($draft->data ?? [] as $step) {
            if (is_array($step)) {
                foreach ($step as $key => $value) {
                    $answers[(string) $key] = $value;
                }
            }
        }

        return $answers;
    }

    /**
     * Document types asked at registration for `$method` (self-registered when unknown).
     *
     * @return list<DocumentType>
     */
    public function documentTypes(?RegistrationMethod $method): array
    {
        $column = $method === RegistrationMethod::Dibantu ? 'due_assisted' : 'due_self';

        return array_values(DocumentType::query()->active()->ordered()->where($column, DocumentDue::Registration)->get()->all());
    }

    /**
     * Active statements of the class (and those for every class).
     *
     * @return list<ClassStatement>
     */
    public function statements(?int $classTypeId): array
    {
        $query = ClassStatement::query()->active()->ordered();

        $classTypeId === null ? $query->whereNull('class_type_id') : $query->forClass($classTypeId);

        return array_values($query->get()->all());
    }

    /**
     * The form for the page, texts in `$locale`: steps → sections with the public fields, the documents of the
     * draft's method and the statements of its class.
     *
     * @return array{version: int|null, steps: list<array<string, mixed>>, custom_keys: list<string>}
     */
    public function toProps(string $locale, ?RegistrationDraft $draft = null): array
    {
        $steps = [];

        foreach ($this->steps as $step) {
            $sections = [];

            foreach ($step['sections'] as $section) {
                $out = [
                    'key' => $section['key'],
                    'label' => FormField::text($section['label'], $locale) ?? $section['key'],
                    'kind' => $section['kind']->value,
                ];

                match ($section['kind']) {
                    SectionKind::Fields => $out['fields'] = array_values(array_map(
                        static fn (FormField $field): array => $field->toProps($locale),
                        array_filter($section['fields'], static fn (FormField $field): bool => $field->isPublic()),
                    )),
                    SectionKind::Documents => $out['documents'] = array_map(
                        static fn (DocumentType $type): array => self::documentProps($type, $locale),
                        $this->documentTypes($draft?->method),
                    ),
                    SectionKind::Statements => $out['statements'] = array_map(
                        static fn (ClassStatement $statement): array => [
                            'code' => $statement->code,
                            'text' => self::translated($locale, $statement->text, $statement->text_en, $statement->text_ar),
                            'required' => $statement->is_required,
                        ],
                        $this->statements($draft?->class_type_id),
                    ),
                    SectionKind::Summary => null,
                };

                if ($section['kind'] === SectionKind::Fields && ($out['fields'] ?? []) === []) {
                    continue;
                }

                $sections[] = $out;
            }

            $steps[] = ['key' => $step['key'], 'label' => FormField::text($step['label'], $locale) ?? $step['key'], 'sections' => $sections];
        }

        return ['version' => $this->version?->id, 'steps' => $steps, 'custom_keys' => $this->customKeys()];
    }

    /** `$id` in Indonesian, or the English or Arabic text when the page is in that language and it exists. */
    public static function translated(string $locale, string $id, ?string $en, ?string $ar): string
    {
        $text = match ($locale) {
            'en' => $en,
            'ar' => $ar,
            default => null,
        };

        return is_string($text) && trim($text) !== '' ? $text : $id;
    }

    /**
     * @return array<string, mixed>
     */
    private static function documentProps(DocumentType $type, string $locale): array
    {
        return [
            'code' => $type->code,
            'name' => self::translated($locale, $type->name, $type->name_en, $type->name_ar),
            'description' => $type->description === null ? null : self::translated($locale, $type->description, $type->description_en, $type->description_ar),
            'kind' => $type->kind->value,
            'upload' => $type->kind === DocumentKind::Upload && $type->in_form,
            'required' => $type->is_required,
            'may_follow' => $type->may_follow,
            'max_size_kb' => $type->max_size_kb,
            'extensions' => $type->extensionList(),
            'template' => $type->template_enabled && $type->template_path !== null,
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function statementRules(RegistrationDraft $draft, bool $partial): array
    {
        $statements = $this->statements($draft->class_type_id);
        $codes = array_map(static fn (ClassStatement $statement): string => $statement->code, $statements);
        $required = array_values(array_map(
            static fn (ClassStatement $statement): string => $statement->code,
            array_filter($statements, static fn (ClassStatement $statement): bool => $statement->is_required),
        ));

        $rules = [self::STATEMENTS => ['nullable', 'array']];

        if (! $partial && $required !== []) {
            $rules[self::STATEMENTS] = ['present', 'array', $this->allAccepted($required)];
        }

        $rules[self::STATEMENTS.'.*'] = ['string', Rule::in($codes)];

        return $rules;
    }

    /**
     * @param  list<string>  $required
     */
    private function allAccepted(array $required): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($required): void {
            $given = is_array($value) ? array_filter($value, is_string(...)) : [];

            if (array_diff($required, $given) !== []) {
                $fail(self::message('Pendaftaran.validation.statements'));
            }
        };
    }

    /**
     * Runs the rules in the page's language (messages of closure rules are translated while they run).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, list<mixed>>  $rules
     * @return array{0: array<string, mixed>, 1: array<string, list<string>>} validated values, errors
     */
    private function validate(array $data, array $rules, string $locale): array
    {
        $previous = App::getLocale();
        App::setLocale($locale);

        try {
            $attributes = [self::STATEMENTS => trans('Pendaftaran.validation.statements_attribute')];
            $messages = [];

            foreach ($this->publicFields() as $field) {
                $label = FormField::text($field->label, $locale) ?? $field->key;
                $attributes[$field->key] = $label;

                foreach ($field->companions() as $companion) {
                    $attributes[$companion] = $label;
                }

                if ($field->type === FieldType::Phone) {
                    $messages[$field->key.'.regex'] = trans('Pendaftaran.validation.phone', ['attribute' => $label]);
                }
            }

            $generic = trans('Pendaftaran.validation.rules');
            $validator = Validator::make($data, $rules, [...(is_array($generic) ? $generic : []), ...$messages], $attributes);

            if ($validator->fails()) {
                /** @var array<string, list<string>> $errors */
                $errors = $validator->errors()->toArray();

                return [[], $errors];
            }

            /** @var array<string, mixed> $validated */
            $validated = $validator->validated();

            return [$validated, []];
        } finally {
            App::setLocale($previous);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, mixed>
     */
    private function onlyKeys(array $validated, array $rules): array
    {
        return array_intersect_key($validated, $rules);
    }

    private static function string(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    /**
     * @return array<string, string>
     */
    private static function texts(mixed $value): array
    {
        $texts = [];

        foreach (is_array($value) ? $value : [] as $key => $text) {
            if (is_string($key) && is_string($text)) {
                $texts[$key] = $text;
            }
        }

        return $texts;
    }

    /** Text of a validation message, in the language the form is being checked in. */
    private static function message(string $key): string
    {
        $text = trans($key);

        return is_string($text) ? $text : $key;
    }
}
