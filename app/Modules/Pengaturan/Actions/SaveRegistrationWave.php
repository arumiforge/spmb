<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Actions;

use App\Modules\Pengaturan\Actions\Concerns\TranslatedFields;
use App\Modules\Pengaturan\Actions\Concerns\ValidatesInput;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Creates or changes a registration wave (D-121, D-224). Times arrive in the school's time zone (`Y-m-d H:i` or
 * `Y-m-d\TH:i`) or as Carbon instants and are stored as UTC. The number 1–9 is unique per year (`{G}`, D-226); the
 * closing time follows the opening time; an active wave must not overlap another active wave of the same year; an
 * online quota only goes with the quota mode `online_limit` and is not larger than the quota.
 */
final readonly class SaveRegistrationWave
{
    use ValidatesInput;

    /** Time fields that may be empty. */
    private const array OPTIONAL_TIMES = ['announcement_at', 'reregistration_starts_at', 'reregistration_ends_at'];

    public function __construct(private SchoolTime $time) {}

    /**
     * Rules per field. They do not depend on the row being changed: the checks across rows (unique per class or
     * year, overlap) run in handle().
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'academic_year_id' => ['required', 'integer', Rule::exists('tenant.academic_years', 'id')],
            'number' => ['required', 'integer', 'between:1,9'],
            ...TranslatedFields::rules('name', required: true, max: 100),
            'opens_at' => ['required', $this->timeRule()],
            'closes_at' => ['required', $this->timeRule()],
            'quota' => ['nullable', 'integer', 'min:1', 'max:1000000', 'required_if:quota_mode,'.QuotaMode::Close->value],
            'quota_mode' => ['required', Rule::enum(QuotaMode::class)],
            'online_quota' => ['nullable', 'integer', 'min:1', 'max:1000000', 'required_if:quota_mode,'.QuotaMode::OnlineLimit->value],
            'test_schedule_pending' => ['sometimes', 'boolean'],
            ...TranslatedFields::rules('description', required: false, max: 2000),
            'is_active' => ['sometimes', 'boolean'],
        ];
        foreach (self::OPTIONAL_TIMES as $field) {
            $rules[$field] = ['nullable', $this->timeRule()];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $data  academic_year_id, number, name(_en/_ar), opens_at, closes_at, quota,
     *                                      quota_mode, online_quota, announcement_at, reregistration_starts_at,
     *                                      reregistration_ends_at, test_schedule_pending, description(_en/_ar), is_active
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?RegistrationWave $current = null): RegistrationWave
    {
        $values = $this->validateInput($data, $this->rules(), function (Validator $validator, array $input) use ($current): void {
            $this->checkAcrossRows($validator, $input, $current);
        });

        $wave = $current ?? new RegistrationWave;
        $mode = $this->mode($values['quota_mode']);
        $wave->fill([
            'academic_year_id' => self::int($values['academic_year_id']),
            'number' => self::int($values['number']),
            ...TranslatedFields::values($values, 'name'),
            'opens_at' => $this->time->toUtc($values['opens_at']),
            'closes_at' => $this->time->toUtc($values['closes_at']),
            'quota' => self::intOrNull($values['quota'] ?? null),
            'quota_mode' => $mode,
            'online_quota' => $mode === QuotaMode::OnlineLimit ? self::intOrNull($values['online_quota'] ?? null) : null,
            'announcement_at' => $this->time->toUtcOrNull($values['announcement_at'] ?? null),
            'reregistration_starts_at' => $this->time->toUtcOrNull($values['reregistration_starts_at'] ?? null),
            'reregistration_ends_at' => $this->time->toUtcOrNull($values['reregistration_ends_at'] ?? null),
            'test_schedule_pending' => (bool) ($values['test_schedule_pending'] ?? $current->test_schedule_pending ?? false),
            ...TranslatedFields::values($values, 'description'),
            'is_active' => (bool) ($values['is_active'] ?? $current->is_active ?? true),
        ]);
        $wave->save();

        return $wave;
    }

    /**
     * Another active, not deleted wave of the year whose time overlaps `$opens`–`$closes` (both ends included).
     */
    public function overlapping(int $yearId, CarbonInterface $opens, CarbonInterface $closes, ?int $exceptId = null): ?RegistrationWave
    {
        return RegistrationWave::query()
            ->where('academic_year_id', $yearId)
            ->where('is_active', true)
            ->where('opens_at', '<=', $closes)
            ->where('closes_at', '>=', $opens)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->oldest('opens_at')
            ->first();
    }

    /**
     * @return array<string, string>
     */
    protected function ownMessages(): array
    {
        return [
            'number.integer' => self::text('wave.number'),
            'number.between' => self::text('wave.number'),
            'quota.integer' => self::text('wave.quota'),
            'quota.min' => self::text('wave.quota'),
            'quota.max' => self::text('wave.quota'),
            'quota.required_if' => self::text('wave.quotaRequired'),
            'online_quota.integer' => self::text('wave.quota'),
            'online_quota.min' => self::text('wave.quota'),
            'online_quota.max' => self::text('wave.quota'),
            'online_quota.required_if' => self::text('wave.onlineQuotaRequired'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function checkAcrossRows(Validator $validator, array $input, ?RegistrationWave $current): void
    {
        $errors = $validator->errors();
        $yearId = self::int($input['academic_year_id']);
        $number = self::int($input['number']);
        $opens = $this->time->toUtc($input['opens_at']);
        $closes = $this->time->toUtc($input['closes_at']);

        $numberTaken = RegistrationWave::query()->where('academic_year_id', $yearId)->where('number', $number)
            ->when($current instanceof RegistrationWave, static fn ($query) => $query->whereKeyNot($current?->id))
            ->exists();

        if ($numberTaken) {
            $errors->add('number', self::text('wave.numberTaken', ['number' => $number]));
        }

        if ($closes->lte($opens)) {
            $errors->add('closes_at', self::text('wave.closesAfterOpens'));
        } elseif ((bool) ($input['is_active'] ?? $current->is_active ?? true)) {
            $other = $this->overlapping($yearId, $opens, $closes, $current?->id);

            if ($other instanceof RegistrationWave) {
                $errors->add('opens_at', self::text('wave.overlap', ['name' => $other->name]));
            }
        }

        $starts = $this->time->toUtcOrNull($input['reregistration_starts_at'] ?? null);
        $ends = $this->time->toUtcOrNull($input['reregistration_ends_at'] ?? null);

        if ($starts instanceof CarbonImmutable && $ends instanceof CarbonImmutable && $ends->lte($starts)) {
            $errors->add('reregistration_ends_at', self::text('wave.reregistrationOrder'));
        }

        $online = $input['online_quota'] ?? null;

        if ($online !== null && $online !== '') {
            if ($this->mode($input['quota_mode']) !== QuotaMode::OnlineLimit) {
                $errors->add('online_quota', self::text('wave.onlineQuotaOnlyLimit'));
            } elseif (self::intOrNull($input['quota'] ?? null) !== null && self::int($online) > self::int($input['quota'])) {
                $errors->add('online_quota', self::text('wave.onlineQuotaMax'));
            }
        }
    }

    private function mode(mixed $value): QuotaMode
    {
        return $value instanceof QuotaMode ? $value : QuotaMode::from(is_string($value) ? $value : '');
    }

    /** A school-local time (`Y-m-d H:i` / `Y-m-d\TH:i`) or a date-time object. */
    private function timeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! $this->time->isValid($value)) {
                $fail(self::text('wave.time'));
            }
        };
    }
}
