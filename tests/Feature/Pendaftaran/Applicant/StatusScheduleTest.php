<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;

/**
 * The schedule area of the applicant's status page (D-062): the seat's day, time, room, place, status and
 * instructions when StatusSchedule is bound and answers scheduled and visible; "not scheduled yet" otherwise.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * The schedule area of the status page for the registration's applicant session.
 *
 * @return array<string, mixed>
 */
function statusScheduleArea(Registration $registration): array
{
    $response = StatusFixtures::as($registration)->get('http://a.test/cek-status/data')->assertOk();
    school('a');

    /** @var list<array<string, mixed>> $areas */
    $areas = $response->viewData('page')['props']['areas'];
    $area = collect($areas)->firstWhere('key', 'schedule');
    expect($area)->toBeArray();

    return $area;
}

/**
 * Binds a fake StatusSchedule answering `$answer` (null: module off).
 *
 * @param  array<string, mixed>|null  $answer
 */
function fakeStatusSchedule(?array $answer): void
{
    app()->instance(StatusSchedule::class, new readonly class($answer) implements StatusSchedule
    {
        /** @param  array<string, mixed>|null  $answer */
        public function __construct(private ?array $answer) {}

        public function forApplicant(Registration $registration): ?array
        {
            return $this->answer;
        }
    });
}

/** @return array<string, mixed> */
function statusScheduleSeat(bool $scheduled = true, bool $visible = true): array
{
    return [
        'scheduled' => $scheduled,
        'visible' => $visible,
        'date' => $scheduled ? '2027-07-05' : null,
        'dateLabel' => $scheduled ? 'Senin, 5 Juli 2027' : null,
        'time' => $scheduled ? '08.00–10.00' : null,
        'room' => $scheduled ? 'Ruang Contoh 1' : null,
        'location' => $scheduled ? 'Gedung Contoh, lantai 2' : null,
        'status' => $scheduled ? 'scheduled' : null,
        'statusLabel' => $scheduled ? 'Terjadwal' : null,
        'instructions' => 'Bawa pensil 2B.',
    ];
}

it('says not scheduled yet while nothing is bound', function (): void {
    $registration = Applicants::registration();
    app()->offsetUnset(StatusSchedule::class);

    $area = statusScheduleArea($registration);

    expect($area['seat'])->toBeNull()
        ->and($area['empty'])->toBe('Belum dijadwalkan. Jadwal tes akan muncul di sini.');
});

it('shows the seat when the applicant is scheduled and the school shows schedules', function (): void {
    $registration = Applicants::registration();
    fakeStatusSchedule(statusScheduleSeat());

    expect(statusScheduleArea($registration)['seat'])->toBe([
        'date' => '2027-07-05',
        'dateLabel' => 'Senin, 5 Juli 2027',
        'time' => '08.00–10.00',
        'room' => 'Ruang Contoh 1',
        'location' => 'Gedung Contoh, lantai 2',
        'status' => 'scheduled',
        'statusLabel' => 'Terjadwal',
        'instructions' => 'Bawa pensil 2B.',
    ]);
});

it('shows nothing of the seat when the module is off, there is no seat or the school hides schedules', function (?array $answer): void {
    $registration = Applicants::registration();
    fakeStatusSchedule($answer);

    expect(statusScheduleArea($registration)['seat'])->toBeNull();
})->with([
    'module off' => [null],
    'not scheduled' => [statusScheduleSeat(scheduled: false)],
    'hidden' => [statusScheduleSeat(visible: false)],
]);
