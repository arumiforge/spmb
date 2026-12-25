<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Announcements;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\PublicationLocks;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Marks what became public: the announcement, its approved results and `registrations.result_status` (D-156). Marking
 * never decides visibility (Announcement::visible() does), so an announcement can be read before the hourly job ran.
 * Everything but publishDue() runs inside the caller's transaction on a locked announcement.
 */
final readonly class Publisher
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * The hourly job: announcements whose time has passed, and approved results of public ones that are not marked yet.
     *
     * @return array{announcements: int, results: int}
     */
    public function publishDue(): array
    {
        $done = ['announcements' => 0, 'results' => 0];
        $ids = Announcement::query()->visible()
            ->where(static fn (Builder $query): Builder => $query
                ->where('status', PublicationStatus::Approved)
                ->orWhereHas('results', self::waiting(...)))
            ->orderBy('id')->get(['id'])->map(static fn (Announcement $row): int => $row->id)->all();

        foreach ($ids as $id) {
            DB::connection('tenant')->transaction(function () use ($id, &$done): void {
                $announcement = PublicationLocks::announcement($id);

                if ($announcement?->isVisible() !== true) {
                    return;
                }

                $done['announcements'] += $announcement->status === PublicationStatus::Approved ? 1 : 0;
                $done['results'] += $this->publish($announcement);
            });
        }

        return $done;
    }

    /**
     * @return int how many results were marked
     */
    public function publish(Announcement $announcement): int
    {
        if ($announcement->status !== PublicationStatus::Published) {
            $announcement->fill(['status' => PublicationStatus::Published, 'published_at' => $announcement->published_at ?? $announcement->publish_at])->saveQuietly();
            $this->audit->school(AuditEvent::AnnouncementPublished, $announcement->getMorphClass(), $announcement->id,
                ['status' => PublicationStatus::Approved->value], ['status' => PublicationStatus::Published->value]);
        }

        $ids = $this->registrationIds(AdmissionResult::query()->where('announcement_id', $announcement->id)->tap(self::waiting(...)));
        $registrations = PublicationLocks::registrations($ids);
        $marked = 0;

        foreach (PublicationLocks::results($ids) as $result) {
            $registration = $registrations->get($result->registration_id);

            if ($registration instanceof Registration && $result->announcement_id === $announcement->id && $result->status === PublicationStatus::Approved) {
                $this->markResult($result, $registration, $announcement);
                $marked++;
            }
        }

        return $marked;
    }

    /** One approved result of a public announcement; the registration is locked. */
    public function markResult(AdmissionResult $result, Registration $registration, Announcement $announcement): void
    {
        $result->fill(['status' => PublicationStatus::Published, 'published_at' => now(), 'announcement_id' => $announcement->id])->save();
        self::mark($registration, ResultStatus::Published);
        $this->audit->school(AuditEvent::ResultPublished, $registration->getMorphClass(), $registration->id, null, ['announcement' => $announcement->title['id']]);
    }

    /** Before an announcement goes back to draft: its results are approved again, still attached, and no longer shown. */
    public function withdraw(Announcement $announcement): void
    {
        $ids = $this->registrationIds(AdmissionResult::query()->where('announcement_id', $announcement->id));
        $registrations = PublicationLocks::registrations($ids);

        foreach (PublicationLocks::results($ids) as $result) {
            $registration = $registrations->get($result->registration_id);

            if ($registration instanceof Registration && $result->announcement_id === $announcement->id && $result->status === PublicationStatus::Published) {
                $result->fill(['status' => PublicationStatus::Approved, 'published_at' => null])->save();
                self::mark($registration, ResultStatus::None);
                $this->audit->school(AuditEvent::Updated, $registration->getMorphClass(), $registration->id,
                    ['result_status' => ResultStatus::Published->value], ['result_status' => ResultStatus::None->value]);
            }
        }
    }

    /** Quietly: the result's own event already tells it in the audit log. */
    public static function mark(Registration $registration, ResultStatus $status): void
    {
        $registration->fill(['result_status' => $status])->saveQuietly();
    }

    /**
     * Approved results of applicants who still take part.
     *
     * @param  Builder<AdmissionResult>  $query
     */
    private static function waiting(Builder $query): void
    {
        $query->where('status', PublicationStatus::Approved)
            ->whereHas('registration', static fn (Builder $registration): Builder => $registration->where('status', '!=', RegistrationStatus::Cancelled));
    }

    /**
     * @param  Builder<AdmissionResult>  $query
     * @return list<int>
     */
    private function registrationIds(Builder $query): array
    {
        return array_values($query->orderBy('registration_id')->get(['registration_id'])->map(static fn (AdmissionResult $row): int => $row->registration_id)->all());
    }
}
