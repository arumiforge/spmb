<?php

declare(strict_types=1);

namespace App\Modules\Tes\Attendance;

use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;

/**
 * Tells staff beforehand whether someone who turned up can be seated in this session, so nobody finds out after a
 * tap. For display only: StaffSeatChanges::arrive() and SeatService check the same rules again under a lock and decide.
 */
final readonly class ArrivalCheck
{
    public function __construct(private SeatService $seats) {}

    /** Why it is not possible, or null when it is. */
    public function obstacle(Registration $registration, ?TestAssignment $seat, TestSession $session, User $staff): ?string
    {
        $manages = $staff->can(TesServiceProvider::MANAGE);

        return match (true) {
            $seat instanceof TestAssignment && ! $seat->isMovable() => Copy::get('TesKursi.errors.notMovable', ['status' => mb_strtolower($seat->status->label())]),
            ! $session->is_active => Copy::get('TesKehadiran.errors.moveInactive'),
            ! $session->isForWave($registration->wave_id) => Copy::get('TesKehadiran.errors.moveOtherWave'),
            TestHoliday::covers($session->test_date) => Copy::get('TesKehadiran.errors.moveHoliday'),
            ! $seat instanceof TestAssignment && $session->isPast() => Copy::get('TesKehadiran.errors.movePastFirst'),
            $manages => null,
            $session->isPast() || ($seat instanceof TestAssignment && $this->seats->isEarlier($seat, $session)) => Copy::get('TesKehadiran.errors.moveEarlier'),
            $session->isFull() => Copy::get('TesKehadiran.errors.moveFull'),
            default => null,
        };
    }
}
