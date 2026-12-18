<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Http\Requests;

use App\Modules\Referensi\Data\OriginSchoolInput;
use App\Modules\Referensi\Data\RegionPathData;
use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Enums\SchoolLevel;
use App\Modules\Referensi\Enums\SchoolStatus;
use App\Modules\Referensi\Models\Region;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Override;

/**
 * The add/edit form of an origin school. Region codes must exist in the reference list, each one a child of the
 * one above (province → regency → district → village); their names are taken from there. Duplicate checks need the
 * school's list and the national list, so they live in the actions.
 */
final class OriginSchoolRequest extends FormRequest
{
    private const array REGION_FIELDS = [
        'province_code' => RegionLevel::Province,
        'regency_code' => RegionLevel::Regency,
        'district_code' => RegionLevel::District,
        'village_code' => RegionLevel::Village,
    ];

    /** @var array<string, Region> found regions by field, filled by the region check */
    private array $regions = [];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'npsn' => ['nullable', 'string', 'regex:/^\d{8}$/'],
            'level' => ['required', Rule::enum(SchoolLevel::class)],
            'status' => ['nullable', Rule::enum(SchoolStatus::class)],
            'province_code' => ['required', 'string', 'max:20'],
            'regency_code' => ['required', 'string', 'max:20'],
            'district_code' => ['required', 'string', 'max:20'],
            'village_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        $text = static fn (string $key): string => (string) __('Referensi.validation.'.$key);

        $messages = [
            'name.required' => $text('nameRequired'),
            'name.max' => $text('nameMax'),
            'npsn.regex' => $text('npsnFormat'),
            'npsn.string' => $text('npsnFormat'),
            'level.required' => $text('levelRequired'),
            'level.enum' => $text('levelInvalid'),
            'status.enum' => $text('statusInvalid'),
            'province_code.required' => $text('provinceRequired'),
            'regency_code.required' => $text('regencyRequired'),
            'district_code.required' => $text('districtRequired'),
        ];

        foreach (array_keys(self::REGION_FIELDS) as $field) {
            $messages[$field.'.string'] = $text('regionInvalid');
            $messages[$field.'.max'] = $text('regionInvalid');
        }

        return $messages;
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $this->checkRegions($validator);
            },
        ];
    }

    public function toInput(): OriginSchoolInput
    {
        $status = $this->validated('status');

        return new OriginSchoolInput(
            name: trim((string) preg_replace('/\s+/u', ' ', $this->string('name')->toString())),
            npsn: $this->filled('npsn') ? $this->string('npsn')->toString() : null,
            level: SchoolLevel::from($this->string('level')->toString()),
            status: is_string($status) && $status !== '' ? SchoolStatus::from($status) : null,
            region: new RegionPathData(
                provinceCode: $this->regions['province_code']->code,
                provinceName: $this->regions['province_code']->name,
                regencyCode: $this->regions['regency_code']->code,
                regencyName: $this->regions['regency_code']->name,
                districtCode: $this->regions['district_code']->code,
                districtName: $this->regions['district_code']->name,
                villageCode: ($this->regions['village_code'] ?? null)?->code,
                villageName: ($this->regions['village_code'] ?? null)?->name,
            ),
        );
    }

    #[Override]
    protected function prepareForValidation(): void
    {
        $clean = [];

        foreach (['npsn', ...array_keys(self::REGION_FIELDS)] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $clean[$field] = preg_replace('/\s+/', '', $value);
            }
        }

        $this->merge($clean);
    }

    /**
     * Every chosen code exists at its level and sits under the code chosen above it.
     */
    private function checkRegions(Validator $validator): void
    {
        $codes = array_filter(
            array_map(fn (string $field): string => $this->string($field)->toString(), array_keys(self::REGION_FIELDS)),
            static fn (string $code): bool => $code !== '',
        );
        $found = Region::query()->whereIn('code', $codes)->get()->keyBy('code');
        $parent = null;

        foreach (self::REGION_FIELDS as $field => $level) {
            $code = $this->string($field)->toString();

            if ($code === '') {
                break;
            }

            $region = $found->get($code);

            if (! $region instanceof Region || $region->level !== $level || $region->parent_code !== $parent) {
                $validator->errors()->add($field, (string) __('Referensi.validation.regionInvalid'));

                return;
            }

            $this->regions[$field] = $region;
            $parent = $region->code;
        }
    }
}
