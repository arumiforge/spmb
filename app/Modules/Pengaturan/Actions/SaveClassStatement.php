<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Models\ClassStatement;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Creates or changes a statement an applicant ticks (D-116, D-224), for one class or (class_type_id NULL) for every
 * class. The code is unique per class, "every class" included. `version` goes up by one whenever `text` changes, so
 * consent records name the wording that was agreed to.
 */
final class SaveClassStatement
{
    use ValidatesInput;

    /**
     * Rules per field. They do not depend on the row being changed: the checks across rows (unique per class or
     * year, overlap) run in handle().
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_type_id' => ['nullable', 'integer', Rule::exists('tenant.class_types', 'id')->whereNull('deleted_at')],
            'code' => ['required', 'string', 'max:40', 'regex:/\A[a-z0-9_-]+\z/'],
            ...TranslatedFields::rules('text', required: true, max: 1000),
            'is_required' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,32767'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  class_type_id, code, text(_en/_ar), is_required, is_active, sort_order
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?ClassStatement $current = null): ClassStatement
    {
        $values = $this->validateInput($data, $this->rules(), static function (Validator $validator, array $input) use ($current): void {
            $classId = self::intOrNull($input['class_type_id'] ?? null);
            $taken = ClassStatement::query()
                ->where('code', $input['code'])
                ->when($classId === null, static fn ($query) => $query->whereNull('class_type_id'), static fn ($query) => $query->where('class_type_id', $classId))
                ->when($current instanceof ClassStatement, static fn ($query) => $query->whereKeyNot($current?->id))
                ->exists();

            if ($taken) {
                $validator->errors()->add('code', self::text('classStatement.codeTaken'));
            }
        });

        $statement = $current ?? new ClassStatement;
        $text = TranslatedFields::values($values, 'text');
        $statement->fill([
            'class_type_id' => self::intOrNull($values['class_type_id'] ?? null),
            'code' => $values['code'],
            ...$text,
            'is_required' => (bool) ($values['is_required'] ?? $current->is_required ?? true),
            'is_active' => (bool) ($values['is_active'] ?? $current->is_active ?? true),
            'sort_order' => self::int($values['sort_order'] ?? null, $current->sort_order ?? 0),
        ]);

        if (! $statement->exists) {
            $statement->version = 1;
        } elseif ($statement->isDirty('text')) {
            $statement->version += 1;
        }

        $statement->save();

        return $statement;
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return ['code.regex' => self::text('classStatement.codeFormat')];
    }
}
