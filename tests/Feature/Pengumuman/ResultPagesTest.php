<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Modules\Pengumuman\Models\AdmissionResult;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Pengumuman\Results\ResultDecisions;
use App\Modules\Pengumuman\Results\ResultQuery;
use App\Modules\Pengumuman\Selection\SelectionStrategy;
use App\Modules\Pengumuman\Selection\Suggestion;
use App\Modules\Tes\Models\TestSummary;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\Applicants;
use Tests\Support\Results;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * "Hasil Seleksi" (`/admin/hasil-seleksi`, R17; D-156): the list with its filters and counts, and the actions on chosen
 * applicants or on everyone in the filter. The rules themselves are tested in ResultDecisionsTest.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    Results::outcomes();
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $this->service = resolve(ResultDecisions::class);
});

/**
 * @param  array<string, mixed>  $data
 */
function hsCall(User $staff, string $path = '', ?array $data = null): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->call($data === null ? 'GET' : 'POST', 'http://a.test/admin/hasil-seleksi'.$path, $data ?? []);
    school('a');
    app()->instance('session.store', $response->baseRequest->session());

    return $response;
}

/** @return list<string> */
function hsNumbers(TestResponse $response): array
{
    return array_column($response->assertOk()->inertiaProps('results.data'), 'number');
}

/** @param list<Registration> $people */
function hsStatuses(array $people): array
{
    return array_map(static fn (Registration $person): ?string => Results::of($person)?->status->value, $people);
}

it('lists the applicants of the year with score, result, status and announcement, without identity numbers', function (): void {
    [$first, $second, $cancelled] = Results::applicants(3);
    $cancelled->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    TestSummary::query()->create(['status' => 'approved', 'registration_id' => $first->id, 'total' => '170.00', 'weighted_total' => '87.50', 'recommendation' => 'Baik di semua tes.']);
    Results::published($first, Announcement::factory()->forYear($first->academic_year_id)->result()->live()->create(['title' => ['id' => 'Hasil gelombang 1']]));

    $response = hsCall($this->admin);
    $rows = $response->assertOk()->inertiaProps('results.data');

    expect(array_column($rows, 'id'))->toBe([$first->id, $second->id])
        ->and($rows[0])->toMatchArray(['name' => $first->student->full_name, 'className' => $first->classType->name])
        ->and($rows[0]['score'])->toMatchArray(['total' => '170', 'weighted' => '87,5', 'recommendation' => 'Baik di semua tes.'])
        ->and($rows[0]['result'])->toMatchArray(['outcome' => 'Diterima', 'status' => 'published', 'attachable' => false])
        ->and($rows[0]['result']['announcement'])->toMatchArray(['title' => 'Hasil gelombang 1', 'visible' => true])
        ->and($rows[1]['result'])->toBeNull()
        ->and($rows[1]['score'])->toBeNull()
        ->and($response->inertiaProps('results.counts'))->toBe(['total' => 2, 'none' => 1, 'draft' => 0, 'approved' => 0, 'published' => 1, 'attachable' => 0, 'draftVisible' => 0]);
    $response->assertDontSee((string) $first->student->nik)->assertDontSee((string) $first->student->nisn);
});

it('filters, searches and sorts', function (): void {
    $people = Results::applicants(4);
    [$one, $two, $three, $four] = $people;
    $other = Applicants::registration([], [], $one->wave);
    $names = ['Budi Awan', 'Citra Embun', 'Ahmad Fajar', 'Dewi Senja'];

    foreach ($people as $i => $person) {
        $person->student->forceFill(['full_name' => $names[$i]])->save();
    }

    foreach ([[$one, '70.00', '90.00'], [$two, '90.00', '60.00']] as [$person, $total, $weighted]) {
        TestSummary::query()->create(['status' => 'approved', 'registration_id' => $person->id, 'total' => $total, 'weighted_total' => $weighted]);
    }

    $year = Results::year($one);
    $by = $this->admin->id;
    $this->service->decide($year, [$one->id, $two->id], Results::decision(), $by);
    $this->service->decide($year, [$three->id], Results::decision('cadangan'), $by);
    $this->service->approve($year, [$one->id, $three->id], $by);
    $announcement = Announcement::factory()->forYear($year->id)->result()->create();
    $this->service->attach($year, $announcement->id, [$one->id]);
    $list = fn (string $query): array => hsNumbers(hsCall($this->admin, $query));
    $of = static fn (Registration ...$rows): array => array_map(static fn (Registration $row): string => $row->registration_number, array_values($rows));

    expect($list('?filter[hasil]=diterima'))->toBe($of($one, $two))
        ->and($list('?filter[hasil]=belum'))->toBe($of($four, $other))
        ->and($list('?filter[status]=approved'))->toBe($of($one, $three))
        ->and($list('?filter[status]=belum'))->toBe($of($four, $other))
        ->and($list('?filter[pengumuman]='.$announcement->id))->toBe($of($one))
        ->and($list('?filter[pengumuman]=tanpa'))->toBe($of($two, $three))
        ->and($list('?filter[kelas]='.$other->class_type_id))->toBe($of($other))
        ->and($list('?filter[gelombang]='.$one->wave_id.'&filter[status]=draft'))->toBe($of($two))
        ->and($list('?q=fajar'))->toBe($of($three))
        ->and($list('?q='.$four->registration_number))->toBe($of($four))
        ->and($list('?q=%25'))->toBe([])
        ->and($list('?sort=-nilai&filter[hasil]=diterima'))->toBe($of($one, $two))
        ->and($list('?sort=-jumlah&filter[hasil]=diterima'))->toBe($of($two, $one))
        ->and($list('?sort=nama&filter[kelas]='.$one->class_type_id))->toBe($of($three, $one, $two, $four))
        ->and($list('?filter[status]=ngawur&sort=apa&filter[kelas]=x'))->toHaveCount(5);
});

it('filters by test session', function (): void {
    [$session, $seated] = Scores::session(2, $this->admin->id);
    Applicants::registration([], [], $seated[0]->wave, $seated[0]->classType);
    $response = hsCall($this->admin, '?filter[sesi]='.$session->id);

    expect($response->inertiaProps('results.meta.total'))->toBe(2)
        ->and($response->inertiaProps('options.sessions.0.value'))->toBe((string) $session->id);
});

it('leaves scores, sessions and their order out in a school without tests', function (): void {
    [$person] = Results::applicants(1);
    TestSummary::query()->create(['status' => 'approved', 'registration_id' => $person->id, 'total' => '70.00', 'weighted_total' => '70.00']);
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);
    $response = hsCall($this->admin, '?sort=-nilai&filter[sesi]=1');

    expect($response->inertiaProps('scores'))->toBeFalse()
        ->and($response->inertiaProps('results.meta.sort'))->toBe('nomor')
        ->and($response->inertiaProps('results.data.0.score'))->toBeNull()
        ->and($response->inertiaProps('options.sessions'))->toBe([]);
});

it('says so without an active year', function (): void {
    $response = hsCall($this->admin)->assertOk();
    expect($response->inertiaProps('results'))->toBeNull();
    hsCall($this->admin, '/setujui', ['ids' => [1]])->assertNotFound();
});

it('reads the page with a fixed number of queries', function (): void {
    $people = Results::applicants(2);
    Results::published($people[0]);
    $count = function (): int {
        DB::connection('tenant')->flushQueryLog();
        DB::connection('tenant')->enableQueryLog();
        hsCall($this->admin)->assertOk();

        return count(DB::connection('tenant')->getQueryLog());
    };
    $count();
    $few = $count();

    foreach (range(1, 4) as $ignored) {
        Results::published(Applicants::registration([], [], $people[0]->wave, $people[0]->classType));
    }

    expect($count())->toBeLessThanOrEqual($few);
});

it('shows suggestions of the strategy and saves none of them', function (): void {
    [$person] = Results::applicants(1);
    $outcome = Results::outcome('cadangan')->id;
    app()->bind(SelectionStrategy::class, static fn (): SelectionStrategy => new readonly class($person->id, $outcome) implements SelectionStrategy
    {
        public function __construct(private int $person, private int $outcome) {}

        public function suggestions(AcademicYear $year, array $registrationIds): array
        {
            return [$this->person => new Suggestion($this->outcome, 'Kuota kelas penuh.')];
        }
    });

    expect(hsCall($this->admin)->inertiaProps('results.data.0.suggestion'))->toBe(['label' => 'Cadangan', 'reason' => 'Kuota kelas penuh.'])
        ->and(AdmissionResult::query()->count())->toBe(0);
});

it('decides for chosen applicants and returns to the same list', function (): void {
    $people = Results::applicants(3);
    $query = '?filter%5Bstatus%5D=belum&q=';
    $response = hsCall($this->admin, '/tetapkan'.$query, [
        'ids' => [$people[0]->id, (string) $people[1]->id], 'outcome_id' => Results::outcome('diterima')->id, 'class_type_id' => '', 'note' => ' Selamat ',
    ]);

    $response->assertRedirectContains('/admin/hasil-seleksi?')->assertRedirectContains('filter%5Bstatus%5D=belum');
    expect(StaffAccounts::flash($response))->toBe(['success' => 'Hasil 2 pendaftar disimpan sebagai draf.'])
        ->and(hsStatuses($people))->toBe(['draft', 'draft', null])
        ->and(Results::of($people[0]))->note->toBe('Selamat')->class_type_id->toBe($people[0]->class_type_id);
});

it('takes everyone in the filter with "all"', function (): void {
    $people = Results::applicants(3);
    $people[2]->student->forceFill(['full_name' => 'Zahra Unik'])->save();
    $outcome = ['all' => true, 'outcome_id' => Results::outcome('cadangan')->id];

    hsCall($this->admin, '/tetapkan?q=zahra', $outcome);
    expect(hsStatuses($people))->toBe([null, null, 'draft']);

    hsCall($this->admin, '/setujui?filter[status]=draft', ['all' => true]);
    expect(StaffAccounts::flash(hsCall($this->admin, '/tetapkan', $outcome)))->toBe(['success' => 'Hasil 2 pendaftar disimpan sebagai draf. 1 dilewati karena sudah disetujui atau diumumkan.'])
        ->and(hsStatuses($people))->toBe(['draft', 'draft', 'approved'])
        ->and(ResultQuery::BULK_MAX)->toBeGreaterThan(1000);
});

it('refuses more applicants than one action takes', function (): void {
    Results::applicants(1);
    $response = hsCall($this->admin, '/setujui', ['ids' => range(1, ResultQuery::BULK_MAX + 1)]);

    expect(StaffAccounts::flash($response)['error'] ?? '')->toStartWith('Paling banyak '.ResultQuery::BULK_MAX.' pendaftar');
});

it('keeps field messages in the dialog and other refusals in a toast', function (): void {
    [$person] = Results::applicants(1);

    hsCall($this->admin, '/tetapkan', ['ids' => [$person->id], 'outcome_id' => 0])->assertSessionHasErrors('outcome_id');
    hsCall($this->admin, '/lampirkan', ['ids' => [$person->id], 'announcement_id' => 999])->assertSessionHasErrors('announcement_id');
    expect(StaffAccounts::flash(hsCall($this->admin, '/setujui', ['ids' => []])))->toHaveKey('error')
        ->and(StaffAccounts::flash(hsCall($this->admin, '/setujui', ['ids' => [$person->id]])))->toBe(['warning' => 'Tidak ada hasil draf untuk disetujui.'])
        ->and(Results::of($person))->toBeNull();
});

it('attaches approved results, says when families see them, and opens one again with a reason', function (): void {
    $people = Results::applicants(3);
    $year = Results::year($people[0]);
    $this->service->decide($year, [$people[0]->id, $people[1]->id], Results::decision(), $this->admin->id);
    $this->service->approve($year, [$people[0]->id], $this->admin->id);
    $live = Announcement::factory()->forYear($year->id)->result()->live()->create();
    $option = hsCall($this->admin)->inertiaProps('options.announcements.0');

    expect($option)->toMatchArray(['id' => $live->id, 'visible' => true, 'attached' => 0]);

    $response = hsCall($this->admin, '/lampirkan', ['all' => true, 'announcement_id' => $live->id]);
    expect(StaffAccounts::flash($response))->toBe(['success' => '1 hasil dimasukkan ke pengumuman dan sekarang terlihat oleh orang tua. 1 dilewati karena masih draf. 1 dilewati karena belum punya hasil.'])
        ->and(Results::of($people[0])?->status)->toBe(PublicationStatus::Published);

    hsCall($this->admin, '/buka', ['id' => $people[0]->id, 'reason' => 'ya'])->assertSessionHasErrors('reason');
    $response = hsCall($this->admin, '/buka', ['id' => $people[0]->id, 'reason' => 'Kelas salah dipilih']);
    expect(StaffAccounts::flash($response)['success'])->toContain('Orang tua tidak melihat hasil ini')
        ->and(hsCall($this->admin)->inertiaProps('results.counts.draftVisible'))->toBe(1);

    expect(StaffAccounts::flash(hsCall($this->admin, '/setujui', ['ids' => [$people[0]->id]]))['success'])->toContain('1 langsung terlihat oleh orang tua');
});

it('lets staff who only write announcements read the list without any action', function (): void {
    [$person] = Results::applicants(1);
    $reader = StaffAccounts::make(SchoolRole::Panitia, [PengumumanServiceProvider::MANAGE]);
    $response = hsCall($reader)->assertOk();

    expect($response->inertiaProps('actions'))->toBeNull()
        ->and($response->inertiaProps('abilities'))->toBe(['approve' => false]);
    hsCall($reader, '/tetapkan', ['ids' => [$person->id], 'outcome_id' => Results::outcome('diterima')->id])->assertForbidden();
    expect(Results::of($person))->toBeNull();
});
