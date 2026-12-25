<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Announcements;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\PublicationLocks;
use App\Modules\Pengumuman\Refusal;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Support\Casts\Translations;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Writes announcements and moves them through draft, approved and published (D-156). Writing needs
 * `pengumuman.kelola`, the steps need `pengumuman.setujui`; the routes check that. A changed announcement that was
 * approved or public is a draft again and hides its results. Refusals are ValidationExceptions (lang `Pengumuman`).
 * Holds no state (Octane).
 */
final readonly class Announcements
{
    public const int TITLE_MAX = 200;

    public const int BODY_MAX = 20000;

    public function __construct(private Publisher $publisher, private AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function create(AcademicYear $year, AnnouncementDraft $draft, int $by): Announcement
    {
        $title = $this->text('title', $draft->title, self::TITLE_MAX);
        $body = $this->text('body', $draft->body, self::BODY_MAX);
        $this->checkWave($year->id, $draft->waveId);

        return DB::connection('tenant')->transaction(static fn (): Announcement => Announcement::query()->create([
            'academic_year_id' => $year->id,
            'wave_id' => $draft->waveId,
            'kind' => $draft->kind,
            'slug' => AnnouncementSlug::for($title['id']),
            'title' => $title,
            'body' => $body,
            'publish_at' => $draft->publishAt,
            'created_by' => $by,
        ]));
    }

    /**
     * @throws ValidationException
     */
    public function update(Announcement $announcement, AnnouncementDraft $draft): AnnouncementChange
    {
        $title = $this->text('title', $draft->title, self::TITLE_MAX);
        $body = $this->text('body', $draft->body, self::BODY_MAX);
        $this->checkWave($announcement->academic_year_id, $draft->waveId);

        return DB::connection('tenant')->transaction(function () use ($announcement, $draft, $title, $body): AnnouncementChange {
            $locked = $this->locked($announcement);

            if ($draft->kind !== $locked->kind && $locked->results()->exists()) {
                Refusal::on('kind', 'kindInUse');
            }

            $publicSince = self::publicSince($locked);

            if (! self::sameText($locked->title, $title)) {
                $locked->title = $title;
                $locked->slug = $publicSince instanceof CarbonInterface ? $locked->slug : AnnouncementSlug::for($title['id'], $locked->id);
            }

            if (! self::sameText($locked->body, $body)) {
                $locked->body = $body;
            }

            if (self::minute($locked->publish_at) !== self::minute($draft->publishAt)) {
                $locked->setAttribute('publish_at', $draft->publishAt);
            }

            $locked->fill(['kind' => $draft->kind, 'wave_id' => $draft->waveId]);

            if (! $locked->isDirty()) {
                return AnnouncementChange::Unchanged;
            }

            $returned = $locked->status !== PublicationStatus::Draft;

            if ($returned) {
                $this->backToDraft($locked, $publicSince);
            }

            $locked->save();

            return $returned ? AnnouncementChange::Returned : AnnouncementChange::Saved;
        });
    }

    /**
     * Only a draft; attached results are free again.
     *
     * @throws ValidationException
     */
    public function delete(Announcement $announcement): void
    {
        DB::connection('tenant')->transaction(function () use ($announcement): void {
            $locked = $this->locked($announcement);

            if ($locked->status !== PublicationStatus::Draft) {
                Refusal::on('announcement', 'onlyDraftDeleted');
            }

            $locked->results()->update(['announcement_id' => null]);
            $locked->delete();
        });
    }

    /**
     * Approves a draft; it is public from `$publishAt` (default the proposed time), at once when that has passed.
     *
     * @throws ValidationException
     */
    public function approve(Announcement $announcement, ?CarbonInterface $publishAt, int $by): Announcement
    {
        return DB::connection('tenant')->transaction(function () use ($announcement, $publishAt, $by): Announcement {
            $locked = $this->locked($announcement);

            if ($locked->status !== PublicationStatus::Draft) {
                Refusal::on('announcement', 'notDraft');
            }

            $this->approveDraft($locked, $publishAt ?? $locked->publish_at ?? Refusal::on('publish_at', 'publishAt'), $by);

            if ($locked->isVisible()) {
                $this->publisher->publish($locked);
            }

            return $locked;
        });
    }

    /**
     * Hides an approved or public announcement, and with it its results.
     *
     * @throws ValidationException
     */
    public function returnToDraft(Announcement $announcement, string $reason): Announcement
    {
        $reason = Refusal::reason($reason);

        return DB::connection('tenant')->transaction(function () use ($announcement, $reason): Announcement {
            $locked = $this->locked($announcement);

            if ($locked->status === PublicationStatus::Draft) {
                Refusal::on('announcement', 'alreadyDraft');
            }

            $before = $locked->status->value;
            $this->backToDraft($locked, self::publicSince($locked));
            $locked->saveQuietly();
            $this->record($locked, AuditEvent::AnnouncementReturned, ['status' => $before], ['status' => $locked->status->value, 'step_reason' => $reason]);

            return $locked;
        });
    }

    /**
     * Public from now on; a draft is approved on the way.
     *
     * @return int how many results applicants can see now because of it
     *
     * @throws ValidationException
     */
    public function publishNow(Announcement $announcement, int $by): int
    {
        return DB::connection('tenant')->transaction(function () use ($announcement, $by): int {
            $locked = $this->locked($announcement);

            if ($locked->status === PublicationStatus::Published) {
                Refusal::on('announcement', 'alreadyPublished');
            }

            if ($locked->status === PublicationStatus::Draft) {
                $this->approveDraft($locked, now(), $by);
            } elseif (! $locked->isVisible()) {
                $locked->publish_at = now();
            }

            return $this->publisher->publish($locked);
        });
    }

    private function approveDraft(Announcement $locked, CarbonInterface $publishAt, int $by): void
    {
        $locked->fill(['status' => PublicationStatus::Approved, 'approved_by' => $by, 'approved_at' => now(), 'publish_at' => $publishAt])->saveQuietly();
        $this->record($locked, AuditEvent::AnnouncementApproved, ['status' => PublicationStatus::Draft->value], [
            'status' => $locked->status->value,
            'publish_at' => $locked->publish_at?->toIso8601String(),
        ]);
    }

    /** Leaves saving to the caller. */
    private function backToDraft(Announcement $locked, ?CarbonInterface $publicSince): void
    {
        $this->publisher->withdraw($locked);
        $locked->fill(['status' => PublicationStatus::Draft, 'approved_by' => null, 'approved_at' => null, 'published_at' => $publicSince]);
    }

    /** When it was first readable; also when the hourly job has not marked it yet. */
    private static function publicSince(Announcement $announcement): ?CarbonInterface
    {
        return $announcement->hasBeenPublic() ? $announcement->published_at ?? $announcement->publish_at : null;
    }

    /**
     * Compared by locale: jsonb gives the keys back in another order.
     *
     * @param  array<string, string|null>  $stored
     * @param  array<string, string|null>  $new
     */
    private static function sameText(array $stored, array $new): bool
    {
        return array_all(Translations::LOCALES, static fn (string $locale): bool => ($stored[$locale] ?? null) === ($new[$locale] ?? null));
    }

    /** The form knows minutes only, so a stored time keeps its seconds while the minute stays the same. */
    private static function minute(?CarbonInterface $time): ?int
    {
        return $time instanceof CarbonInterface ? intdiv($time->getTimestamp(), 60) : null;
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function record(Announcement $announcement, AuditEvent $event, array $old, array $new): void
    {
        $this->audit->school($event, $announcement->getMorphClass(), $announcement->id, $old, $new);
    }

    /**
     * @throws ValidationException
     */
    private function locked(Announcement $announcement): Announcement
    {
        return PublicationLocks::announcement($announcement->id) ?? Refusal::on('announcement', 'announcementGone');
    }

    /**
     * @throws ValidationException
     */
    private function checkWave(int $yearId, ?int $waveId): void
    {
        if ($waveId !== null && ! RegistrationWave::query()->whereKey($waveId)->where('academic_year_id', $yearId)->exists()) {
            Refusal::on('wave_id', 'wave');
        }
    }

    /**
     * Trimmed text by locale; Indonesian is required.
     *
     * @param  array<string, string|null>  $texts
     * @return array{id: string, en?: string|null, ar?: string|null}
     *
     * @throws ValidationException
     */
    private function text(string $field, array $texts, int $max): array
    {
        $clean = [];

        foreach (Translations::LOCALES as $locale) {
            $clean[$locale] = trim($texts[$locale] ?? '');

            if (mb_strlen($clean[$locale]) > $max) {
                Refusal::on($field.'.'.$locale, 'tooLong', ['max' => number_format($max, 0, ',', '.')]);
            }
        }

        if ($clean['id'] === '') {
            Refusal::on($field.'.id', $field === 'title' ? 'titleRequired' : 'bodyRequired');
        }

        return Translations::normalise($clean);
    }
}
