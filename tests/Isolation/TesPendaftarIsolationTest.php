<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Applicant\Contracts\StatusSchedule;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\Applicants;

/**
 * The applicant's seat on the status page and the card (StatusSchedule): two schools whose registrations have the same
 * id each answer from their own database and with their own settings, also when one instance serves both (Octane).
 */
it('answers each school with its own seat and settings', function (): void {
    $seat = static function (string $room): Registration {
        $registration = Applicants::registration();
        TestAssignment::factory()->create([
            'registration_id' => $registration->id,
            'session_id' => TestSession::factory()->create([
                'academic_year_id' => $registration->academic_year_id,
                'room_id' => TestRoom::factory()->create(['name' => $room])->id,
            ])->id,
        ]);

        return $registration;
    };

    school('b');
    $registrationB = $seat('Ruang B');
    resolve(SchoolSettings::class)->set('tes.instructions', ['id' => 'Petunjuk B']);
    school('a');
    $registrationA = $seat('Ruang A');

    $schedule = resolve(StatusSchedule::class);
    expect($registrationA->id)->toBe($registrationB->id)
        ->and($schedule->forApplicant($registrationA))->toMatchArray(['room' => 'Ruang A', 'instructions' => null]);

    school('b');
    expect($schedule->forApplicant($registrationB))->toMatchArray(['room' => 'Ruang B', 'instructions' => 'Petunjuk B']);

    resolve(SchoolSettings::class)->set('tes.schedule_visible', false);
    expect($schedule->forApplicant($registrationB))->toMatchArray(['scheduled' => false, 'visible' => false, 'room' => null]);

    school('a');
    expect($schedule->forApplicant($registrationA))->toMatchArray(['scheduled' => true, 'room' => 'Ruang A']);
});
