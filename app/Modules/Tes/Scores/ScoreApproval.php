<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestSummary;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approves test values, opens them again and keeps the committee's note (`nilai.setujui`; D-123, D-155). All or
 * nothing: one value that cannot be approved or opened refuses the whole action. Every changed result gets a version,
 * every applicant one audit event (`score_approved`, `score_published`, `score_reopened`). A published value can be
 * opened again, which hides it from the applicant at once. Refusals are ValidationExceptions on
 * `results`, `reason` or `recommendation` (lang `Nilai`). Holds no state (Octane).
 */
final readonly class ScoreApproval
{
    public const int REASON_MIN = 5;

    public const int TEXT_MAX = 255;

    public function __construct(private ScoreSummaries $summaries, private AuditLogger $audit) {}

    /**
     * @param  list<int>  $resultIds
     * @return int how many values were approved
     *
     * @throws ValidationException
     */
    public function approve(array $resultIds, int $by): int
    {
        return $this->change($resultIds, $by, null, AuditEvent::ScoreApproved, function (TestResult $result) use ($by): void {
            $replace = ['component' => $result->component->name, 'name' => $result->registration->student->full_name];

            match (true) {
                $result->status !== ResultStatus::Draft => $this->refuse('results', 'notDraft', $replace),
                ! $result->component->is_active => $this->refuse('results', 'inactive', $replace),
                ! $result->hasValue() => $this->refuse('results', 'noValue', $replace),
                default => null,
            };

            $result->fill(['status' => ResultStatus::Approved, 'approved_by' => $by, 'approved_at' => now()]);
        });
    }

    /**
     * "Umumkan nilai": approved values may be shown to the applicant (D-273). They appear on Cek Status only next to a
     * shown result and only when the school's flow says so (StatusScores decides).
     *
     * @param  list<int>  $resultIds
     * @return int how many values were announced
     *
     * @throws ValidationException
     */
    public function publish(array $resultIds, int $by): int
    {
        return $this->change($resultIds, $by, null, AuditEvent::ScorePublished, function (TestResult $result): void {
            $replace = ['component' => $result->component->name, 'name' => $result->registration->student->full_name];

            match (true) {
                $result->status !== ResultStatus::Approved => $this->refuse('results', 'notApproved', $replace),
                ! $result->component->is_active => $this->refuse('results', 'inactivePublish', $replace),
                default => null,
            };

            $result->fill(['status' => ResultStatus::Published, 'published_at' => now()]);
        });
    }

    /**
     * "Buka lagi": back to draft, so the value can be changed and is hidden again.
     *
     * @param  list<int>  $resultIds
     * @return int how many values were opened
     *
     * @throws ValidationException
     */
    public function reopen(array $resultIds, string $reason, int $by): int
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > self::TEXT_MAX) {
            $this->refuse('reason', 'reason', ['min' => (string) self::REASON_MIN, 'max' => (string) self::TEXT_MAX]);
        }

        return $this->change($resultIds, $by, $reason, AuditEvent::ScoreReopened, function (TestResult $result): void {
            if ($result->status === ResultStatus::Draft) {
                $this->refuse('results', 'notReopenable', [
                    'component' => $result->component->name,
                    'name' => $result->registration->student->full_name,
                ]);
            }

            $result->fill(['status' => ResultStatus::Draft, 'approved_by' => null, 'approved_at' => null, 'published_at' => null]);
        });
    }

    /**
     * The committee's own note about an applicant; empty removes it. Never shown to parents.
     *
     * @return bool false when nothing changed
     *
     * @throws ValidationException
     */
    public function recommend(Registration $registration, ?string $text): bool
    {
        $text = trim($text ?? '');
        $note = $text === '' ? null : $text;

        if ($note !== null && mb_strlen($note) > self::TEXT_MAX) {
            $this->refuse('recommendation', 'note', ['max' => (string) self::TEXT_MAX]);
        }

        return DB::connection('tenant')->transaction(function () use ($registration, $note): bool {
            ScoreLocks::shareYear($registration->academic_year_id);
            $locked = ScoreLocks::registrations([$registration->id])->first();

            if (! $locked instanceof Registration || $this->isGone($locked)) {
                $this->refuse('recommendation', 'gone');
            }

            $summary = TestSummary::query()->where('registration_id', $locked->id)->first();
            $before = $summary?->recommendation;

            if ($before === $note) {
                return false;
            }

            if (! $summary instanceof TestSummary) {
                $this->summaries->refresh($locked->academic_year_id, [$locked->id]);
                $summary = TestSummary::query()->where('registration_id', $locked->id)->firstOrFail();
            }

            $summary->fill(['recommendation' => $note])->save();
            $this->audit->school(AuditEvent::Updated, $locked->getMorphClass(), $locked->id, ['recommendation' => $before], ['recommendation' => $note]);

            return true;
        });
    }

    /**
     * Locks the results with their registrations, applies `$apply` to each and writes versions, events and totals.
     *
     * @param  list<int>  $resultIds
     * @param  callable(TestResult): void  $apply  refuses or changes one result
     *
     * @throws ValidationException
     */
    private function change(array $resultIds, int $by, ?string $reason, AuditEvent $event, callable $apply): int
    {
        $ids = array_values(array_unique($resultIds));

        if ($ids === []) {
            $this->refuse('results', 'nothingChosen');
        }

        return DB::connection('tenant')->transaction(function () use ($ids, $by, $reason, $event, $apply): int {
            $registrationIds = $this->registrationIds($ids);
            $registrations = Registration::query()->withTrashed()->whereKey($registrationIds)->get();
            $years = array_values(array_unique($registrations->map(static fn (Registration $row): int => $row->academic_year_id)->all()));
            sort($years);
            array_map(ScoreLocks::shareYear(...), $years);

            $registrations = ScoreLocks::registrations($registrationIds);
            $results = TestResult::query()->with('component')->whereKey($ids)->orderBy('id')->lockForUpdate()->get();

            if ($results->count() !== count($ids)) {
                $this->refuse('results', 'notFound');
            }

            $lines = [];

            foreach ($results as $result) {
                $registration = $registrations->get($result->registration_id);

                if (! $registration instanceof Registration || $this->isGone($registration)) {
                    $this->refuse('results', 'gone');
                }

                $result->setRelation('registration', $registration);
                $apply($result);
                $result->fill(['version' => $result->version + 1])->save();
                TestResultVersion::record($result, $by, $reason);
                $lines[$registration->id][] = ScoreLine::of($result->component, $result);
            }

            $touched = [];

            foreach ($lines as $id => $scores) {
                $registration = $registrations->get($id);

                if ($registration instanceof Registration) {
                    $this->audit->school($event, $registration->getMorphClass(), $id, null, ['scores' => $scores] + ($reason === null ? [] : ['score_reason' => $reason]));
                    $touched[$registration->academic_year_id][] = $id;
                }
            }

            foreach ($touched as $year => $registrationIds) {
                $this->summaries->refresh($year, $registrationIds);
            }

            return $results->count();
        });
    }

    /**
     * @param  list<int>  $resultIds
     * @return list<int>
     */
    private function registrationIds(array $resultIds): array
    {
        $ids = [];

        foreach (TestResult::query()->whereKey($resultIds)->get(['id', 'registration_id']) as $result) {
            $ids[$result->registration_id] = $result->registration_id;
        }

        return array_values($ids);
    }

    private function isGone(Registration $registration): bool
    {
        return $registration->trashed() || $registration->status === RegistrationStatus::Cancelled;
    }

    /**
     * @param  array<string, string>  $replace
     *
     * @throws ValidationException
     */
    private function refuse(string $field, string $key, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => __('Nilai.errors.'.$key, $replace)]);
    }
}
