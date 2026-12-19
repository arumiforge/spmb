<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Plans;

use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Fields of the add and edit forms of a plan: identity, price, period, order and every limit (PlanLimitFields).
 * Authorisation is done in PlanController (active Platform Admin).
 */
final class SavePlanRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('plan');

        return [
            'code' => [
                'required',
                'string',
                'max:40',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique(Plan::class, 'code')->ignore($target instanceof Plan ? $target->id : null),
            ],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'period' => ['required', Rule::enum(PlanPeriod::class)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            ...$this->limitFields()->rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => PlanCopy::get('validation.codeRequired'),
            'code.max' => PlanCopy::get('validation.codeFormat'),
            'code.regex' => PlanCopy::get('validation.codeFormat'),
            'code.string' => PlanCopy::get('validation.codeFormat'),
            'code.unique' => PlanCopy::get('validation.codeTaken'),
            'name.required' => PlanCopy::get('validation.nameRequired'),
            'name.max' => PlanCopy::get('validation.nameTooLong'),
            'description.max' => PlanCopy::get('validation.descriptionTooLong'),
            'price.required' => PlanCopy::get('validation.priceRequired'),
            'price.integer' => PlanCopy::get('validation.priceFormat'),
            'price.min' => PlanCopy::get('validation.priceFormat'),
            'price.max' => PlanCopy::get('validation.priceFormat'),
            'period.required' => PlanCopy::get('validation.periodUnknown'),
            'period.enum' => PlanCopy::get('validation.periodUnknown'),
            'sort_order.required' => PlanCopy::get('validation.sortOrderFormat'),
            'sort_order.integer' => PlanCopy::get('validation.sortOrderFormat'),
            'sort_order.min' => PlanCopy::get('validation.sortOrderFormat'),
            'sort_order.max' => PlanCopy::get('validation.sortOrderFormat'),
            ...$this->limitFields()->messages(),
        ];
    }

    /**
     * @return array{code: string, name: string, description: string|null, price: string, period: PlanPeriod, sort_order: int}
     */
    public function planFields(): array
    {
        $description = trim($this->string('description')->toString());

        return [
            'code' => $this->string('code')->toString(),
            'name' => $this->string('name')->toString(),
            'description' => $description === '' ? null : $description,
            'price' => (string) $this->integer('price'),
            'period' => $this->enum('period', PlanPeriod::class) ?? PlanPeriod::Yearly,
            'sort_order' => $this->integer('sort_order'),
        ];
    }

    /**
     * @return array<string, mixed> keyed by PlanLimitKey value
     */
    public function limitValues(): array
    {
        $limits = $this->validated('limits');

        return PlanLimitFields::normalise(is_array($limits) ? $limits : []);
    }

    protected function prepareForValidation(): void
    {
        foreach (['code', 'name', 'description'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $this->merge([$field => $field === 'code' ? mb_strtolower(trim($value)) : trim($value)]);
            }
        }
    }

    private function limitFields(): PlanLimitFields
    {
        return resolve(PlanLimitFields::class);
    }
}
