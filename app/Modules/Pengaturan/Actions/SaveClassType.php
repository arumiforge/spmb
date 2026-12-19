<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Models\ClassType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a class (D-115, D-224). The code 0–9 is unique among classes not deleted (`{K}`, D-226). The
 * quota is optional (D-255): empty means no limit.
 */
final class SaveClassType
{
    use ValidatesInput;

    /**
     * @return array<string, mixed>
     */
    public function rules(?ClassType $current = null): array
    {
        return [
            'code' => [
                'required', 'integer', 'between:0,9',
                Rule::unique('tenant.class_types', 'code')->ignore($current?->id)->whereNull('deleted_at'),
            ],
            ...TranslatedFields::rules('name', required: true, max: 100),
            ...TranslatedFields::rules('description', required: false, max: 1000),
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,32767'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  code, name(_en/_ar), description(_en/_ar), is_active, sort_order, quota
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?ClassType $current = null): ClassType
    {
        $values = $this->validateInput($data, $this->rules($current));

        $class = $current ?? new ClassType;
        $class->fill([
            'code' => self::int($values['code']),
            ...TranslatedFields::values($values, 'name'),
            ...TranslatedFields::values($values, 'description'),
            'is_active' => (bool) ($values['is_active'] ?? $current->is_active ?? true),
            'sort_order' => self::int($values['sort_order'] ?? null, $current->sort_order ?? 0),
            'quota' => array_key_exists('quota', $values) ? self::intOrNull($values['quota']) : $current?->quota,
        ]);
        $class->save();

        return $class;
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'code.integer' => self::text('classType.code'),
            'code.between' => self::text('classType.code'),
            'quota.integer' => self::text('classType.quota'),
            'quota.min' => self::text('classType.quota'),
            'quota.max' => self::text('classType.quota'),
        ];
    }
}
