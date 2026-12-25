<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The applicants of a year that can get a result (not cancelled, not deleted) with their result, announcement and
 * test score joined, for the list, its counts and "all in this filter".
 */
final class ResultQuery
{
    /** The most applicants one action takes at once, so it stays within a request. */
    public const int BULK_MAX = 3000;

    /** The public can read the attached announcement now: the SQL form of Announcement::isVisible(). */
    private const string VISIBLE = "(announcements.id is not null and announcements.deleted_at is null and announcements.status <> 'draft' and announcements.publish_at <= ?)";

    /**
     * @return Builder<Registration> sorted, with only the columns of `registrations`
     */
    public static function for(AcademicYear $year, ResultFilters $filters, bool $scores): Builder
    {
        $query = self::filtered($year, $filters, $scores)->select('registrations.*');
        $direction = str_starts_with($filters->sort, '-') ? 'desc' : 'asc';
        $column = match (ltrim($filters->sort, '-')) {
            'nama' => 'students.name_key',
            'nilai' => 'test_summaries.weighted_total',
            'jumlah' => 'test_summaries.total',
            default => 'registrations.registration_number',
        };

        // Applicants without a score come last in both directions.
        return $query->orderByRaw($column.' '.$direction.' nulls last')->orderBy('registrations.id');
    }

    /**
     * Ids of every applicant in the filter, one more than BULK_MAX at most, so the caller can tell it is too many.
     *
     * @return list<int>
     */
    public static function ids(AcademicYear $year, ResultFilters $filters, bool $scores): array
    {
        $rows = self::filtered($year, $filters, $scores)->select('registrations.id')
            ->orderBy('registrations.id')->limit(self::BULK_MAX + 1)->get();

        return array_values($rows->map(static fn (Registration $row): int => $row->id)->all());
    }

    /**
     * What the list and its buttons say about everyone in the filter.
     *
     * @return array{total: int, none: int, draft: int, approved: int, published: int, attachable: int, draftVisible: int}
     */
    public static function counts(AcademicYear $year, ResultFilters $filters, bool $scores): array
    {
        $now = now();
        $row = (array) self::filtered($year, $filters, $scores)->toBase()->selectRaw(
            "count(*) as total,
            count(*) filter (where admission_results.id is null) as none,
            count(*) filter (where admission_results.status = 'draft') as draft,
            count(*) filter (where admission_results.status = 'approved') as approved,
            count(*) filter (where admission_results.status = 'published') as published,
            count(*) filter (where admission_results.status = 'approved' and not ".self::VISIBLE.") as attachable,
            count(*) filter (where admission_results.status = 'draft' and ".self::VISIBLE.') as "draftVisible"',
            [$now, $now],
        )->first();
        $count = static fn (string $key): int => is_numeric($row[$key] ?? null) ? (int) $row[$key] : 0;

        return [
            'total' => $count('total'),
            'none' => $count('none'),
            'draft' => $count('draft'),
            'approved' => $count('approved'),
            'published' => $count('published'),
            'attachable' => $count('attachable'),
            'draftVisible' => $count('draftVisible'),
        ];
    }

    /**
     * @return Builder<Registration>
     */
    private static function filtered(AcademicYear $year, ResultFilters $filters, bool $scores): Builder
    {
        $query = Registration::query()
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->leftJoin('admission_results', 'admission_results.registration_id', '=', 'registrations.id')
            ->leftJoin('result_outcomes', 'result_outcomes.id', '=', 'admission_results.outcome_id')
            ->leftJoin('announcements', 'announcements.id', '=', 'admission_results.announcement_id')
            ->where('registrations.academic_year_id', $year->id)
            ->where('registrations.status', '!=', RegistrationStatus::Cancelled->value)
            ->whereNull('students.deleted_at');

        if ($scores) {
            $query->leftJoin('test_summaries', 'test_summaries.registration_id', '=', 'registrations.id');
        }

        foreach (['gelombang' => 'registrations.wave_id', 'kelas' => 'registrations.class_type_id', 'pengumuman' => 'admission_results.announcement_id'] as $key => $column) {
            if ($filters->id($key) !== null) {
                $query->where($column, $filters->id($key));
            }
        }

        if ($filters->id('sesi') !== null) {
            $query->whereExists(static fn (QueryBuilder $seat): QueryBuilder => $seat->from('test_assignments')
                ->whereColumn('test_assignments.registration_id', 'registrations.id')
                ->where('test_assignments.session_id', $filters->id('sesi')));
        }

        if (($filters->chosen['pengumuman'] ?? '') === ResultFilters::NOT_ATTACHED) {
            $query->whereNotNull('admission_results.id')->whereNull('admission_results.announcement_id');
        }

        self::result($query, $filters->chosen);
        self::search($query, $filters->search);

        return $query;
    }

    /**
     * @param  Builder<Registration>  $query
     * @param  array<string, string>  $chosen
     */
    private static function result(Builder $query, array $chosen): void
    {
        $outcome = $chosen['hasil'] ?? null;
        $status = $chosen['status'] ?? null;

        if ($outcome === ResultFilters::NO_RESULT || $status === ResultFilters::NO_RESULT) {
            $query->whereNull('admission_results.id');
        }

        if ($outcome !== null && $outcome !== ResultFilters::NO_RESULT) {
            $query->where('result_outcomes.code', $outcome);
        }

        if ($status !== null && $status !== ResultFilters::NO_RESULT) {
            $query->where('admission_results.status', PublicationStatus::from($status)->value);
        }
    }

    /**
     * @param  Builder<Registration>  $query
     */
    private static function search(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $number = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $name = BlindIndex::normalisedName($search);

        $query->where(static function (Builder $where) use ($number, $name): void {
            $where->whereRaw('lower(registrations.registration_number) like ?', [$number]);

            if ($name !== '') {
                $where->orWhere('students.name_key', 'like', '%'.addcslashes($name, '%_\\').'%');
            }
        });
    }
}
