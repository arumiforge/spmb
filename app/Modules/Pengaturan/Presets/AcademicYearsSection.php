<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Presets;

use App\Central\Models\School;
use App\Modules\Pengaturan\Actions\SaveAcademicYear;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Platform\Audit\Contracts\AuditActor;
use Illuminate\Database\Eloquent\Model;

/**
 * Preset section `academic_years` (D-225): `[{code, name, starts_on?, ends_on?, status, is_current}]`, matched by
 * code. Written through SaveAcademicYear. In the default mode an added year does not take "current" from a year the
 * school already has as current (that would change an existing row); with `--overwrite` it does.
 */
final class AcademicYearsSection extends ListSection
{
    public const string KEY = 'academic_years';

    /** Keys of an item, in export order. */
    public const array KEYS = ['code', 'name', 'starts_on', 'ends_on', 'status', 'is_current'];

    public function key(): string
    {
        return self::KEY;
    }

    public function validate(mixed $data): array
    {
        $problems = [];
        $items = self::items($data, self::KEY, $problems);
        $action = resolve(SaveAcademicYear::class);

        foreach ($items as $index => $item) {
            $problems = [...$problems, ...$this->itemProblems(self::KEY.'.'.$index, $item, $action->rules(), $action, self::KEYS, static function (array $item): array {
                $starts = $item['starts_on'] ?? null;
                $ends = $item['ends_on'] ?? null;

                return is_string($starts) && is_string($ends) && $ends <= $starts ? ['ends_on' => self::text('academicYear.endsAfterStarts')] : [];
            })];
        }

        $current = array_keys(array_filter($items, static fn (array $item): bool => ($item['is_current'] ?? false) === true));

        if (count($current) > 1) {
            $problems[] = self::KEY.": only one academic year can be current; found {$current[0]} and {$current[1]}.";
        }

        return [...$problems, ...self::duplicates(self::KEY, $items, 'code', 'code')];
    }

    public function apply(mixed $data, School $school, bool $overwrite, bool $dryRun, ?AuditActor $actor = null): array
    {
        $problems = [];
        $action = resolve(SaveAcademicYear::class);
        $lines = [];

        foreach (self::items($data, self::KEY, $problems) as $index => $item) {
            $code = is_string($item['code'] ?? null) ? $item['code'] : '';
            $current = AcademicYear::query()->where('code', $code)->first();
            $values = self::only($item, self::KEYS);
            $note = '';

            if (! $current instanceof AcademicYear && ! $overwrite && ($values['is_current'] ?? false) === true && AcademicYear::current() instanceof AcademicYear) {
                $values['is_current'] = false;
                $note = ' (not made current: the school already has a current year)';
            }

            $line = $this->write($current, $overwrite, $dryRun, "academic year {$code}{$note}", self::KEY.'.'.$index, static fn (?Model $row): Model => $action->handle(
                $values,
                $row instanceof AcademicYear ? $row : null,
            ));

            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function export(School $school): array
    {
        return array_values(AcademicYear::query()->orderBy('code')->get()->map(static fn (AcademicYear $year): array => [
            'code' => $year->code,
            'name' => $year->name,
            'starts_on' => $year->starts_on?->format('Y-m-d'),
            'ends_on' => $year->ends_on?->format('Y-m-d'),
            'status' => $year->status->value,
            'is_current' => $year->is_current,
        ])->all());
    }
}
