<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengumuman\Announcements\Announcements;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Tes\Enums\ResultStatus as ScoreStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Results;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../Pendaftaran/Applicant/Support.php';

/*
 * What a parent sees on Cek Status (R17, D-156, D-273): the result only through an announcement the public can read,
 * and scores only next to a result, when the school wants it and every part is announced.
 */

beforeEach(function (): void {
    school('a');
    Results::outcomes();
    resolve(ModuleManager::class)->enable('pengumuman');
    resolve(ModuleManager::class)->enable('tes');
    $this->by = StaffAccounts::make(SchoolRole::AdminSekolah)->id;
});

/** @return array<string, mixed> the announcements area of the applicant's status page */
function announcementArea(Registration $registration, string $path = '/cek-status/data'): array
{
    School::forgetCurrent();
    $response = StatusFixtures::as($registration)->get('http://a.test'.$path)->assertOk();
    school('a');

    return collect($response->viewData('page')['props']['areas'])->firstWhere('key', 'announcements');
}

it('shows the result of a public announcement with its class, note and link', function (): void {
    [$registration] = Results::applicants(1);
    $result = Results::published($registration);
    $result->update(['note' => 'Bawa berkas asli']);
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);

    $area = announcementArea($registration);
    expect($area['result'])->toMatchArray(['code' => 'diterima', 'label' => 'Diterima', 'placed' => true, 'className' => $registration->classType->name, 'note' => 'Bawa berkas asli'])
        ->and($area['result']['announcement'])->toMatchArray(['url' => '/pengumuman/'.$result->announcement?->slug])
        ->and($area['result']['nextNote'])->toContain('Simpan halaman ini')
        ->and($area['scores'])->toBeNull()
        ->and(announcementArea($registration, '/en/cek-status/data')['result']['announcement']['url'])->toStartWith('/en/pengumuman/');
});

it('says "Belum diterima", never a refusal, and shows no class without a place', function (): void {
    [$registration] = Results::applicants(1);
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->live()->create();
    AdmissionResult::factory()->of($registration)->published($announcement)->create(['outcome_id' => ResultOutcome::query()->where('code', 'tidak_diterima')->sole()->id]);

    expect(announcementArea($registration)['result'])->toMatchArray(['label' => 'Belum diterima', 'placed' => false, 'className' => null]);
});

it('shows nothing before the announcement is public', function (Closure $prepare): void {
    [$registration] = Results::applicants(1);
    $prepare($registration);
    $area = announcementArea($registration);

    expect($area['result'])->toBeNull()->and($area['scores'])->toBeNull()->and($area['empty'])->not->toBe('');
})->with([
    'no result' => fn (): Closure => static function (): void {},
    'approved, not attached' => fn (): Closure => static fn (Registration $row) => AdmissionResult::factory()->accepted($row)->approved()->create(),
    'announcement is a draft' => fn (): Closure => static fn (Registration $row) => AdmissionResult::factory()->accepted($row)
        ->approved(Announcement::factory()->forYear($row->academic_year_id)->result()->create())->create(),
    'announcement is scheduled' => fn (): Closure => static fn (Registration $row) => AdmissionResult::factory()->accepted($row)
        ->approved(Announcement::factory()->forYear($row->academic_year_id)->result()->scheduled()->create())->create(),
    'draft in a public announcement' => fn (): Closure => static fn (Registration $row) => AdmissionResult::factory()->accepted($row)
        ->create(['announcement_id' => Announcement::factory()->forYear($row->academic_year_id)->result()->live()->create()->id, 'status' => PublicationStatus::Draft]),
    'cancelled registration' => fn (): Closure => static function (Registration $row): void {
        Results::published($row);
        $row->update(['status' => RegistrationStatus::Cancelled]);
    },
    'module off' => fn (): Closure => static function (Registration $row): void {
        Results::published($row);
        resolve(ModuleManager::class)->disable('pengumuman');
    },
]);

it('shows the result as soon as the publish time passes and hides it when the announcement goes back', function (): void {
    [$registration] = Results::applicants(1);
    $announcement = Announcement::factory()->forYear($registration->academic_year_id)->result()->scheduled(now()->addMinutes(5))->create();
    AdmissionResult::factory()->accepted($registration)->approved($announcement)->create();

    expect(announcementArea($registration)['result'])->toBeNull();
    $this->travel(6)->minutes();
    expect(announcementArea($registration)['result'])->not->toBeNull();

    resolve(Announcements::class)->returnToDraft($announcement, 'Ada yang keliru');
    expect(announcementArea($registration)['result'])->toBeNull();
});

/** @return array{0: Registration, 1: list<int>} an applicant with two values and their ids */
function valuesFor(int $by): array
{
    [$session, [$registration]] = Scores::session(1, $by);
    $number = Scores::component($session, 'Hitung Contoh', '1');
    $choice = Scores::gradeComponent($session, 'Baca Contoh', 'Baik', 'Cukup');
    Scores::enter($session, $registration, [$number->id => '73,25', $choice->id => 'Baik'], $by, 'Catatan petugas');

    return [$registration, array_values(TestResult::query()->orderBy('id')->pluck('id')->all())];
}

it('announces approved values with an event, and only those', function (): void {
    [$registration, $ids] = valuesFor($this->by);
    $service = resolve(ScoreApproval::class);

    expect(Scores::errors(fn () => $service->publish($ids, $this->by)))->toHaveKey('results');
    $service->approve($ids, $this->by);

    expect($service->publish([$ids[0]], $this->by))->toBe(1)
        ->and(TestSummary::query()->sole()->status)->toBe(ScoreStatus::Approved)
        ->and($service->publish([$ids[1]], $this->by))->toBe(1)
        ->and(TestSummary::query()->sole()->status)->toBe(ScoreStatus::Published)
        ->and(AuditLog::query()->where('event', AuditEvent::ScorePublished)->where('auditable_id', $registration->id)->count())->toBe(2);
});

it('shows announced scores next to a result only when the school wants it', function (): void {
    [$registration, $ids] = valuesFor($this->by);
    $service = resolve(ScoreApproval::class);
    $service->approve($ids, $this->by);
    $service->publish($ids, $this->by);

    // The school wants it, but there is no result yet.
    Results::showScores();
    expect(announcementArea($registration)['scores'])->toBeNull();

    Results::published($registration);
    expect(announcementArea($registration)['scores'])->toMatchArray(['rows' => [['name' => 'Hitung Contoh', 'value' => '73,25'], ['name' => 'Baca Contoh', 'value' => 'Baik']]]);

    // One value opened again hides them all.
    $service->reopen([$ids[1]], 'Salah ketik nilai', $this->by);
    expect(announcementArea($registration)['scores'])->toBeNull();

    $service->approve([$ids[1]], $this->by);
    $service->publish([$ids[1]], $this->by);
    Results::showScores(false);
    expect(announcementArea($registration)['scores'])->toBeNull();
});
