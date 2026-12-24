<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/*
 * "Buat Banyak Sesi" (R14, D-059, D-151): the preview saves nothing, holidays and clashes in the same room (inactive
 * sessions too) are skipped with a reason, the creation checks everything again and logs one audit event.
 */

beforeEach(function (): void {
    school('a');
    // Sunday 3 January 2027, 10:00 in Jakarta: Monday 4 January is the first day offered.
    $this->travelTo(CarbonImmutable::parse('2027-01-03 03:00:00', 'UTC'));
    $this->wave = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $this->roomA = TestRoom::factory()->capacity(20)->create(['name' => 'Ruang A', 'sort_order' => 1]);
    $this->roomB = TestRoom::factory()->capacity(30)->create(['name' => 'Ruang B', 'sort_order' => 2]);
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
});

/**
 * Monday to Wednesday 4–6 January, two slots, both rooms: 12 sessions.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function generatorChoice(array $overrides = []): array
{
    return [
        'date_from' => '2027-01-04',
        'date_to' => '2027-01-08',
        'weekdays' => [1, 2, 3],
        'slots' => [['start' => '10:30', 'end' => '12:00'], ['start' => '08:00', 'end' => '10:00']],
        'rooms' => TestRoom::query()->orderBy('id')->pluck('id')->all(),
        'wave_id' => null,
        'label' => 'Gel 1',
        ...$overrides,
    ];
}

/**
 * @param  array<string, mixed>  $choice
 * @return array<string, mixed>
 */
function generatorPreview(object $test, array $choice): array
{
    $response = $test->actingAs($test->admin, 'web')
        ->post('http://a.test/admin/tes/sesi/buat-banyak/pratinjau', $choice)
        ->assertRedirect('http://a.test/admin/tes/sesi/buat-banyak');
    $stored = $response->baseRequest->session()->get('tes.buat-banyak.pratinjau');
    expect($stored)->toBeArray();

    // The session store of a school request ends with it; hand the flashed choice to the next request.
    school('a');
    /** @var TestResponse $page */
    $page = $test->withSession(['tes.buat-banyak.pratinjau' => $stored])->get('http://a.test/admin/tes/sesi/buat-banyak')->assertOk();
    school('a');

    return $page->viewData('page')['props']['preview'];
}

/**
 * The fields with a validation message after the request (read from the request's own session store).
 *
 * @return list<string>
 */
function generatorErrors(TestResponse $response): array
{
    $errors = $response->baseRequest->session()->get('errors');
    school('a');

    // The session is stored in Valkey, so the bag comes back as its array form.
    if ($errors instanceof ViewErrorBag) {
        return array_keys($errors->getBag('default')->messages());
    }

    return is_array($errors) ? array_keys((array) ($errors['default']['messages'] ?? [])) : [];
}

it('shows the form with the active rooms and the current waves', function (): void {
    TestRoom::factory()->inactive()->create(['name' => 'Gudang']);

    $this->actingAs($this->admin, 'web')->get('http://a.test/admin/tes/sesi/buat-banyak')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Tes/SesiBuatBanyak')
            ->has('rooms', 2)
            ->where('rooms.0.name', 'Ruang A')
            ->where('waves.0.id', $this->wave->id)
            ->where('preview', null)
            ->where('defaults.date_from', '2027-01-04'));
});

it('previews every session without saving anything', function (): void {
    $preview = generatorPreview($this, generatorChoice());

    expect($preview['count'])->toBe(12)
        ->and($preview['seats'])->toBe(6 * 20 + 6 * 30)
        ->and($preview['skipped'])->toBe([])
        ->and($preview['sessions'][0])->toMatchArray([
            'date' => '2027-01-04',
            'starts_at' => '08:00',
            'room' => 'Ruang A',
            'quota' => 20,
            'label' => 'Gel 1 1',
        ])
        ->and($preview['sessions'][2]['label'])->toBe('Gel 1 2')
        ->and(TestSession::query()->count())->toBe(0);
});

it('skips test holidays and says why', function (): void {
    TestHoliday::factory()->create(['date' => '2027-01-05', 'note' => 'Rapat guru']);

    $preview = generatorPreview($this, generatorChoice());

    expect($preview['count'])->toBe(8)
        ->and($preview['skipped'])->toHaveCount(1)
        ->and($preview['skipped'][0]['date'])->toBe('2027-01-05')
        ->and($preview['skipped'][0]['reason'])->toBe('Hari libur tes: Rapat guru');
});

it('skips slots that clash with another session in the same room, inactive ones too', function (): void {
    TestSession::factory()->forYearOf($this->wave)->inactive()->on('2027-01-04', '09:00', '11:00')
        ->create(['room_id' => $this->roomA->id]);

    $preview = generatorPreview($this, generatorChoice());

    expect($preview['count'])->toBe(10)
        ->and($preview['skipped'])->toHaveCount(2)
        ->and(array_column($preview['skipped'], 'room'))->toBe(['Ruang A', 'Ruang A'])
        ->and($preview['skipped'][0]['reason'])->toBe(__('TesPenjadwalan.generator.skipOverlap'));
});

it('creates the sessions with the room capacity as quota and one audit event', function (): void {
    $response = $this->actingAs($this->admin, 'web')
        ->post('http://a.test/admin/tes/sesi/buat-banyak', generatorChoice(['wave_id' => $this->wave->id]))
        ->assertRedirect('http://a.test/admin/tes/sesi');
    expect(generatorErrors($response))->toBe([]);

    $sessions = TestSession::query()->ordered()->get();

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('12 sesi tes berhasil dibuat.')
        ->and($sessions)->toHaveCount(12)
        ->and($sessions->first()->only(['starts_at', 'ends_at', 'quota', 'label', 'is_active', 'wave_id', 'academic_year_id']))->toBe([
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'quota' => 20,
            'label' => 'Gel 1 1',
            'is_active' => true,
            'wave_id' => $this->wave->id,
            'academic_year_id' => $this->wave->academic_year_id,
        ])
        ->and($sessions->where('room_id', $this->roomB->id)->pluck('quota')->unique()->all())->toBe([30]);

    $audits = AuditLog::query()->where('auditable_type', new TestSession()->getMorphClass())->get();
    expect($audits)->toHaveCount(1)
        ->and($audits->first()->event)->toBe(AuditEvent::SessionsGenerated)
        ->and($audits->first()->new_values['count'] ?? null)->toBe(12);
});

it('checks again when creating and skips a slot taken since the preview', function (): void {
    generatorPreview($this, generatorChoice());
    TestSession::factory()->forYearOf($this->wave)->on('2027-01-06', '08:00', '10:00')->create(['room_id' => $this->roomB->id]);

    $response = $this->post('http://a.test/admin/tes/sesi/buat-banyak', generatorChoice());
    expect(generatorErrors($response))->toBe([]);

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('11 sesi tes berhasil dibuat.')
        ->and(TestSession::query()->count())->toBe(12);
});

it('refuses to create when nothing is left to create', function (): void {
    TestHoliday::factory()->create(['date' => '2027-01-04']);

    $response = $this->actingAs($this->admin, 'web')
        ->post('http://a.test/admin/tes/sesi/buat-banyak', generatorChoice(['weekdays' => [1]]));

    expect(generatorErrors($response))->toBe(['date_from']);

    expect(TestSession::query()->count())->toBe(0);
});

it('checks the choices', function (array $overrides, string $field): void {
    $response = $this->actingAs($this->admin, 'web')
        ->post('http://a.test/admin/tes/sesi/buat-banyak/pratinjau', generatorChoice($overrides));

    expect(generatorErrors($response))->toContain($field);
})->with([
    'past start' => [['date_from' => '2027-01-02'], 'date_from'],
    'end before start' => [['date_to' => '2027-01-03', 'date_from' => '2027-01-04'], 'date_to'],
    'over 60 days' => [['date_to' => '2027-03-05'], 'date_to'],
    'no weekday' => [['weekdays' => []], 'weekdays'],
    'slot ends first' => [['slots' => [['start' => '10:00', 'end' => '09:00']]], 'slots'],
    'slots overlap' => [['slots' => [['start' => '08:00', 'end' => '10:00'], ['start' => '09:30', 'end' => '11:00']]], 'slots'],
    'no room' => [['rooms' => []], 'rooms'],
]);

it('refuses an inactive room and a wave of another year', function (): void {
    $closed = TestRoom::factory()->inactive()->create();
    $other = RegistrationWave::factory()->create();

    $response = $this->actingAs($this->admin, 'web')
        ->post('http://a.test/admin/tes/sesi/buat-banyak/pratinjau', generatorChoice(['rooms' => [$closed->id], 'wave_id' => $other->id]));

    expect(generatorErrors($response))->toContain('rooms.0', 'wave_id');
});
