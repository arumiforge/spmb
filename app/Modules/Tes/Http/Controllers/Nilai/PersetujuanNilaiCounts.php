<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\Nilai;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestAssignment;
use Illuminate\Database\Query\Builder;

/**
 * Per session of one academic year: how many applicants came and how many values wait, are approved or are published.
 * Values belong to the session where the applicant has a seat now. Cancelled and deleted registrations, emptied values
 * and components that are switched off do not count.
 *
 * @phpstan-type Counts array{came: int, draft: int, approved: int, published: int}
 */
final class PersetujuanNilaiCounts
{
    private const array NONE = ['came' => 0, 'draft' => 0, 'approved' => 0, 'published' => 0];

    /**
     * @return array<int, Counts> by session id; only sessions with somebody who came or with values
     */
    public function ofYear(int $academicYearId): array
    {
        $counts = [];
        $came = $this->seats($academicYearId)
            ->whereIn('test_assignments.status', [AssignmentStatus::Present->value, AssignmentStatus::Finished->value])
            ->groupBy('test_assignments.session_id')
            ->selectRaw('test_assignments.session_id, count(*) as total')
            ->get();

        foreach ($came as $row) {
            /** @var object{session_id: int, total: int} $row */
            $counts[$row->session_id] = ['came' => $row->total] + self::NONE;
        }

        $values = $this->seats($academicYearId)
            ->join('test_results', 'test_results.registration_id', '=', 'registrations.id')
            ->join('test_components', 'test_components.id', '=', 'test_results.component_id')
            ->where('test_components.is_active', true)
            ->where(static function (Builder $value): void {
                $value->whereNotNull('test_results.score')->orWhereNotNull('test_results.grade');
            })
            ->groupBy('test_assignments.session_id', 'test_results.status')
            ->selectRaw('test_assignments.session_id, test_results.status, count(*) as total')
            ->get();

        foreach ($values as $row) {
            /** @var object{session_id: int, status: string, total: int} $row */
            $counts[$row->session_id] ??= self::NONE;
            $counts[$row->session_id][ResultStatus::from($row->status)->value] = $row->total;
        }

        return $counts;
    }

    private function seats(int $academicYearId): Builder
    {
        return TestAssignment::query()->toBase()
            ->join('registrations', 'registrations.id', '=', 'test_assignments.registration_id')
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->where('registrations.academic_year_id', $academicYearId)
            ->where('registrations.status', '<>', RegistrationStatus::Cancelled->value)
            ->whereNull('registrations.deleted_at')
            ->whereNull('students.deleted_at');
    }
}
