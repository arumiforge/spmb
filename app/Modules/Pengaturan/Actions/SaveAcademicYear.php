<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Creates or changes an academic year (D-224). The code is `YYYY/YYYY` with the second year one after the first; an
 * empty name becomes "Tahun Ajaran <code>". Making a year current clears the other current year in the same
 * transaction (both changes audited).
 */
final class SaveAcademicYear
{
    use ValidatesInput;

    /**
     * @return array<string, mixed>
     */
    public function rules(?AcademicYear $current = null): array
    {
        return [
            'code' => [
                'required', 'string', 'regex:/\A\d{4}\/\d{4}\z/',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && (int) substr($value, 5, 4) !== (int) substr($value, 0, 4) + 1) {
                        $fail(self::text('academicYear.codeSequence'));
                    }
                },
                Rule::unique('tenant.academic_years', 'code')->ignore($current?->id),
            ],
            'name' => ['nullable', 'string', 'max:100'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(AcademicYearStatus::class)],
            'is_current' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data  code, name, starts_on, ends_on (Y-m-d), status, is_current
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?AcademicYear $current = null): AcademicYear
    {
        $values = $this->validateInput($data, $this->rules($current), static function (Validator $validator, array $input): void {
            $starts = $input['starts_on'] ?? null;
            $ends = $input['ends_on'] ?? null;

            if (is_string($starts) && is_string($ends) && $ends <= $starts) {
                $validator->errors()->add('ends_on', self::text('academicYear.endsAfterStarts'));
            }
        });

        /** @var string $code */
        $code = $values['code'];
        $name = is_string($values['name'] ?? null) && trim($values['name']) !== ''
            ? trim($values['name'])
            : self::text('academicYear.defaultName', ['code' => $code]);
        $isCurrent = (bool) ($values['is_current'] ?? $current->is_current ?? false);

        return DB::connection('tenant')->transaction(static function () use ($current, $values, $code, $name, $isCurrent): AcademicYear {
            if ($isCurrent) {
                AcademicYear::query()->where('is_current', true)
                    ->when($current instanceof AcademicYear, static fn ($query) => $query->whereKeyNot($current?->id))
                    ->get()
                    ->each(static function (AcademicYear $other): void {
                        $other->is_current = false;
                        $other->save();
                    });
            }

            $year = $current ?? new AcademicYear;
            $year->fill([
                'code' => $code,
                'name' => $name,
                'starts_on' => $values['starts_on'] ?? null,
                'ends_on' => $values['ends_on'] ?? null,
                'status' => $values['status'],
                'is_current' => $isCurrent,
            ]);
            $year->save();

            return $year;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return ['code.regex' => self::text('academicYear.codeFormat')];
    }
}
