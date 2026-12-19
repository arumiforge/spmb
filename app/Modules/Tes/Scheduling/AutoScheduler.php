<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use Illuminate\Validation\ValidationException;

/**
 * Automatic test scheduling for the current school (D-059, D-060): preview() reads the data and asks the planner;
 * apply() computes the same plan on fresh data and places each applicant through SeatService (kind `allocated`), which
 * locks and checks every seat again (D-151). An applicant whose seat is refused at that moment (the session just
 * filled up, the applicant was cancelled) is counted as left over; nobody who already has a seat is moved.
 */
final readonly class AutoScheduler
{
    public const int CHUNK = 100;

    public function __construct(
        private AllocationSource $source,
        private AllocationPlanner $planner,
        private SeatService $seats,
    ) {}

    /**
     * @return array{plan: AllocationPlan, waves: list<array{id: int, name: string, eligible: int, placed: int, left_over: int, free_seats: int}>}
     */
    public function preview(int $academicYearId, ?int $waveId, string $fromDate): array
    {
        $waves = $this->source->waves($academicYearId, $waveId);
        $plan = $this->planner->plan(
            $this->source->candidates($academicYearId, $waveId),
            $this->source->sessions($academicYearId, $waveId, $fromDate),
            array_map(static fn (RegistrationWave $wave): int => $wave->id, $waves),
        );

        return [
            'plan' => $plan,
            'waves' => array_map(static fn (RegistrationWave $wave): array => [
                'id' => $wave->id,
                'name' => $wave->name,
                ...($plan->waves[$wave->id] ?? ['eligible' => 0, 'placed' => 0, 'left_over' => 0, 'free_seats' => 0]),
            ], $waves),
        ];
    }

    /**
     * @return array{placed: int, left_over: int}
     */
    public function apply(int $academicYearId, ?int $waveId, string $fromDate): array
    {
        $plan = $this->preview($academicYearId, $waveId, $fromDate)['plan'];
        $placed = 0;
        $refused = 0;

        foreach (array_chunk($plan->placements, self::CHUNK) as $chunk) {
            $registrations = Registration::query()->whereKey(array_column($chunk, 'registration_id'))->get()->keyBy('id');
            $sessions = TestSession::query()->whereKey(array_unique(array_column($chunk, 'session_id')))->get()->keyBy('id');

            foreach ($chunk as $placement) {
                $registration = $registrations->get($placement['registration_id']);
                $session = $sessions->get($placement['session_id']);

                if (! $registration instanceof Registration || ! $session instanceof TestSession) {
                    $refused++;

                    continue;
                }

                try {
                    $this->seats->place($registration, $session, null, ScheduleChangeKind::Allocated);
                    $placed++;
                } catch (ValidationException) {
                    $refused++;
                }
            }
        }

        return ['placed' => $placed, 'left_over' => $plan->leftOverCount() + $refused];
    }
}
