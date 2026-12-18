<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Creates or changes a document type (D-118, D-224). The code (`[a-z0-9-]`, 2–30) is unique among types not deleted;
 * the extensions come from DocumentType::ALLOWED_EXTENSIONS (a list or a comma text, kept in the given order); the
 * size limit is 100 KB–50 MB. A paper document is never asked in the form nor printed on the card (both forced off);
 * at most one type prints on the card. `template_path` is a file on the school disk under `templates/`; leaving the
 * key out keeps the current file.
 */
final class SaveDocumentType
{
    use ValidatesInput;

    public const int MIN_SIZE_KB = 100;

    public const int MAX_SIZE_KB = 51200;

    /**
     * @return array<string, mixed>
     */
    public function rules(?DocumentType $current = null): array
    {
        return [
            'code' => [
                'required', 'string', 'regex:/\A[a-z0-9-]{2,30}\z/',
                Rule::unique('tenant.document_types', 'code')->ignore($current?->id)->whereNull('deleted_at'),
            ],
            ...TranslatedFields::rules('name', required: true, max: 100),
            ...TranslatedFields::rules('description', required: false, max: 1000),
            'is_required' => ['sometimes', 'boolean'],
            'may_follow' => ['sometimes', 'boolean'],
            'max_size_kb' => ['required', 'integer', 'between:'.self::MIN_SIZE_KB.','.self::MAX_SIZE_KB],
            'extensions' => ['required', 'array', 'min:1'],
            'extensions.*' => ['string', Rule::in(DocumentType::ALLOWED_EXTENSIONS)],
            'template_path' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/\Atemplates\/[A-Za-z0-9][A-Za-z0-9._-]*\z/'],
            'template_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'template_enabled' => ['sometimes', 'boolean'],
            ...TranslatedFields::rules('template_label', required: false, max: 100),
            'kind' => ['required', Rule::enum(DocumentKind::class)],
            'in_form' => ['sometimes', 'boolean'],
            'due_self' => ['required', Rule::enum(DocumentDue::class)],
            'due_assisted' => ['required', Rule::enum(DocumentDue::class)],
            'show_on_card' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,32767'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  code, name(_en/_ar), description(_en/_ar), is_required, may_follow,
     *                                      max_size_kb, extensions (list or "jpg,png"), template_path, template_name,
     *                                      template_enabled, template_label(_en/_ar), kind, in_form, due_self,
     *                                      due_assisted, show_on_card, sort_order, is_active
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?DocumentType $current = null): DocumentType
    {
        if (array_key_exists('extensions', $data)) {
            $data['extensions'] = $this->extensionList($data['extensions']);
        }

        $values = $this->validateInput($data, $this->rules($current), static function (Validator $validator, array $input) use ($current): void {
            $paper = self::kind($input['kind']) === DocumentKind::Paper;

            if (! $paper && (bool) ($input['show_on_card'] ?? $current->show_on_card ?? false)) {
                $other = DocumentType::query()->where('show_on_card', true)
                    ->when($current instanceof DocumentType, static fn ($query) => $query->whereKeyNot($current?->id))
                    ->first();

                if ($other instanceof DocumentType) {
                    $validator->errors()->add('show_on_card', self::text('documentType.cardTaken', ['name' => $other->name]));
                }
            }

            $path = array_key_exists('template_path', $input) ? $input['template_path'] : $current?->template_path;

            if ((bool) ($input['template_enabled'] ?? $current->template_enabled ?? false) && ($path === null || $path === '')) {
                $validator->errors()->add('template_enabled', self::text('documentType.templateMissing'));
            }
        });

        $kind = self::kind($values['kind']);
        $paper = $kind === DocumentKind::Paper;
        /** @var list<string> $extensions */
        $extensions = $values['extensions'];

        $type = $current ?? new DocumentType;
        $type->fill([
            'code' => $values['code'],
            ...TranslatedFields::values($values, 'name'),
            ...TranslatedFields::values($values, 'description'),
            'is_required' => (bool) ($values['is_required'] ?? $current->is_required ?? true),
            'may_follow' => (bool) ($values['may_follow'] ?? $current->may_follow ?? false),
            'max_size_kb' => self::int($values['max_size_kb']),
            'extensions' => implode(',', $extensions),
            'template_enabled' => (bool) ($values['template_enabled'] ?? $current->template_enabled ?? false),
            ...TranslatedFields::values($values, 'template_label'),
            'kind' => $kind,
            'in_form' => ! $paper && (bool) ($values['in_form'] ?? $current->in_form ?? false),
            'due_self' => $values['due_self'],
            'due_assisted' => $values['due_assisted'],
            'show_on_card' => ! $paper && (bool) ($values['show_on_card'] ?? $current->show_on_card ?? false),
            'sort_order' => self::int($values['sort_order'] ?? null, $current->sort_order ?? 0),
            'is_active' => (bool) ($values['is_active'] ?? $current->is_active ?? true),
        ]);

        if (array_key_exists('template_path', $values)) {
            $type->template_path = is_string($values['template_path']) && $values['template_path'] !== '' ? $values['template_path'] : null;
        }

        if (array_key_exists('template_name', $values)) {
            $type->template_name = is_string($values['template_name']) && trim($values['template_name']) !== '' ? trim($values['template_name']) : null;
        }

        $type->save();

        return $type;
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'code.regex' => self::text('documentType.codeFormat'),
            'max_size_kb.integer' => self::text('documentType.size'),
            'max_size_kb.between' => self::text('documentType.size'),
            'extensions.required' => self::text('documentType.extensions'),
            'extensions.min' => self::text('documentType.extensions'),
            'extensions.*.in' => self::text('documentType.extensionUnknown'),
            'extensions.*.string' => self::text('documentType.extensionUnknown'),
            'template_path.regex' => self::text('documentType.templatePath'),
        ];
    }

    /**
     * A list or comma text of extensions as a list: trimmed, lower case, no repeats, in the given order.
     *
     * @return list<mixed>|mixed
     */
    private function extensionList(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $list = [];

        foreach ($value as $item) {
            $item = is_string($item) ? strtolower(trim($item)) : $item;

            if ($item !== '' && ! in_array($item, $list, true)) {
                $list[] = $item;
            }
        }

        return $list;
    }

    private static function kind(mixed $value): DocumentKind
    {
        return $value instanceof DocumentKind ? $value : DocumentKind::from(is_string($value) ? $value : '');
    }
}
