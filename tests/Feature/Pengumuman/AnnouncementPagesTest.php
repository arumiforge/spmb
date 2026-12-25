<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/*
 * Staff pages of announcements (/admin/pengumuman, R17, D-124, D-156): the list of the current school year, the form
 * with its preview, one announcement with its steps, and the approver's three actions.
 */

const ANNOUNCEMENTS = 'http://a.test/admin/pengumuman';

beforeEach(function (): void {
    school('a');
    Results::outcomes();
    resolve(ModuleManager::class)->enable('pengumuman');
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->writer = StaffAccounts::make([], ['pengumuman.kelola']);
    $this->year = AcademicYear::factory()->current()->create();
});

/** One request of a staff user; afterwards school A is current again and its session holds the errors. */
function announcementCall(User $staff, string $method, string $path = '', array $data = []): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->call($method, ANNOUNCEMENTS.$path, $data);
    school('a');
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

/**
 * @param  array<string, mixed>  $values
 * @return array<string, mixed>
 */
function announcementForm(array $values = []): array
{
    return [...['kind' => 'general', 'wave_id' => '', 'publish_at' => '', 'title' => ['id' => 'Jadwal Tes'], 'body' => ['id' => "Tes **Senin**.\n\n- Bawa kartu"]], ...$values];
}

/** @return list<int> */
function listedAnnouncements(User $staff, string $query = ''): array
{
    $ids = [];
    announcementCall($staff, 'GET', $query)->assertOk()->assertInertia(function (Assert $page) use (&$ids): void {
        $ids = array_column($page->toArray()['props']['announcements']['data'], 'id');
    });

    return $ids;
}

it('lists the announcements of the current school year, newest first, by state, kind and title', function (): void {
    $year = fn () => Announcement::factory()->forYear($this->year->id);
    $draft = $year()->create(['title' => ['id' => 'Libur Panitia']]);
    $scheduled = $year()->scheduled()->create();
    // The hourly job has not marked it yet, but its time has passed: it is live for everyone.
    $due = $year()->result()->scheduled(now()->subMinutes(5))->create();
    $live = $year()->live()->create(['title' => ['id' => 'Libur Sekolah']]);
    Announcement::factory()->live()->create();

    expect(listedAnnouncements($this->writer))->toBe([$live->id, $due->id, $scheduled->id, $draft->id])
        ->and(listedAnnouncements($this->writer, '?filter[status]=draf'))->toBe([$draft->id])
        ->and(listedAnnouncements($this->writer, '?filter[status]=terjadwal'))->toBe([$scheduled->id])
        ->and(listedAnnouncements($this->writer, '?filter[status]=tayang'))->toBe([$live->id, $due->id])
        ->and(listedAnnouncements($this->writer, '?filter[jenis]=hasil'))->toBe([$due->id])
        ->and(listedAnnouncements($this->writer, '?q=libur'))->toBe([$live->id, $draft->id])
        ->and(listedAnnouncements($this->writer, '?q=libur&filter[status]=tayang'))->toBe([$live->id]);

    announcementCall($this->writer, 'GET')->assertInertia(fn (Assert $page): Assert => $page
        ->component('Pengumuman/Pengumuman/Daftar')
        ->where('year', $this->year->name)
        ->where('announcements.data.0.state', 'live')
        ->where('announcements.data.0.publicUrl', static fn (?string $url): bool => $url === null || str_ends_with($url, $live->slug))
        ->where('announcements.data.1.state', 'live')
        ->where('announcements.data.2.state', 'scheduled')
        ->where('announcements.data.2.publicUrl', null)
        ->where('announcements.data.3.state', 'draft')
        ->where('announcements.data.3.publishWhen', null));
});

it('asks for a school year before the first announcement', function (): void {
    AcademicYear::query()->update(['is_current' => false]);

    announcementCall($this->writer, 'GET')->assertOk()->assertInertia(static fn (Assert $page): Assert => $page->where('year', null)->where('actions.create', null));
    announcementCall($this->writer, 'GET', '/tambah')->assertRedirect('/admin/pengumuman');
    expect(StaffAccounts::flash(announcementCall($this->writer, 'POST', '/tambah', announcementForm())))->toHaveKey('error');
    expect(Announcement::query()->exists())->toBeFalse();
});

it('saves a draft of the writer with the proposed time in the school\'s time zone', function (): void {
    $wave = RegistrationWave::factory()->create(['academic_year_id' => $this->year->id]);

    announcementCall($this->writer, 'GET', '/tambah')->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->component('Pengumuman/Pengumuman/Formulir')
        ->where('state', null)->where('kindLocked', false)
        ->where('waves', [['value' => (string) $wave->id, 'label' => $wave->name]])
        ->where('values.kind', 'general')->where('values.title.id', ''));

    $form = announcementForm(['wave_id' => (string) $wave->id, 'publish_at' => '2027-02-01T08:00']);
    $response = announcementCall($this->writer, 'POST', '/tambah', $form);
    $saved = Announcement::query()->sole();
    expect($saved->only(['slug', 'status', 'created_by', 'wave_id', 'academic_year_id']))->toBe([
        'slug' => 'jadwal-tes', 'status' => PublicationStatus::Draft, 'created_by' => $this->writer->id, 'wave_id' => $wave->id, 'academic_year_id' => $this->year->id,
    ])->and(resolve(SchoolTime::class)->local($saved->publish_at))->toStartWith('2027-02-01T08:00');
    $response->assertRedirect("/admin/pengumuman/{$saved->id}");
    expect(StaffAccounts::flash($response))->toBe(['success' => trans('Pengumuman.created', ['title' => 'Jadwal Tes'])]);

    // The same title again gets its own address.
    announcementCall($this->writer, 'POST', '/tambah', announcementForm());
    expect(Announcement::query()->distinct()->count('slug'))->toBe(2);
});

it('answers a mistake in the form on its own field and saves nothing', function (array $wrong, array $fields): void {
    announcementCall($this->writer, 'POST', '/tambah', announcementForm($wrong))->assertRedirect()->assertSessionHasErrors($fields);
    expect(Announcement::query()->exists())->toBeFalse();
})->with([
    'no Indonesian title' => [['title' => ['id' => ' ', 'en' => 'Schedule']], ['title.id']],
    'no Indonesian body' => [['body' => []], ['body.id']],
    'title too long' => [['title' => ['id' => str_repeat('a', 5000)]], ['title.id']],
    'unknown kind' => [['kind' => 'rahasia'], ['kind']],
    'wave of nobody' => [['wave_id' => '999'], ['wave_id']],
    'broken time' => [['publish_at' => 'besok pagi'], ['publish_at']],
    'a title that is no list' => [['title' => 'Judul'], ['title.id']],
    'a body that is no text' => [['body' => ['id' => ['x']]], ['body.id']],
]);

it('shows the body as the website will, without unsafe HTML', function (): void {

    School::forgetCurrent();
    $this->actingAs($this->writer, 'web');
    $html = $this->postJson(ANNOUNCEMENTS.'/pratinjau', ['body' => "Tes **Senin**.\n\n<script>alert(1)</script>"])->assertOk()->json('html');
    expect($html)->toContain('<strong>Senin</strong>')->not->toContain('<script');
    $this->postJson(ANNOUNCEMENTS.'/pratinjau', ['body' => str_repeat('a', 200000)])->assertUnprocessable();
});

it('takes an approved or public announcement back to draft when its text changes', function (string $state): void {
    $announcement = Announcement::factory()->forYear($this->year->id)->{$state}()->create();
    $url = '/'.$announcement->id;

    announcementCall($this->writer, 'GET', $url.'/ubah')->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->where('state', $state)->where('values.title.id', $announcement->title['id']));

    // Saving without a change leaves it where it is.
    $same = announcementForm(['title' => $announcement->title, 'body' => $announcement->body, 'publish_at' => resolve(SchoolTime::class)->local($announcement->publish_at)]);
    $response = announcementCall($this->writer, 'POST', $url.'/ubah', $same);
    expect(StaffAccounts::flash($response))->toBe(['success' => trans('Pengumuman.unchanged')]);

    $response = announcementCall($this->writer, 'POST', $url.'/ubah', [...$same, 'title' => ['id' => 'Judul Baru']]);
    $response->assertRedirect('/admin/pengumuman/'.$announcement->id);
    expect(StaffAccounts::flash($response))->toBe(['success' => trans('Pengumuman.savedReturned', ['title' => 'Judul Baru'])]);
    expect($announcement->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and($announcement->isVisible())->toBeFalse();
})->with(['scheduled', 'live']);

it('keeps the kind of an announcement that already has results', function (): void {
    $this->year->delete();
    [$registration] = Results::applicants(1);
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->live()->create();
    Results::published($registration, $announcement);

    announcementCall($this->writer, 'GET', "/{$announcement->id}/ubah")
        ->assertInertia(static fn (Assert $page): Assert => $page->where('kindLocked', true));
});

it('approves for a chosen time, or at once when that time has passed', function (): void {
    [$later, $now, $broken] = Announcement::factory()->forYear($this->year->id)->count(3)->create();
    $approve = fn (Announcement $announcement, string $at): TestResponse => announcementCall($this->admin, 'POST', "/{$announcement->id}/setujui", ['publish_at' => $at]);
    $local = static fn ($time): string => (string) resolve(SchoolTime::class)->local($time);

    expect(StaffAccounts::flash($approve($later, $local(now()->addDays(2)))))->toHaveKey('success')
        ->and(StaffAccounts::flash($approve($now, $local(now()->subDay()))))->toBe(['success' => trans('Pengumuman.approvedNow', ['title' => $now->title['id']])]);
    $approve($broken, 'besok')->assertSessionHasErrors('publish_at');
    $approve($broken, '')->assertSessionHasErrors('publish_at');

    expect($later->refresh()->only(['status', 'approved_by']))->toBe(['status' => PublicationStatus::Approved, 'approved_by' => $this->admin->id])
        ->and($later->isVisible())->toBeFalse()
        ->and($now->refresh()->isVisible())->toBeTrue()
        ->and($broken->refresh()->status)->toBe(PublicationStatus::Draft);
});

it('says how many families will see a result and shows the results when publishing now', function (): void {
    $this->year->delete();
    [$one, $two, $cancelled, $undecided] = Results::applicants(4);
    $cancelled->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    $announcement = Announcement::factory()->forYear($one->academic_year_id)->result()->scheduled(now()->addWeek())->create();
    foreach ([$one, $two, $cancelled] as $registration) {
        AdmissionResult::factory()->accepted($registration)->approved($announcement)->create();
    }
    AdmissionResult::factory()->accepted($undecided)->create(['announcement_id' => $announcement->id]);
    $url = '/'.$announcement->id;

    announcementCall($this->admin, 'GET', $url)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->component('Pengumuman/Pengumuman/Detail')
        ->where('announcement.state', 'scheduled')
        ->where('announcement.results', ['total' => 3, 'ready' => 2, 'shown' => 0])
        ->where('actions.approve', null)->where('actions.delete', null)
        ->whereType('actions.publish', 'string')->whereType('actions.return', 'string'));

    $response = announcementCall($this->admin, 'POST', $url.'/terbitkan');
    expect(StaffAccounts::flash($response))->toBe(['success' => trans('Pengumuman.publishedResults', ['title' => $announcement->title['id'], 'count' => 2])]);
    // Publishing now brings the scheduled time forward.
    expect($announcement->refresh()->isVisible())->toBeTrue()
        ->and($announcement->publish_at?->isFuture())->toBeFalse()
        ->and(Results::of($one)?->status)->toBe(PublicationStatus::Published)
        ->and(Results::of($undecided)?->status)->toBe(PublicationStatus::Draft);
});

it('takes a public announcement back with a reason that stays in its steps', function (): void {
    $this->year->delete();
    [$registration] = Results::applicants(1);
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->live()->create();
    Results::published($registration, $announcement);
    $url = '/'.$announcement->id;

    announcementCall($this->admin, 'POST', $url.'/kembalikan', ['reason' => 'x'])->assertSessionHasErrors('reason');
    $response = announcementCall($this->admin, 'POST', $url.'/kembalikan', ['reason' => 'Tanggal tes masih salah']);
    expect(StaffAccounts::flash($response))->toBe(['success' => trans('Pengumuman.returned', ['title' => $announcement->title['id']])]);
    expect($announcement->refresh()->status)->toBe(PublicationStatus::Draft)
        ->and(Results::of($registration)?->status)->not->toBe(PublicationStatus::Published);

    announcementCall($this->admin, 'GET', $url)->assertInertia(fn (Assert $page): Assert => $page
        ->where('announcement.state', 'draft')
        ->where('announcement.steps', fn ($steps): bool => collect($steps)->contains(
            fn (array $step): bool => $step['reason'] === 'Tanggal tes masih salah' && $step['actor'] === $this->admin->name)));
});

it('deletes drafts only', function (): void {
    $draft = Announcement::factory()->forYear($this->year->id)->create();
    $live = Announcement::factory()->forYear($this->year->id)->live()->create();

    announcementCall($this->writer, 'POST', "/{$draft->id}/hapus")->assertRedirect('/admin/pengumuman');
    expect(StaffAccounts::flash(announcementCall($this->writer, 'POST', "/{$live->id}/hapus")))->toHaveKey('error');
    announcementCall($this->writer, 'GET', '/'.$draft->id)->assertNotFound();
    expect(Announcement::query()->pluck('id')->all())->toBe([$live->id])
        ->and(Announcement::withTrashed()->count())->toBe(2);
});

it('shows a writer the text and the results, but no approval buttons', function (): void {
    $announcement = Announcement::factory()->forYear($this->year->id)->create(['created_by' => $this->writer->id]);

    announcementCall($this->writer, 'GET', '/'.$announcement->id)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('abilities.approve', false)
            ->where('actions.approve', null)->where('actions.publish', null)->where('actions.return', null)
            ->whereType('actions.delete', 'string')
            ->where('announcement.writer', $this->writer->name)
            ->where('announcement.results', null)
            ->where('announcement.versions.0.html', static fn (string $html): bool => str_contains($html, 'Isi pengumuman contoh.')));
});
