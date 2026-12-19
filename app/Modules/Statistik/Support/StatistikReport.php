<?php

declare(strict_types=1);

namespace App\Modules\Statistik\Support;

use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationFilters;
use App\Modules\Pendaftaran\Staff\Listing\RegistrationQuery;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Referensi\Models\ReferenceSchool;
use App\Modules\Referensi\Models\Region;
use App\Modules\Statistik\Enums\Breakdown;
use Illuminate\Database\Eloquent\Builder;

/**
 * The real counts behind Statistik (D-111, D-152, D-262): registrations of one academic year, read with the same
 * query as Data Pendaftar (RegistrationQuery::base), so deleted registrations and deleted students never count.
 * Counts only: no names of children, no numbers, nothing of the interview (D-126, D-161). The counts here are exact;
 * SmallCounts hides the groups of one or two before anything leaves the server.
 */
final readonly class StatistikReport
{
    /** Group key of registrations without an origin school or a region. */
    private const string NOT_FILLED = '';

    /** Group key of origin schools typed by hand (not in the reference list). */
    private const string TYPED = 'lain';

    /**
     * The summary tiles: every registration of the year, the ones still in process, the verified ones and the
     * cancelled ones, plus the ones sent online by the family.
     *
     * @return array{total: int, active: int, verified: int, cancelled: int, online: int}
     */
    public function tiles(AcademicYear $year): array
    {
        $statuses = $this->grouped($this->query($year, true), 'registrations.status');
        $online = $this->query($year, false)->where('registrations.channel', RegistrationChannel::Public->value)->count();
        $total = array_sum($statuses);
        $cancelled = $statuses[RegistrationStatus::Cancelled->value] ?? 0;

        return [
            'total' => $total,
            'active' => $total - $cancelled,
            'verified' => $statuses[RegistrationStatus::Verified->value] ?? 0,
            'cancelled' => $cancelled,
            'online' => $online,
        ];
    }

    /**
     * The groups of one breakdown with their exact counts. Waves, classes and statuses keep the school's order and
     * show groups with no registration; origin schools and regions list only groups that have one. `other` marks
     * the "typed by hand", "unknown region" and "not filled in" groups.
     *
     * @return list<array{label: string, count: int, other: bool}>
     */
    public function rows(Breakdown $breakdown, AcademicYear $year): array
    {
        $query = $this->query($year, $breakdown->includesCancelled());

        return match ($breakdown) {
            Breakdown::Wave => $this->waves($query, $year),
            Breakdown::ClassType => $this->classes($query),
            Breakdown::Status => $this->statuses($query),
            Breakdown::OriginSchool => $this->originSchools($query),
            Breakdown::Region => $this->regions($query),
        };
    }

    /**
     * Registrations of the year (not deleted, student not deleted), without the cancelled ones unless asked.
     *
     * @return Builder<Registration>
     */
    private function query(AcademicYear $year, bool $withCancelled): Builder
    {
        $query = RegistrationQuery::base(new RegistrationFilters(yearId: $year->id))->reorder();

        if (! $withCancelled) {
            $query->where('registrations.status', '!=', RegistrationStatus::Cancelled->value);
        }

        return $query;
    }

    /**
     * @param  Builder<Registration>  $query
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function waves(Builder $query, AcademicYear $year): array
    {
        $counts = $this->grouped($query, 'registrations.wave_id');

        return array_values(RegistrationWave::query()->withTrashed()->where('academic_year_id', $year->id)->ordered()->get()
            ->filter(static fn (RegistrationWave $wave): bool => ! $wave->trashed() || isset($counts[(string) $wave->id]))
            ->map(static fn (RegistrationWave $wave): array => [
                'label' => $wave->name,
                'count' => $counts[(string) $wave->id] ?? 0,
                'other' => false,
            ])->all());
    }

    /**
     * @param  Builder<Registration>  $query
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function classes(Builder $query): array
    {
        $counts = $this->grouped($query, 'registrations.class_type_id');

        return array_values(ClassType::query()->withTrashed()->ordered()->get()
            ->filter(static fn (ClassType $class): bool => ($class->is_active && ! $class->trashed()) || isset($counts[(string) $class->id]))
            ->map(static fn (ClassType $class): array => [
                'label' => $class->name,
                'count' => $counts[(string) $class->id] ?? 0,
                'other' => false,
            ])->all());
    }

    /**
     * @param  Builder<Registration>  $query
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function statuses(Builder $query): array
    {
        $counts = $this->grouped($query, 'registrations.status');

        return array_map(static fn (RegistrationStatus $status): array => [
            'label' => $status->label(),
            'count' => $counts[$status->value] ?? 0,
            'other' => false,
        ], RegistrationStatus::cases());
    }

    /**
     * Schools of the reference list by name; names typed by hand together as "Sekolah lain"; empty as "Belum diisi".
     *
     * @param  Builder<Registration>  $query
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function originSchools(Builder $query): array
    {
        $counts = $this->grouped(
            $query,
            "coalesce(registrations.origin_school_reference_id::text, case when coalesce(trim(registrations.origin_school_name), '') = '' then '"
            .self::NOT_FILLED."' else '".self::TYPED."' end)",
        );
        $ids = array_values(array_filter(array_map(static fn (int|string $key): string => (string) $key, array_keys($counts)), ctype_digit(...)));
        $names = $ids === [] ? [] : ReferenceSchool::query()->whereIn('id', $ids)->pluck('name', 'id')->all();
        $rows = [];
        $typed = $counts[self::TYPED] ?? 0;

        foreach ($counts as $key => $count) {
            if (! ctype_digit((string) $key)) {
                continue;
            }

            $name = $names[(int) $key] ?? null;

            if (! is_string($name)) {
                // A reference row that is gone counts as a school typed by hand.
                $typed += $count;

                continue;
            }

            $rows[] = ['label' => $name, 'count' => $count, 'other' => false];
        }

        return $this->withOthers($rows, [
            [(string) __('Statistik.otherSchool'), $typed],
            [(string) __('Statistik.notFilled'), $counts[self::NOT_FILLED] ?? 0],
        ]);
    }

    /**
     * Regencies and cities of the applicant's home address, named from the national region list.
     *
     * @param  Builder<Registration>  $query
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function regions(Builder $query): array
    {
        $counts = $this->grouped($query, "coalesce(students.regency_code, '".self::NOT_FILLED."')");
        $codes = array_values(array_filter(
            array_map(static fn (int|string $code): string => (string) $code, array_keys($counts)),
            static fn (string $code): bool => $code !== self::NOT_FILLED,
        ));
        $names = $codes === [] ? [] : Region::query()->whereIn('code', $codes)->pluck('name', 'code')->all();
        $rows = [];
        $unknown = 0;

        foreach ($counts as $code => $count) {
            $code = (string) $code;

            if ($code === self::NOT_FILLED) {
                continue;
            }

            $name = $names[$code] ?? null;

            if (! is_string($name)) {
                $unknown += $count;

                continue;
            }

            $rows[] = ['label' => $name, 'count' => $count, 'other' => false];
        }

        return $this->withOthers($rows, [
            [(string) __('Statistik.otherRegion'), $unknown],
            [(string) __('Statistik.notFilled'), $counts[self::NOT_FILLED] ?? 0],
        ]);
    }

    /**
     * @param  list<array{label: string, count: int, other: bool}>  $rows
     * @param  list<array{0: string, 1: int}>  $others  label and count, added at the end when not zero
     * @return list<array{label: string, count: int, other: bool}>
     */
    private function withOthers(array $rows, array $others): array
    {
        foreach ($others as [$label, $count]) {
            if ($count > 0) {
                $rows[] = ['label' => $label, 'count' => $count, 'other' => true];
            }
        }

        return $rows;
    }

    /**
     * Counts per value of one SQL expression over the registrations (null values under the empty key).
     *
     * @param  Builder<Registration>  $query
     * @param  literal-string  $expression
     * @return array<string, int>
     */
    private function grouped(Builder $query, string $expression): array
    {
        $counts = [];

        foreach ((clone $query)
            ->select([])
            ->selectRaw($expression.' as grouped_value, count(*) as aggregate')
            ->groupByRaw('1')
            ->toBase()
            ->get() as $row) {
            /** @var object{grouped_value: int|string|null, aggregate: int|string} $row */
            $key = (string) ($row->grouped_value ?? self::NOT_FILLED);
            $counts[$key] = ($counts[$key] ?? 0) + (int) $row->aggregate;
        }

        return $counts;
    }
}
