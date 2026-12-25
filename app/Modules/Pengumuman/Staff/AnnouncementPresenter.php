<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Staff;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Pengumuman\Support\AnnouncementText;
use App\Modules\Situs\Support\WaveSchedule;
use App\Platform\Audit\Models\AuditLog;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

/** Announcements as the staff pages show them: state, times in the school's time zone, preview, counts and steps. */
final readonly class AnnouncementPresenter
{
    public const string DRAFT = 'draft';

    public const string SCHEDULED = 'scheduled';

    public const string LIVE = 'live';

    /** Most steps the detail page lists, newest first; the Riwayat page has them all. */
    private const int STEPS = 20;

    /** Staff route of the results page (R17), linked from result announcements. */
    private const string RESULTS_ROUTE = 'hasil-seleksi';

    public function __construct(private SchoolTime $time) {}

    /** What a visitor of the website sees now, whether or not the hourly job marked it. */
    public static function state(Announcement $announcement): string
    {
        return match (true) {
            $announcement->status === PublicationStatus::Draft => self::DRAFT,
            $announcement->isVisible() => self::LIVE,
            default => self::SCHEDULED,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function row(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title['id'] ?? '',
            'kind' => $announcement->kind->value,
            'wave' => $announcement->wave?->name,
            'state' => self::state($announcement),
            'publishWhen' => $this->when($announcement->publish_at),
            'publicUrl' => $this->publicUrl($announcement),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Announcement $announcement): array
    {
        return [
            ...$this->row($announcement),
            'slug' => $announcement->slug,
            'versions' => $this->versions($announcement),
            'writer' => $this->userName($announcement->created_by),
            'approver' => $this->userName($announcement->approved_by),
            'updated' => $this->when($announcement->updated_at),
            'results' => $announcement->kind === AnnouncementKind::Result ? $this->results($announcement) : null,
            'steps' => $this->steps($announcement),
        ];
    }

    /** "12 Januari 2027, 08.00 WIB" in the school's time zone. */
    public function when(?CarbonInterface $instant): ?string
    {
        if (! $instant instanceof CarbonInterface) {
            return null;
        }

        $local = CarbonImmutable::instance($instant)->setTimezone($this->time->zone())->settings(['locale' => 'id']);

        return $local->translatedFormat('j F Y, H.i').' '.$this->zone();
    }

    /** "WIB", "WITA" or "WIT". */
    public function zone(): string
    {
        return WaveSchedule::ZONE_NAMES[$this->time->zone()] ?? $this->time->zone();
    }

    /** The website page, only while the public can open it. */
    public function publicUrl(Announcement $announcement): ?string
    {
        $name = PublicRoute::name(PengumumanServiceProvider::PUBLIC_DETAIL, Locales::DEFAULT);

        return $announcement->isVisible() && Route::has($name)
            ? route($name, ['slug' => $announcement->slug], absolute: false)
            : null;
    }

    public function resultsUrl(): ?string
    {
        return Route::has(self::RESULTS_ROUTE) ? route(self::RESULTS_ROUTE, absolute: false) : null;
    }

    /**
     * The text in each language of the school; a missing translation shows the Indonesian text, as the website does.
     *
     * @return list<array{locale: string, dir: string, translated: bool, title: string, html: string}>
     */
    private function versions(Announcement $announcement): array
    {
        return array_map(static function (string $locale) use ($announcement): array {
            $title = trim($announcement->title[$locale] ?? '');
            $body = trim($announcement->body[$locale] ?? '');

            return [
                'locale' => $locale,
                'dir' => Locales::dir($locale),
                'translated' => $title !== '' && $body !== '',
                'title' => $title !== '' ? $title : ($announcement->title['id'] ?? ''),
                'html' => AnnouncementText::html($body !== '' ? $body : ($announcement->body['id'] ?? '')),
            ];
        }, Locales::enabled());
    }

    /**
     * Results attached to a result announcement. `ready` are approved and shown once the announcement is public,
     * `shown` are published; a cancelled registration never counts.
     *
     * @return array{total: int, ready: int, shown: int}
     */
    private function results(Announcement $announcement): array
    {
        $count = static fn (?PublicationStatus $status): int => $announcement->results()
            ->when($status, static fn (Builder $query): Builder => $query->where('status', $status))
            ->whereHas('registration', static fn (Builder $registration): Builder => $registration->where('status', '!=', RegistrationStatus::Cancelled))
            ->count();

        return ['total' => $count(null), 'ready' => $count(PublicationStatus::Approved), 'shown' => $count(PublicationStatus::Published)];
    }

    /**
     * The audit log of this announcement: what happened, who did it, when, and the reason of a step back.
     *
     * @return list<array{id: int, label: string, actor: string|null, when: string|null, reason: string|null}>
     */
    private function steps(Announcement $announcement): array
    {
        $logs = AuditLog::query()
            ->where('auditable_type', $announcement->getMorphClass())
            ->where('auditable_id', (string) $announcement->id)
            ->latest('id')
            ->limit(self::STEPS)
            ->get();

        return array_values($logs->map(function (AuditLog $log): array {
            $reason = $log->new_values['step_reason'] ?? null;
            $label = trans('Riwayat.events.'.$log->event->value);

            return [
                'id' => $log->id,
                'label' => is_string($label) ? $label : $log->event->value,
                'actor' => $log->actor_name,
                'when' => $this->when($log->created_at),
                'reason' => is_string($reason) ? $reason : null,
            ];
        })->all());
    }

    private function userName(?int $id): ?string
    {
        return $id === null ? null : User::query()->find($id, ['id', 'name'])?->name;
    }
}
