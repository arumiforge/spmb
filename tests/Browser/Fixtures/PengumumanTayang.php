<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Announcements\AnnouncementDraft;
use App\Modules\Pengumuman\Announcements\Announcements;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Models\Announcement;
use RuntimeException;

/**
 * TESTING ONLY: announcements of the school (`--school`) for the announcement and result specs, in one of two ways:
 *
 * - `title` and `staff` (a username): an announcement of results that parents can see right away;
 * - `due` (an id): the publish time of this approved announcement passes. Only the time moves, its status stays
 *   approved and the hourly command does not run, so the page itself must find it.
 *
 * Returns the id, slug and status of the announcement.
 */
final class PengumumanTayang implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        if (! School::current() instanceof School) {
            throw new RuntimeException('pengumuman-tayang runs inside a school (--school).');
        }

        $announcement = is_int($data['due'] ?? null) ? $this->due($data['due']) : $this->results($data);

        return ['id' => $announcement->id, 'slug' => $announcement->slug, 'status' => $announcement->status->value];
    }

    private function due(int $id): Announcement
    {
        $announcement = Announcement::query()->findOrFail($id);
        $announcement->forceFill(['publish_at' => now()->subMinute()])->save();

        return $announcement;
    }

    /** @param  array<string, mixed>  $data */
    private function results(array $data): Announcement
    {
        $year = AcademicYear::current() ?? throw new RuntimeException('The school has no current year.');
        $staff = User::query()->where('username', $data['staff'] ?? null)->firstOrFail()->id;
        $title = is_string($data['title'] ?? null) ? $data['title'] : throw new RuntimeException('pengumuman-tayang needs a title.');
        $announcements = resolve(Announcements::class);
        $announcement = $announcements->create($year, new AnnouncementDraft(
            kind: AnnouncementKind::Result,
            title: ['id' => $title],
            body: ['id' => 'Hasil seleksi sudah bisa dilihat di **Cek Status**.'],
        ), $staff);
        $announcements->publishNow($announcement, $staff);

        return $announcement->refresh();
    }
}
