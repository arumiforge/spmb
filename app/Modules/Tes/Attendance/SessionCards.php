<?php

declare(strict_types=1);

namespace App\Modules\Tes\Attendance;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Support\DayLabel;
use Illuminate\Support\Collection;

/** Test sessions as the attendance pages show them: when, where, state now, and how many came. */
final class SessionCards
{
    /**
     * @param  Collection<int, TestSession>  $sessions  with `room` and `wave`
     * @return array<int, array<string, mixed>> by session id
     */
    public function for(Collection $sessions): array
    {
        $counts = $this->counts(array_values($sessions->map(static fn (TestSession $session): int => $session->id)->all()));

        return $sessions->mapWithKeys(static fn (TestSession $session): array => [$session->id => [
            'id' => $session->id,
            'label' => $session->label ?? '',
            'date' => $session->test_date->toDateString(),
            'day' => DayLabel::of($session->test_date),
            'time' => $session->starts_at.'–'.$session->ends_at,
            'endsAt' => $session->ends_at,
            'room' => $session->room->name,
            'location' => $session->room->location ?? '',
            'wave' => $session->wave?->name,
            'quota' => $session->quota,
            'active' => $session->is_active,
            'state' => $session->hasEnded() ? 'ended' : ($session->isRunning() ? 'now' : 'later'),
            'counts' => $counts[$session->id] ?? ['seated' => 0, 'present' => 0, 'absent' => 0, 'finished' => 0, 'pending' => 0],
            'url' => route('tes.kehadiran.sesi', $session, absolute: false),
        ]])->all();
    }

    /**
     * Seats per session and status in one query, without cancelled and deleted registrations.
     *
     * @param  list<int>  $sessionIds
     * @return array<int, array{seated: int, present: int, absent: int, finished: int, pending: int}>
     */
    private function counts(array $sessionIds): array
    {
        $counts = [];
        $rows = TestAssignment::query()->toBase()
            ->join('registrations', 'registrations.id', '=', 'test_assignments.registration_id')
            ->whereNull('registrations.deleted_at')
            ->where('registrations.status', '<>', RegistrationStatus::Cancelled->value)
            ->whereIn('test_assignments.session_id', $sessionIds)
            ->groupBy('test_assignments.session_id', 'test_assignments.status')
            ->selectRaw('test_assignments.session_id, test_assignments.status, count(*) as total')
            ->get();

        foreach ($rows as $row) {
            /** @var object{session_id: int, status: string, total: int} $row */
            $counts[$row->session_id] ??= ['seated' => 0, 'present' => 0, 'absent' => 0, 'finished' => 0, 'pending' => 0];
            $key = match (AssignmentStatus::from($row->status)) {
                AssignmentStatus::Present => 'present',
                AssignmentStatus::Absent => 'absent',
                AssignmentStatus::Finished => 'finished',
                AssignmentStatus::Pending, AssignmentStatus::Rescheduled => 'pending',
            };
            $counts[$row->session_id][$key] += $row->total;
            $counts[$row->session_id]['seated'] += $row->total;
        }

        return $counts;
    }
}
