<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Penjadwalan;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Scheduling\GeneratorInput;
use App\Modules\Tes\Scheduling\SessionGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Override;

/**
 * The choices of "Buat Banyak Sesi": a date range of at most SessionGenerator::MAX_DAYS days from today, weekdays,
 * up to SessionGenerator::MAX_SLOTS time slots that do not overlap, active rooms, an optional wave of the current year
 * and a label prefix. Access is checked by the route middleware (`can:tes.atur`).
 */
class GenerateSessionsRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $year = AcademicYear::current();

        return [
            'date_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$this->today()],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'weekdays' => ['required', 'array', 'min:1', 'max:7'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'slots' => ['required', 'array', 'min:1', 'max:'.SessionGenerator::MAX_SLOTS],
            'slots.*' => ['array:start,end'],
            'slots.*.start' => ['required', 'date_format:H:i'],
            'slots.*.end' => ['required', 'date_format:H:i'],
            'rooms' => ['required', 'array', 'min:1'],
            'rooms.*' => ['integer', 'distinct', Rule::exists('tenant.test_rooms', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'wave_id' => ['nullable', 'integer', Rule::exists('tenant.registration_waves', 'id')->where('academic_year_id', $year->id ?? 0)],
            'label' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! AcademicYear::current() instanceof AcademicYear) {
                $validator->errors()->add('date_from', __('TesPenjadwalan.generator.errors.noYear'));

                return;
            }

            $from = CarbonImmutable::parse($this->string('date_from')->toString());
            $to = CarbonImmutable::parse($this->string('date_to')->toString());

            if ($from->diffInDays($to) + 1 > SessionGenerator::MAX_DAYS) {
                $validator->errors()->add('date_to', __('TesPenjadwalan.generator.errors.range', ['max' => SessionGenerator::MAX_DAYS]));
            }

            $slots = GeneratorInput::fromArray(['slots' => $this->input('slots')])->slots;

            foreach ($slots as $index => $slot) {
                if ($slot['end'] <= $slot['start']) {
                    $validator->errors()->add('slots', __('TesPenjadwalan.generator.errors.slotOrder'));

                    return;
                }

                if ($index > 0 && $slot['start'] < $slots[$index - 1]['end']) {
                    $validator->errors()->add('slots', __('TesPenjadwalan.generator.errors.slotOverlap'));

                    return;
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'date_from.required' => __('TesPenjadwalan.generator.errors.dateFrom'),
            'date_from.date_format' => __('TesPenjadwalan.generator.errors.dateFrom'),
            'date_from.after_or_equal' => __('TesPenjadwalan.generator.errors.past'),
            'date_to.required' => __('TesPenjadwalan.generator.errors.dateTo'),
            'date_to.date_format' => __('TesPenjadwalan.generator.errors.dateTo'),
            'date_to.after_or_equal' => __('TesPenjadwalan.generator.errors.dateOrder'),
            'weekdays.required' => __('TesPenjadwalan.generator.errors.weekdays'),
            'weekdays.min' => __('TesPenjadwalan.generator.errors.weekdays'),
            'weekdays.*' => __('TesPenjadwalan.generator.errors.weekdays'),
            'slots.required' => __('TesPenjadwalan.generator.errors.slots'),
            'slots.min' => __('TesPenjadwalan.generator.errors.slots'),
            'slots.max' => __('TesPenjadwalan.generator.errors.slotsMax', ['max' => SessionGenerator::MAX_SLOTS]),
            'slots.*' => __('TesPenjadwalan.generator.errors.slotTime'),
            'slots.*.start.required' => __('TesPenjadwalan.generator.errors.slotTime'),
            'slots.*.start.date_format' => __('TesPenjadwalan.generator.errors.slotTime'),
            'slots.*.end.required' => __('TesPenjadwalan.generator.errors.slotTime'),
            'slots.*.end.date_format' => __('TesPenjadwalan.generator.errors.slotTime'),
            'rooms.required' => __('TesPenjadwalan.generator.errors.rooms'),
            'rooms.min' => __('TesPenjadwalan.generator.errors.rooms'),
            'rooms.*' => __('TesPenjadwalan.generator.errors.room'),
            'wave_id.*' => __('TesPenjadwalan.generator.errors.wave'),
            'label.max' => __('TesPenjadwalan.generator.errors.label'),
        ];
    }

    /** The checked choices; call only after validation passed. */
    public function generatorInput(): GeneratorInput
    {
        return GeneratorInput::fromArray([
            ...$this->validated(),
            'academic_year_id' => AcademicYear::current()->id ?? 0,
        ]);
    }

    private function today(): string
    {
        return CarbonImmutable::now(resolve(SchoolTime::class)->zone())->toDateString();
    }
}
