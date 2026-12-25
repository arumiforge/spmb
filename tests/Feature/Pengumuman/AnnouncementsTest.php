<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\ResultStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengumuman\Announcements\AnnouncementChange;
use App\Modules\Pengumuman\Announcements\AnnouncementDraft;
use App\Modules\Pengumuman\Announcements\Announcements;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Audit\AuditEvent;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/*
 * Announcements from draft to public and back (R17, D-124, D-156): one rule for "the public can read it", fixed
 * addresses, and results that follow their announcement.
 */

beforeEach(function (): void {
    school('a');
    Results::outcomes();
    resolve(ModuleManager::class)->enable('pengumuman');
    $this->by = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
    $this->service = resolve(Announcements::class);
});

function draft(string $title = 'Jadwal Daftar Ulang', AnnouncementKind $kind = AnnouncementKind::General, ?CarbonInterface $at = null, ?int $wave = null, string $body = 'Isi contoh.'): AnnouncementDraft
{
    return new AnnouncementDraft($kind, ['id' => $title, 'en' => ' ', 'ar' => null], ['id' => $body], $wave, $at);
}

/** @return list<int> */
function readable(): array
{
    return array_values(Announcement::query()->visible()->orderBy('id')->pluck('id')->all());
}

it('writes a draft nobody can read, with its own address', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $first = $this->service->create($year, draft(), $this->by);
    $second = $this->service->create($year, draft(), $this->by);

    expect($first->refresh()->only(['slug', 'status', 'created_by']))->toBe(['slug' => 'jadwal-daftar-ulang', 'status' => PublicationStatus::Draft, 'created_by' => $this->by])
        ->and($first->title['id'])->toBe('Jadwal Daftar Ulang')
        ->and($second->slug)->not->toBe($first->slug)
        ->and(readable())->toBe([])
        ->and(Results::events($first))->toBe([AuditEvent::Created]);
});

it('refuses an empty Indonesian text, a text that is too long and a wave of another year', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $other = RegistrationWave::factory()->create();

    expect(Results::errors(fn () => $this->service->create($year, draft(' '), $this->by)))->toBe(['title.id' => trans('Pengumuman.errors.titleRequired')])
        ->and(Results::errors(fn () => $this->service->create($year, draft(body: ''), $this->by)))->toBe(['body.id' => trans('Pengumuman.errors.bodyRequired')])
        ->and(Results::errors(fn () => $this->service->create($year, draft(str_repeat('a', 201)), $this->by)))->toBe(['title.id' => trans('Pengumuman.errors.tooLong', ['max' => '200'])])
        ->and(Results::errors(fn () => $this->service->create($year, draft(wave: $other->id), $this->by)))->toBe(['wave_id' => trans('Pengumuman.errors.wave')])
        ->and(Announcement::query()->count())->toBe(0);
});

it('is public from its publish time on, whether or not the hourly job ran', function (): void {
    $announcement = $this->service->create(AcademicYear::factory()->current()->create(), draft(), $this->by);

    expect(Results::errors(fn () => $this->service->approve($announcement, null, $this->by)))->toBe(['publish_at' => trans('Pengumuman.errors.publishAt')]);

    $this->service->approve($announcement, now()->addHours(2), $this->by);
    expect($announcement->refresh()->status)->toBe(PublicationStatus::Approved)->and(readable())->toBe([])
        ->and(Results::errors(fn () => $this->service->approve($announcement, now(), $this->by)))->toBe(['announcement' => trans('Pengumuman.errors.notDraft')]);

    $this->travel(3)->hours();
    expect(readable())->toBe([$announcement->id])->and($announcement->refresh()->status)->toBe(PublicationStatus::Approved);

    Artisan::call('pengumuman:publish-due');
    school('a');
    expect($announcement->refresh()->status)->toBe(PublicationStatus::Published)
        ->and($announcement->published_at?->equalTo($announcement->publish_at))->toBeTrue()
        ->and(Results::events($announcement))->toBe([AuditEvent::Created, AuditEvent::AnnouncementApproved, AuditEvent::AnnouncementPublished]);

    Artisan::call('pengumuman:publish-due');
    school('a');
    expect(Results::events($announcement))->toHaveCount(3);
});

it('is published at once when the publish time has passed, or by "terbitkan sekarang"', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $past = $this->service->create($year, draft('Satu', at: now()->subMinute()), $this->by);
    $scheduled = Announcement::factory()->forYear($year->id)->scheduled()->create();
    $draft = $this->service->create($year, draft('Dua'), $this->by);

    expect($this->service->approve($past, null, $this->by)->status)->toBe(PublicationStatus::Published);
    $this->service->publishNow($scheduled, $this->by);
    $this->service->publishNow($draft, $this->by);

    expect(readable())->toBe([$past->id, $scheduled->id, $draft->id])
        ->and($draft->refresh()->approved_by)->toBe($this->by)
        ->and(Results::errors(fn () => $this->service->publishNow($draft, $this->by)))->toBe(['announcement' => trans('Pengumuman.errors.alreadyPublished')]);
});

it('goes back to draft with a reason and only then can be deleted', function (): void {
    $announcement = Announcement::factory()->live()->create();

    expect(Results::errors(fn () => $this->service->delete($announcement)))->toBe(['announcement' => trans('Pengumuman.errors.onlyDraftDeleted')])
        ->and(Results::errors(fn () => $this->service->returnToDraft($announcement, 'x')))->toHaveKey('reason');

    $this->service->returnToDraft($announcement, 'Tanggalnya salah');
    expect(readable())->toBe([])
        ->and($announcement->refresh()->only(['status', 'approved_at']))->toBe(['status' => PublicationStatus::Draft, 'approved_at' => null])
        ->and(Results::errors(fn () => $this->service->returnToDraft($announcement, 'Tanggalnya salah')))->toBe(['announcement' => trans('Pengumuman.errors.alreadyDraft')]);

    $this->service->delete($announcement);
    expect(Announcement::query()->count())->toBe(0)
        ->and(Results::errors(fn () => $this->service->publishNow($announcement, $this->by)))->toBe(['announcement' => trans('Pengumuman.errors.announcementGone')]);
});

it('keeps the address once it was public, and an edit hides it until it is approved again', function (): void {
    $year = AcademicYear::factory()->current()->create();
    $draft = $this->service->create($year, draft('Judul Lama'), $this->by);

    expect($this->service->update($draft, draft('Judul Lama')))->toBe(AnnouncementChange::Unchanged)
        ->and($this->service->update($draft, draft('Judul Baru')))->toBe(AnnouncementChange::Saved)
        ->and($draft->refresh()->slug)->toBe('judul-baru');

    $this->service->publishNow($draft, $this->by);
    $at = $draft->refresh()->publish_at;
    expect($this->service->update($draft, draft('Judul Baru', at: $at)))->toBe(AnnouncementChange::Unchanged)
        ->and($this->service->update($draft, draft('Judul Ketiga', at: $at)))->toBe(AnnouncementChange::Returned)
        ->and($draft->refresh()->only(['slug', 'status']))->toBe(['slug' => 'judul-baru', 'status' => PublicationStatus::Draft])
        ->and(readable())->toBe([]);
});

it('takes its results with it: shown when it is public, hidden when it goes back, free when it is deleted', function (): void {
    [$first, $cancelled] = Results::applicants(2);
    $announcement = Announcement::factory()->forYear($first->academic_year_id)->result()->create();
    AdmissionResult::factory()->accepted($first)->approved($announcement)->create();
    AdmissionResult::factory()->accepted($cancelled)->approved($announcement)->create();
    $cancelled->update(['status' => RegistrationStatus::Cancelled]);

    expect($this->service->publishNow($announcement, $this->by))->toBe(1)
        ->and(Results::of($first)?->status)->toBe(PublicationStatus::Published)
        ->and($first->refresh()->result_status)->toBe(ResultStatus::Published)
        ->and(Results::of($cancelled)?->status)->toBe(PublicationStatus::Approved)
        ->and($cancelled->refresh()->result_status)->toBe(ResultStatus::None)
        ->and(Results::errors(fn () => $this->service->update($announcement, draft())))->toBe(['kind' => trans('Pengumuman.errors.kindInUse')]);

    $this->service->returnToDraft($announcement, 'Daftar belum lengkap');
    $result = Results::of($first);
    expect($result?->status)->toBe(PublicationStatus::Approved)
        ->and($result?->announcement_id)->toBe($announcement->id)
        ->and($result?->published_at)->toBeNull()
        ->and($first->refresh()->result_status)->toBe(ResultStatus::None);

    $this->service->delete($announcement);
    expect(Results::of($first)?->announcement_id)->toBeNull();
});

it('marks nothing in a school where the module is off', function (): void {
    $announcement = Announcement::factory()->scheduled(now()->subMinute())->create();
    resolve(ModuleManager::class)->disable('pengumuman');
    School::forgetCurrent();
    Artisan::call('pengumuman:publish-due');
    school('a');

    expect($announcement->refresh()->status)->toBe(PublicationStatus::Approved);
});
