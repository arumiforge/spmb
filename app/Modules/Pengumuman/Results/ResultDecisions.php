<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengumuman\Announcements\Publisher;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\PublicationLocks;
use App\Modules\Pengumuman\Refusal;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Decides, approves, opens and attaches selection results (D-156, `pengumuman.setujui`). Staff always decide; a
 * selection strategy only suggests. A list with an applicant of another year, cancelled or deleted refuses the whole
 * action; results that a step does not fit are counted and left alone. Every changed applicant gets one audit event.
 * Refusals are ValidationExceptions (lang `Pengumuman`). Holds no state (Octane).
 */
final readonly class ResultDecisions
{
    public const int NOTE_MAX = 255;

    public function __construct(private Publisher $publisher, private AuditLogger $audit) {}

    /**
     * Saves the decision as a draft; an approved or announced result has to be opened first.
     *
     * @param  list<int>  $registrationIds
     * @return array{saved: int, unchanged: int, locked: int}
     *
     * @throws ValidationException
     */
    public function decide(AcademicYear $year, array $registrationIds, Decision $decision, int $by): array
    {
        $note = trim($decision->note ?? '');

        if (mb_strlen($note) > self::NOTE_MAX) {
            Refusal::on('note', 'tooLong', ['max' => (string) self::NOTE_MAX]);
        }

        return DB::connection('tenant')->transaction(function () use ($year, $registrationIds, $decision, $note, $by): array {
            // Shared, so its label, code and "placed" stay as they are until this decision is stored.
            $outcome = ResultOutcome::query()->whereKey($decision->outcomeId)->sharedLock()->first();

            if (! $outcome instanceof ResultOutcome || ! $outcome->is_active) {
                Refusal::on('outcome_id', 'outcome');
            }

            $class = $outcome->is_placed && $decision->classTypeId !== null ? $this->activeClass($decision->classTypeId) : null;
            $registrations = $this->registrations($year, $registrationIds);
            $results = PublicationLocks::results(self::ids($registrations));
            $count = ['saved' => 0, 'unchanged' => 0, 'locked' => 0];

            foreach ($registrations as $registration) {
                $result = $results->get($registration->id) ?? new AdmissionResult(['registration_id' => $registration->id]);

                if ($result->status !== PublicationStatus::Draft) {
                    $count['locked']++;

                    continue;
                }

                $before = $result->exists ? $this->describe($result) : null;
                $result->fill([
                    'outcome_id' => $outcome->id,
                    'class_type_id' => $outcome->is_placed ? ($class->id ?? $registration->class_type_id) : null,
                    'note' => $note === '' ? null : $note,
                ]);

                if (! $result->isDirty(['outcome_id', 'class_type_id', 'note'])) {
                    $count['unchanged']++;

                    continue;
                }

                $result->fill(['decided_by' => $by])->save();
                $this->record($registration, AuditEvent::ResultDecided, $before, $this->describe($result->load(['outcome', 'classType'])));
                $count['saved']++;
            }

            return $count;
        });
    }

    /**
     * Approves drafts. One that is attached to an announcement the public can read is announced at once.
     *
     * @param  list<int>  $registrationIds
     * @return array{approved: int, skipped: int, published: int}
     *
     * @throws ValidationException
     */
    public function approve(AcademicYear $year, array $registrationIds, int $by): array
    {
        return DB::connection('tenant')->transaction(function () use ($year, $registrationIds, $by): array {
            $registrations = $this->registrations($year, $registrationIds);
            $results = PublicationLocks::results(self::ids($registrations))->load('announcement');
            $count = ['approved' => 0, 'skipped' => 0, 'published' => 0];

            foreach ($registrations as $registration) {
                $result = $results->get($registration->id);

                if ($result?->status !== PublicationStatus::Draft) {
                    $count['skipped']++;

                    continue;
                }

                $result->fill(['status' => PublicationStatus::Approved, 'approved_by' => $by, 'approved_at' => now()])->save();
                $this->record($registration, AuditEvent::ResultApproved, null, $this->describe($result));
                $count['approved']++;

                if ($result->announcement?->isVisible() === true) {
                    $this->publisher->markResult($result, $registration, $result->announcement);
                    $count['published']++;
                }
            }

            return $count;
        });
    }

    /**
     * "Buka lagi": back to draft and hidden from the applicant. It stays attached to a public announcement, so it is
     * announced again as soon as it is approved; otherwise it is detached.
     *
     * @return bool whether it stayed attached
     *
     * @throws ValidationException
     */
    public function reopen(AcademicYear $year, int $registrationId, string $reason): bool
    {
        $reason = Refusal::reason($reason);

        return DB::connection('tenant')->transaction(function () use ($year, $registrationId, $reason): bool {
            $registration = $this->registrations($year, [$registrationId])->firstOrFail();
            $result = PublicationLocks::results([$registration->id])->load('announcement')->get($registration->id);

            if ($result === null || $result->status === PublicationStatus::Draft) {
                Refusal::on('result', 'resultIsDraft');
            }

            $stays = $result->announcement?->isVisible() === true;
            $result->fill([
                'status' => PublicationStatus::Draft,
                'approved_by' => null,
                'approved_at' => null,
                'published_at' => null,
                'announcement_id' => $stays ? $result->announcement_id : null,
            ])->save();
            Publisher::mark($registration, ResultStatus::None);
            $this->record($registration, AuditEvent::ResultReopened, null, ['step_reason' => $reason]);

            return $stays;
        });
    }

    /**
     * Attaches approved results to a result announcement; when the public can read it, they are announced at once. A
     * result an applicant can already see is never moved.
     *
     * @param  list<int>  $registrationIds
     * @return array{attached: int, draft: int, none: int, shown: int, published: int}
     *
     * @throws ValidationException
     */
    public function attach(AcademicYear $year, int $announcementId, array $registrationIds): array
    {
        return DB::connection('tenant')->transaction(function () use ($year, $announcementId, $registrationIds): array {
            $announcement = PublicationLocks::announcement($announcementId);

            if ($announcement?->kind !== AnnouncementKind::Result || $announcement->academic_year_id !== $year->id) {
                Refusal::on('announcement_id', 'announcement');
            }

            $registrations = $this->registrations($year, $registrationIds);
            $results = PublicationLocks::results(self::ids($registrations))->load('announcement');
            $count = ['attached' => 0, 'draft' => 0, 'none' => 0, 'shown' => 0, 'published' => 0];

            foreach ($registrations as $registration) {
                $result = $results->get($registration->id);

                if ($result === null) {
                    $count['none']++;

                    continue;
                }

                $skip = match (true) {
                    $result->status === PublicationStatus::Draft => 'draft',
                    $result->status === PublicationStatus::Published, $result->isShown() => 'shown',
                    default => null,
                };

                if ($skip !== null) {
                    $count[$skip]++;

                    continue;
                }

                if ($result->announcement_id !== $announcement->id) {
                    $before = $result->announcement?->title['id'];
                    $result->fill(['announcement_id' => $announcement->id])->save();
                    $this->record($registration, AuditEvent::ResultAttached, $before === null ? null : ['announcement' => $before], ['announcement' => $announcement->title['id']]);
                }

                $count['attached']++;

                if ($announcement->isVisible()) {
                    $this->publisher->markResult($result, $registration, $announcement);
                    $count['published']++;
                }
            }

            return $count;
        });
    }

    /**
     * Locks the chosen registrations; every one must take part in the year.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Registration> by id
     *
     * @throws ValidationException
     */
    private function registrations(AcademicYear $year, array $ids): Collection
    {
        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            Refusal::on('ids', 'nothingChosen');
        }

        $registrations = PublicationLocks::registrations($ids);
        $fits = $registrations->every(static fn (Registration $row): bool => $row->academic_year_id === $year->id
            && $row->deleted_at === null && $row->status !== RegistrationStatus::Cancelled);

        if (! $fits || $registrations->count() !== count($ids)) {
            Refusal::on('ids', 'notInList');
        }

        return $registrations;
    }

    /**
     * @param  Collection<int, Registration>  $registrations
     * @return list<int>
     */
    private static function ids(Collection $registrations): array
    {
        return array_values($registrations->map(static fn (Registration $row): int => $row->id)->all());
    }

    /**
     * @throws ValidationException
     */
    private function activeClass(int $id): ClassType
    {
        $class = ClassType::query()->whereKey($id)->first();

        return $class?->is_active === true ? $class : Refusal::on('class_type_id', 'class');
    }

    /**
     * The result in words for the audit log, so it stays readable when the outcome is renamed.
     *
     * @return array<string, string>
     */
    private function describe(AdmissionResult $result): array
    {
        return array_filter([
            'result_outcome' => $result->outcome->labelIn('id'),
            'result_class' => $result->classType?->name,
            'result_note' => $result->note,
        ], static fn (?string $value): bool => $value !== null);
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function record(Registration $registration, AuditEvent $event, ?array $old, ?array $new): void
    {
        $this->audit->school($event, $registration->getMorphClass(), $registration->id, $old, $new);
    }
}
