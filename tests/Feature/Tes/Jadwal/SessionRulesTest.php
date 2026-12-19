<?php

declare(strict_types=1);

use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Sessions\SessionRules;

/*
 * SessionRules (R14, D-059, D-061): the holiday and room overlap rules shared by the session form and the generator.
 */

beforeEach(function (): void {
    school('a');
});

it('knows test holidays', function (): void {
    TestHoliday::factory()->create(['date' => '2027-03-10']);
    $rules = resolve(SessionRules::class);

    expect($rules->isHoliday('2027-03-10'))->toBeTrue()
        ->and($rules->isHoliday(now()->setDate(2027, 3, 10)))->toBeTrue()
        ->and($rules->isHoliday('2027-03-11'))->toBeFalse();
});

it('finds overlapping sessions in the same room, inactive ones included', function (): void {
    $room = TestRoom::factory()->create();
    $other = TestRoom::factory()->create();
    $session = TestSession::factory()->on('2027-03-10', '08:00', '10:00')->inactive()->create(['room_id' => $room->id]);
    $rules = resolve(SessionRules::class);

    expect($rules->conflicts('2027-03-10', '09:00', '11:00', $room->id))->toBeTrue()
        ->and($rules->conflicts('2027-03-10', '07:00', '08:30', $room->id))->toBeTrue()
        ->and($rules->conflicting('2027-03-10', '08:30', '09:00', $room->id)?->id)->toBe($session->id)
        ->and($rules->conflicts('2027-03-10', '10:00', '12:00', $room->id))->toBeFalse()
        ->and($rules->conflicts('2027-03-10', '06:00', '08:00', $room->id))->toBeFalse()
        ->and($rules->conflicts('2027-03-10', '09:00', '11:00', $other->id))->toBeFalse()
        ->and($rules->conflicts('2027-03-11', '09:00', '11:00', $room->id))->toBeFalse()
        ->and($rules->conflicts('2027-03-10', '09:00', '11:00', $room->id, $session->id))->toBeFalse();
});

it('ignores deleted sessions', function (): void {
    $session = TestSession::factory()->on('2027-03-10', '08:00', '10:00')->create();
    $session->delete();

    expect(resolve(SessionRules::class)->conflicts('2027-03-10', '08:00', '10:00', $session->room_id))->toBeFalse();
});
