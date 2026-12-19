<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Reads what automatic scheduling works on, for the current school (D-059, D-060, D-151):
 *  - applicants of the year (and wave) whose status is in `tes.eligible_statuses`, never cancelled or deleted, with
 *    no test seat yet, and with complete documents only when `tes.require_complete_documents` is on;
 *  - active sessions of the year from the start date (never before today), not on a test holiday, for the wave or
 *    for every wave, with their free seats.
 */
final readonly class AllocationSource
{
    public function __construct(
        private SchoolSettings $settings,
        private SchoolTime $time,
    ) {}

    /**
     * @return list<RegistrationWave>
     */
    public function waves(int $academicYearId, ?int $waveId = null): array
    {
        return array_values(RegistrationWave::query()
            ->where('academic_year_id', $academicYearId)
            ->when($waveId !== null, static fn (Builder $query) => $query->whereKey($waveId))
            ->orderBy('number')
            ->orderBy('id')
            ->get()
            ->all());
    }

    /**
     * @return list<Candidate>
     */
    public function candidates(int $academicYearId, ?int $waveId = null): array
    {
        $statuses = array_values(array_filter(
            array_map(static fn (mixed $status): ?RegistrationStatus => is_string($status) ? RegistrationStatus::tryFrom($status) : null, (array) $this->settings->get('tes.eligible_statuses')),
            static fn (?RegistrationStatus $status): bool => $status instanceof RegistrationStatus && $status !== RegistrationStatus::Cancelled,
        ));

        if ($statuses === []) {
            return [];
        }

        $numbers = [];

        foreach (RegistrationWave::query()->where('academic_year_id', $academicYearId)->get(['id', 'number']) as $wave) {
            $numbers[$wave->id] = $wave->number;
        }

        return array_values(Registration::query()
            ->where('academic_year_id', $academicYearId)
            ->when($waveId !== null, static fn (Builder $query) => $query->where('wave_id', $waveId))
            ->whereIn('status', array_map(static fn (RegistrationStatus $status): string => $status->value, $statuses))
            ->when((bool) $this->settings->get('tes.require_complete_documents'), static fn (Builder $query) => $query->where('document_status', DocumentProgress::Complete->value))
            ->whereNotExists(static fn (QueryBuilder $query) => $query->selectRaw('1')
                ->from(new TestAssignment()->getTable())
                ->whereColumn('registration_id', 'registrations.id'))
            ->get(['id', 'wave_id', 'registered_at'])
            ->map(static fn (Registration $registration): Candidate => new Candidate(
                $registration->id,
                $registration->wave_id,
                $numbers[(int) $registration->wave_id] ?? PHP_INT_MAX,
                $registration->registered_at->utc()->format('Y-m-d H:i:s.u'),
            ))
            ->all());
    }

    /**
     * @return list<OpenSession>
     */
    public function sessions(int $academicYearId, ?int $waveId, string $fromDate): array
    {
        $now = CarbonImmutable::now($this->time->zone());
        $today = $now->toDateString();
        $from = max($fromDate, $today);
        $holidays = TestHoliday::query()->whereDate('date', '>=', $from)->get()
            ->map(static fn (TestHoliday $holiday): string => $holiday->date->toDateString())
            ->all();

        return array_values(TestSession::query()
            ->active()
            ->where('academic_year_id', $academicYearId)
            ->whereDate('test_date', '>=', $from)
            ->when($waveId !== null, static fn (Builder $query) => $query->where(static fn (Builder $inner) => $inner->whereNull('wave_id')->orWhere('wave_id', $waveId)))
            ->withCount('assignments')
            ->ordered()
            ->get()
            ->reject(static fn (TestSession $session): bool => in_array($session->test_date->toDateString(), $holidays, true)
                || ($session->test_date->toDateString() === $today && (string) $session->starts_at <= $now->format('H:i')))
            ->map(static fn (TestSession $session): OpenSession => new OpenSession(
                $session->id,
                $session->wave_id,
                $session->test_date->toDateString(),
                (string) $session->starts_at,
                $session->freeSeats(),
            ))
            ->all());
    }
}
