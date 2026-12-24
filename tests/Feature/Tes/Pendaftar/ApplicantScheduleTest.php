<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Applicant\ApplicantSchedule;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;

/*
 * The real seat behind the applicant's status page (D-062, D-259): the Tes module binds StatusSchedule, reads the seat
 * and the school's settings, and answers in the language of the request.
 */

beforeEach(function (): void {
    school('a');
});

/** An applicant with a seat on a fixed test day. */
function applicantWithSeat(AssignmentStatus $status = AssignmentStatus::Pending): Registration
{
    $registration = Applicants::registration();
    $session = TestSession::factory()->create([
        'academic_year_id' => $registration->academic_year_id,
        'room_id' => TestRoom::factory()->create(['name' => 'Ruang Uji 1', 'location' => 'Gedung Uji, lantai 2'])->id,
        'test_date' => '2027-07-05',
        'starts_at' => '08:00',
        'ends_at' => '10:00',
    ]);
    TestAssignment::factory()->create([
        'registration_id' => $registration->id,
        'session_id' => $session->id,
        'status' => $status,
    ]);

    return $registration;
}

/** @return array<string, mixed>|null */
function applicantScheduleSeat(Registration $registration, string $path = '/cek-status/data'): ?array
{
    $response = StatusFixtures::as($registration)->get('http://a.test'.$path)->assertOk();
    school('a');

    /** @var list<array<string, mixed>> $areas */
    $areas = $response->viewData('page')['props']['areas'];
    $area = collect($areas)->firstWhere('key', 'schedule');
    expect($area)->toBeArray();

    return $area['seat'];
}

it('shows the applicant their real seat and the instructions of the school', function (): void {
    $registration = applicantWithSeat();
    resolve(SchoolSettings::class)->set('tes.instructions', ['id' => 'Bawa pensil 2B.']);

    expect(resolve(StatusSchedule::class))->toBeInstanceOf(ApplicantSchedule::class)
        ->and(applicantScheduleSeat($registration))->toBe([
            'date' => '2027-07-05',
            'dateLabel' => 'Senin, 5 Juli 2027',
            'time' => '08.00–10.00',
            'room' => 'Ruang Uji 1',
            'location' => 'Gedung Uji, lantai 2',
            'status' => 'scheduled',
            'statusLabel' => 'Terjadwal',
            'instructions' => 'Bawa pensil 2B.',
        ]);
});

it('answers in the language of the request and falls back to the Indonesian instructions', function (string $locale, string $day, string $status, string $instructions): void {
    $registration = applicantWithSeat();
    resolve(SchoolSettings::class)->set('tes.instructions', ['id' => 'Bawa pensil 2B.', 'en' => 'Bring a 2B pencil.']);
    app()->setLocale($locale);

    $seat = resolve(StatusSchedule::class)->forApplicant($registration);

    expect($seat)->not->toBeNull()
        ->and($seat['dateLabel'])->toContain($day)
        ->and($seat['time'])->toBe('08:00–10:00')
        ->and($seat['statusLabel'])->toBe($status)
        ->and($seat['instructions'])->toBe($instructions);
})->with([
    'English' => ['en', 'Monday, 5 July 2027', 'Scheduled', 'Bring a 2B pencil.'],
    'Arabic' => ['ar', '2027', 'تم تحديد الموعد', 'Bawa pensil 2B.'],
]);

it('names every state of a seat in all three languages', function (AssignmentStatus $status): void {
    $registration = applicantWithSeat($status);

    foreach (['id', 'en', 'ar'] as $locale) {
        app()->setLocale($locale);
        expect(resolve(StatusSchedule::class)->forApplicant($registration)['statusLabel'] ?? '')
            ->not->toBe('')
            ->not->toContain('TesPendaftar');
    }
})->with(AssignmentStatus::cases());

it('shows no seat before the applicant is scheduled', function (): void {
    $registration = Applicants::registration();

    expect(applicantScheduleSeat($registration))->toBeNull()
        ->and(resolve(StatusSchedule::class)->forApplicant($registration))->toMatchArray(['scheduled' => false, 'visible' => true]);
});

it('gives nothing of the seat away while the school hides schedules', function (): void {
    $registration = applicantWithSeat();
    resolve(SchoolSettings::class)->set('tes.schedule_visible', false);

    expect(applicantScheduleSeat($registration))->toBeNull();

    $answer = resolve(StatusSchedule::class)->forApplicant($registration);
    expect($answer)->toMatchArray(['scheduled' => false, 'visible' => false])
        ->and(array_filter($answer ?? []))->toBe([]);
});

it('answers nothing while the module is off for the school', function (): void {
    $registration = applicantWithSeat();
    resolve(ModuleManager::class)->disable('tes');

    expect(resolve(StatusSchedule::class)->forApplicant($registration))->toBeNull();
});

it('still names the day and room when the session or room was deleted later', function (): void {
    $registration = applicantWithSeat();
    TestSession::query()->firstOrFail()->delete();
    TestRoom::query()->firstOrFail()->delete();

    expect(applicantScheduleSeat($registration))->toMatchArray(['date' => '2027-07-05', 'room' => 'Ruang Uji 1']);
});
