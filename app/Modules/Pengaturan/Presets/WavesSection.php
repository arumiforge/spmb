<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\SaveRegistrationWave;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Presets\Exceptions\InvalidPreset;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Preset section `waves` (D-225): `{"<academic year code>": [{number, name, name_en?, name_ar?, opens_at, closes_at,
 * quota?, quota_mode, online_quota?, announcement_at?, reregistration_starts_at?, reregistration_ends_at?,
 * test_schedule_pending?, description?, description_en?, description_ar?, is_active}]}`. Times are school-local
 * `Y-m-d H:i` (the school's `school.timezone`, which the preset's settings set first). Matched by year code and wave
 * number. The academic year must be in the preset's `academic_years` (applied just before) or already in the
 * school; a dry run cannot see years the same preset would add, so there it reports the waves as to be added.
 * Written through SaveRegistrationWave (overlap and quota rules included).
 */
final class WavesSection extends ListSection
{
    public const string KEY = 'waves';

    /** Keys of an item, in export order. */
    public const array KEYS = [
        'number', 'name', 'name_en', 'name_ar', 'opens_at', 'closes_at', 'quota', 'quota_mode', 'online_quota',
        'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at', 'test_schedule_pending',
        'description', 'description_en', 'description_ar', 'is_active',
    ];

    /** Time fields of an item. */
    private const array TIMES = ['opens_at', 'closes_at', 'announcement_at', 'reregistration_starts_at', 'reregistration_ends_at'];

    private const string YEAR_FORMAT = '/\A(\d{4})\/(\d{4})\z/';

    public function key(): string
    {
        return self::KEY;
    }

    public function validate(mixed $data): array
    {
        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            return [self::KEY.': must be a JSON object of academic year code to a list of waves.'];
        }

        $problems = [];
        $action = resolve(SaveRegistrationWave::class);
        $rules = $action->rules();
        unset($rules['academic_year_id']);

        foreach (self::TIMES as $field) {
            $rules[$field] = [$field === 'opens_at' || $field === 'closes_at' ? 'required' : 'nullable', $this->timeRule()];
        }

        foreach ($data as $year => $waves) {
            $year = (string) $year;
            $path = self::KEY.'.'.$year;

            if (preg_match(self::YEAR_FORMAT, $year, $match) !== 1 || (int) $match[2] !== (int) $match[1] + 1) {
                $problems[] = "{$path}: the academic year code must look like 2027/2028.";
            }

            $items = self::items($waves, $path, $problems);

            foreach ($items as $index => $item) {
                $problems = [...$problems, ...$this->itemProblems("{$path}.{$index}", $item, $rules, $action, self::KEYS, $this->acrossFields(...))];
            }

            $problems = [...$problems, ...self::duplicates($path, $items, 'number', 'wave number'), ...$this->overlaps($path, $items)];
        }

        return $problems;
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $problems = [];
        $action = resolve(SaveRegistrationWave::class);
        $lines = [];

        foreach (is_array($data) ? $data : [] as $code => $waves) {
            $code = (string) $code;
            $path = self::KEY.'.'.$code;
            $year = AcademicYear::query()->where('code', $code)->first();

            if (! $year instanceof AcademicYear && ! $dryRun) {
                throw new InvalidPreset("Preset section [waves], key [{$path}]: academic year [{$code}] is neither in the preset's academic_years nor in the school.");
            }

            foreach (self::items($waves, $path, $problems) as $index => $item) {
                $number = is_numeric($item['number'] ?? null) ? (int) $item['number'] : 0;
                $current = $year instanceof AcademicYear
                    ? RegistrationWave::query()->where('academic_year_id', $year->id)->where('number', $number)->first()
                    : null;
                $values = [...self::only($item, self::KEYS), 'academic_year_id' => $year?->id];

                $line = $this->write($current, $overwrite, $dryRun, "wave {$number} of {$code}", "{$path}.{$index}", static fn (?Model $row): Model => $action->handle(
                    $values,
                    $row instanceof RegistrationWave ? $row : null,
                ));

                if ($line !== null) {
                    $lines[] = $line;
                }
            }
        }

        return $lines;
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function export(School $school): array
    {
        $time = resolve(SchoolTime::class);
        $local = static fn (?CarbonInterface $instant): ?string => $time->local($instant, SchoolTime::TEXT_FORMAT);
        $waves = [];

        $years = AcademicYear::query()->orderBy('code')->with(['waves' => static fn ($query) => $query->orderBy('number')])->get();

        foreach ($years as $year) {
            foreach ($year->waves as $wave) {
                $waves[$year->code][] = [
                    'number' => $wave->number,
                    'name' => $wave->name,
                    'name_en' => $wave->name_en,
                    'name_ar' => $wave->name_ar,
                    'opens_at' => $local($wave->opens_at),
                    'closes_at' => $local($wave->closes_at),
                    'quota' => $wave->quota,
                    'quota_mode' => $wave->quota_mode->value,
                    'online_quota' => $wave->online_quota,
                    'announcement_at' => $local($wave->announcement_at),
                    'reregistration_starts_at' => $local($wave->reregistration_starts_at),
                    'reregistration_ends_at' => $local($wave->reregistration_ends_at),
                    'test_schedule_pending' => $wave->test_schedule_pending,
                    'description' => $wave->description,
                    'description_en' => $wave->description_en,
                    'description_ar' => $wave->description_ar,
                    'is_active' => $wave->is_active,
                ];
            }
        }

        return $waves;
    }

    /**
     * The checks SaveRegistrationWave makes across fields, without the database: closing after opening,
     * re-registration in order, the online quota only with `online_limit` and not above the quota.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string>
     */
    private function acrossFields(array $item): array
    {
        $problems = [];

        if (is_string($item['closes_at'] ?? null) && is_string($item['opens_at'] ?? null) && $item['closes_at'] <= $item['opens_at']) {
            $problems['closes_at'] = self::text('wave.closesAfterOpens');
        }

        $starts = $item['reregistration_starts_at'] ?? null;
        $ends = $item['reregistration_ends_at'] ?? null;

        if (is_string($starts) && is_string($ends) && $ends <= $starts) {
            $problems['reregistration_ends_at'] = self::text('wave.reregistrationOrder');
        }

        $online = $item['online_quota'] ?? null;

        if ($online !== null && $online !== '') {
            if (($item['quota_mode'] ?? null) !== QuotaMode::OnlineLimit->value) {
                $problems['online_quota'] = self::text('wave.onlineQuotaOnlyLimit');
            } elseif (is_numeric($item['quota'] ?? null) && is_numeric($online) && (int) $online > (int) $item['quota']) {
                $problems['online_quota'] = self::text('wave.onlineQuotaMax');
            }
        }

        return $problems;
    }

    /**
     * Active waves of one year whose times overlap (both ends included), as SaveRegistrationWave refuses them.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<string>
     */
    private function overlaps(string $path, array $items): array
    {
        $active = array_filter($items, static fn (array $item): bool => ($item['is_active'] ?? true) !== false
            && is_string($item['opens_at'] ?? null) && is_string($item['closes_at'] ?? null));
        $problems = [];

        foreach ($active as $index => $item) {
            foreach ($active as $other => $wave) {
                if ($other < $index && $item['opens_at'] <= $wave['closes_at'] && $item['closes_at'] >= $wave['opens_at']) {
                    $problems[] = "{$path}.{$index}.opens_at: the times overlap with {$path}.{$other}.";
                }
            }
        }

        return $problems;
    }

    /**
     * A school-local `Y-m-d H:i` time that exists. The zones of SettingsCatalogue::TIMEZONES have no daylight saving,
     * so whether a time exists does not depend on the school's zone and no setting is read.
     */
    private function timeRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            $parsed = is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}\z/', $value) === 1
                ? CarbonImmutable::createFromFormat('!Y-m-d H:i', $value, 'UTC')
                : null;

            if (! $parsed instanceof CarbonImmutable || $parsed->format(SchoolTime::TEXT_FORMAT) !== $value) {
                $fail(self::text('wave.time'));
            }
        };
    }
}
