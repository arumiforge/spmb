<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ResultStatus;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\Results;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * Approval of one session (`/admin/tes/nilai/persetujuan/sesi/{testSession}`, R15b; D-123, D-155, D-271): the values to
 * read, approving, opening again and the committee's note, only for applicants seated in this session.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$this->session, $this->list] = Scores::session(2, $this->admin->id);
    [$this->budi, $this->citra] = $this->list;
    $this->budi->student->forceFill(['full_name' => 'Budi Contoh', 'nik' => '3319012345670001', 'nisn' => '0098765432'])->save();
    $this->math = Scores::component($this->session, 'Matematika', '2');
    $this->reading = Scores::component($this->session, 'Membaca', '1');
    $this->quran = Scores::gradeComponent($this->session, 'Mengaji', 'Lancar', 'Belum lancar');
    Scores::enter($this->session, $this->budi, [$this->math->id => '87,5', $this->reading->id => '80', $this->quran->id => 'Lancar'], $this->admin->id, 'Datang lebih awal');
    $this->url = 'http://a.test/admin/tes/nilai/persetujuan/sesi/'.$this->session->id;
    $this->ids = static fn (): array => TestResult::query()->orderBy('id')->pluck('id')->all();
});

/**
 * @param  array<string, mixed>  $data
 */
function pnPost(string $action, array $data): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs(test()->admin, 'web')->post(test()->url.'/'.$action, $data)
        ->assertRedirect('/admin/tes/nilai/persetujuan/sesi/'.test()->session->id);
    school('a');

    return $response;
}

/**
 * One more applicant who came, in another session of the same wave.
 *
 * @return array{0: TestSession, 1: Registration}
 */
function pnOtherSession(Registration $like, int $by, ?AssignmentStatus $status = AssignmentStatus::Present): array
{
    $registration = Applicants::registration([], [], $like->wave, $like->classType);
    $session = TestSession::factory()->forYearOf($like->wave)->on(today()->toDateString(), '13:00', '15:00')->create();
    $seats = resolve(SeatService::class);
    $seats->place($registration, $session, null);

    if ($status instanceof AssignmentStatus) {
        $seats->record($registration, $status, $by, $session);
    }

    return [$session, $registration];
}

/** @return list<string> the fields with an error */
function pnErrorFields(TestResponse $response): array
{
    return array_keys($response->baseRequest->session()->get('errors')['default']['messages'] ?? []);
}

/** @return list<string> the status of every value, in id order */
function pnStatuses(): array
{
    return TestResult::query()->orderBy('id')->get()->map(static fn (TestResult $result): string => $result->status->value)->all();
}

it('shows every seated applicant with values, totals and notes', function (): void {
    resolve(ScoreApproval::class)->recommend($this->budi, 'Perlu didampingi');
    School::forgetCurrent();

    $response = $this->actingAs($this->admin, 'web')->get($this->url)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Tes/NilaiPersetujuanSesi')
            ->has('components', 3)
            ->where('components.0', ['id' => $this->math->id, 'name' => 'Matematika', 'weight' => '2'])
            ->has('rows', 2)
            ->where('rows.0.name', 'Budi Contoh')
            ->where('rows.0.attendance', 'present')
            ->has('rows.0.values', 3)
            ->where('rows.0.values.0.value', '87,5')
            ->where('rows.0.values.0.status', 'draft')
            ->where('rows.0.values.2.value', 'Lancar')
            ->where('rows.0.total', '167,5')
            ->where('rows.0.weighted', '85')
            ->where('rows.0.entryNote', 'Datang lebih awal')
            ->where('rows.0.recommendation', 'Perlu didampingi')
            ->where('rows.1.values', [])
            ->where('rows.1.total', null)
            ->where('abilities', ['enter' => true])
            ->where('actions.approve', '/admin/tes/nilai/persetujuan/sesi/'.$this->session->id.'/setujui')
            ->where('actions.entry', route('tes.nilai.sesi', $this->session, absolute: false)));

    foreach (['3319012345670001', '0098765432', '"nik"', '"nisn"', '"income"'] as $secret) {
        $response->assertDontSee($secret, false);
    }
});

it('leaves out cancelled registrations, deleted ones and components that are off', function (): void {
    $this->citra->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    $this->quran->forceFill(['is_active' => false])->save();
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get($this->url)->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->has('components', 2)->has('rows', 1)->has('rows.0.values', 2));

    school('a');
    $this->budi->delete();
    School::forgetCurrent();
    $this->get($this->url)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page->has('rows', 0));
});

it('approves the chosen drafts', function (): void {
    $response = pnPost('setujui', ['results' => array_map(strval(...), ($this->ids)())]);

    expect(StaffAccounts::flash($response))->toBe(['success' => '3 nilai sudah disetujui.'])
        ->and(pnStatuses())->toBe(['approved', 'approved', 'approved'])
        ->and(TestResult::query()->first()->approved_by)->toBe($this->admin->id)
        ->and(TestSummary::query()->where('registration_id', $this->budi->id)->sole()->status)->toBe(ResultStatus::Approved);
});

it('refuses values that are not of this session, and changes nothing', function (string $action): void {
    [$other, $guest] = pnOtherSession($this->budi, $this->admin->id);
    Scores::enter($other, $guest, [Scores::component($other, 'Menulis')->id => '50'], $this->admin->id);
    $foreign = TestResult::query()->where('registration_id', $guest->id)->sole()->id;
    $own = Scores::result($this->budi, $this->math)->id;

    foreach ([[$own, $foreign], [$own, 999_999], [$own, 'abc'], [$own, ['x']], [$own, 1.5], [$own, -1], ['' => null]] as $results) {
        $response = pnPost($action, ['results' => $results, 'reason' => 'Angka keliru']);
        expect(StaffAccounts::flash($response))->toBe(['error' => trans('NilaiPersetujuan.errors.notInSession')])
            ->and(array_unique(pnStatuses()))->toBe(['draft']);
    }

    foreach ([[], 'semua', null, 7] as $results) {
        expect(StaffAccounts::flash(pnPost($action, ['results' => $results, 'reason' => 'Angka keliru'])))
            ->toBe(['error' => trans('Nilai.errors.nothingChosen')]);
    }
})->with(['setujui', 'buka']);

it('refuses values of an applicant who is cancelled', function (): void {
    $this->budi->forceFill(['status' => RegistrationStatus::Cancelled])->save();

    expect(StaffAccounts::flash(pnPost('setujui', ['results' => ($this->ids)()])))->toBe(['error' => trans('NilaiPersetujuan.errors.notInSession')])
        ->and(array_unique(pnStatuses()))->toBe(['draft']);
});

it('passes on what the score rules refuse', function (): void {
    pnPost('setujui', ['results' => ($this->ids)()]);

    expect(StaffAccounts::flash(pnPost('setujui', ['results' => ($this->ids)()])))->toHaveKey('error')
        ->and(pnStatuses())->toBe(['approved', 'approved', 'approved']);
});

it('opens approved values again with a reason', function (): void {
    pnPost('setujui', ['results' => ($this->ids)()]);
    $id = Scores::result($this->budi, $this->math)->id;

    foreach (['ya', '', ['Angka keliru'], str_repeat('a', 256)] as $reason) {
        expect(pnErrorFields(pnPost('buka', ['results' => [$id], 'reason' => $reason])))->toBe(['reason']);
    }
    expect(array_unique(pnStatuses()))->toBe(['approved']);

    $response = pnPost('buka', ['results' => [$id], 'reason' => 'Angka keliru saat diketik']);
    expect(StaffAccounts::flash($response))->toBe(['success' => '1 nilai dibuka lagi. Statusnya kembali menjadi draf.'])
        ->and(Scores::result($this->budi, $this->math)->status)->toBe(ResultStatus::Draft)
        ->and(Scores::result($this->budi, $this->reading)->status)->toBe(ResultStatus::Approved);
});

it('keeps, changes and removes the committee note', function (): void {
    $note = fn (): ?string => TestSummary::query()->where('registration_id', $this->budi->id)->first()?->recommendation;
    $send = fn (mixed $text): array => StaffAccounts::flash(pnPost('catatan', ['registration' => $this->budi->id, 'recommendation' => $text]));

    expect($send('  Perlu didampingi '))->toBe(['success' => 'Catatan panitia untuk Budi Contoh sudah disimpan.'])
        ->and($note())->toBe('Perlu didampingi')
        ->and($send('Perlu didampingi'))->toBe(['success' => 'Catatan panitia untuk Budi Contoh tidak berubah.']);

    $long = pnPost('catatan', ['registration' => $this->budi->id, 'recommendation' => str_repeat('a', 256)]);
    expect(pnErrorFields($long))->toBe(['recommendation'])
        ->and($send(['x']))->toBe(['error' => trans('NilaiPersetujuan.errors.noteUnreadable')])
        ->and(StaffAccounts::flash(pnPost('catatan', ['registration' => $this->budi->id])))->toHaveKey('error')
        ->and($note())->toBe('Perlu didampingi')
        ->and($send(''))->toBe(['success' => 'Catatan panitia untuk Budi Contoh sudah dihapus.'])
        ->and($note())->toBeNull();
});

it('refuses a note for somebody who is not in this session', function (): void {
    [, $guest] = pnOtherSession($this->budi, $this->admin->id);

    foreach ([$guest->id, 999_999, 'abc', null, [$this->budi->id]] as $registration) {
        expect(StaffAccounts::flash(pnPost('catatan', ['registration' => $registration, 'recommendation' => 'Bagus'])))
            ->toBe(['error' => trans('NilaiPersetujuan.errors.notSeated')]);
    }
    expect(TestSummary::query()->whereNotNull('recommendation')->exists())->toBeFalse();
});

it('is only for those who approve values', function (SchoolRole $role): void {
    $staff = StaffAccounts::make($role);
    $ids = ($this->ids)();
    School::forgetCurrent();
    $this->actingAs($staff, 'web');
    $this->get($this->url)->assertForbidden();
    $this->post($this->url.'/setujui', ['results' => $ids])->assertForbidden();
    $this->post($this->url.'/buka', ['results' => $ids, 'reason' => 'Angka keliru'])->assertForbidden();
    $this->post($this->url.'/catatan', ['registration' => $this->budi->id, 'recommendation' => 'x'])->assertForbidden();
    school('a');
    expect(array_unique(pnStatuses()))->toBe(['draft']);
})->with([SchoolRole::PetugasTes, SchoolRole::Panitia]);

it('announces the approved values of the session, and says whether parents see them', function (): void {
    $ids = ($this->ids)();
    $service = resolve(ScoreApproval::class);
    $service->approve([$ids[0], $ids[1]], $this->admin->id);

    // A draft in the list stops the whole announcement.
    $refused = StaffAccounts::flash(pnPost('umumkan', ['results' => $ids]));
    expect($refused)->toHaveKey('error')
        ->and(pnStatuses())->toBe(['approved', 'approved', 'draft']);

    expect(StaffAccounts::flash(pnPost('umumkan', ['results' => [$ids[0], $ids[1]]])))->toBe(['success' => '2 nilai diumumkan.'])
        ->and(pnStatuses())->toBe(['published', 'published', 'draft']);

    foreach ([false, true] as $shown) {
        Results::showScores($shown);
        School::forgetCurrent();
        $page = $this->actingAs($this->admin, 'web')->get($this->url)->assertOk();
        expect($page->inertiaProps('parentsSeeScores'))->toBe($shown)
            ->and($page->inertiaProps('rows.0.values.0.status'))->toBe('published');
        school('a');
    }
});

it('refuses to announce values of another session', function (): void {
    [$other, $registration] = pnOtherSession($this->budi, $this->admin->id);
    Scores::enter($other, $registration, [$this->math->id => '70'], $this->admin->id);
    $foreign = Scores::result($registration, $this->math);
    resolve(ScoreApproval::class)->approve([$foreign->id], $this->admin->id);

    expect(StaffAccounts::flash(pnPost('umumkan', ['results' => [$foreign->id]])))->toBe(['error' => trans('NilaiPersetujuan.errors.notInSession')])
        ->and($foreign->refresh()->status->value)->toBe('approved');
});
