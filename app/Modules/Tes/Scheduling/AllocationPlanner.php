<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

/**
 * Pure planning of automatic test scheduling (D-059, D-060): applicants in wave order, then registration time, then
 * id; each one gets the first session (by date, start time, id) that is for their wave or for every wave and still
 * has a free seat. Never goes past a quota and never moves anyone: the caller only passes applicants without a seat.
 * Reads no data and writes nothing, so the preview and the run share it.
 */
final class AllocationPlanner
{
    /**
     * @param  list<Candidate>  $candidates
     * @param  list<OpenSession>  $sessions
     * @param  list<int|null>  $waveIds  waves that get a row in the counts even without applicants
     */
    public function plan(array $candidates, array $sessions, array $waveIds = []): AllocationPlan
    {
        usort($candidates, static fn (Candidate $a, Candidate $b): int => [$a->waveNumber, $a->registeredAt, $a->registrationId]
            <=> [$b->waveNumber, $b->registeredAt, $b->registrationId]);
        usort($sessions, static fn (OpenSession $a, OpenSession $b): int => [$a->date, $a->startsAt, $a->sessionId]
            <=> [$b->date, $b->startsAt, $b->sessionId]);

        $free = [];

        foreach ($sessions as $index => $session) {
            $free[$index] = max(0, $session->freeSeats);
        }

        /** @var array<int|string, array{eligible: int, placed: int, left_over: int, free_seats: int}> $waves */
        $waves = [];
        /** @return array{eligible: int, placed: int, left_over: int, free_seats: int} */
        $row = static function (?int $waveId) use ($sessions, $free): array {
            $seats = 0;

            foreach ($sessions as $index => $session) {
                $seats += $session->isForWave($waveId) ? $free[$index] : 0;
            }

            return ['eligible' => 0, 'placed' => 0, 'left_over' => 0, 'free_seats' => $seats];
        };

        foreach ($waveIds as $waveId) {
            $waves[$waveId ?? ''] ??= $row($waveId);
        }

        foreach ($candidates as $candidate) {
            $key = $candidate->waveId ?? '';
            $wave = $waves[$key] ?? $row($candidate->waveId);
            $wave['eligible']++;
            $waves[$key] = $wave;
        }

        $placements = [];
        $leftOver = [];

        foreach ($candidates as $candidate) {
            $key = $candidate->waveId ?? '';
            $placed = false;

            foreach ($sessions as $index => $session) {
                if ($free[$index] > 0 && $session->isForWave($candidate->waveId)) {
                    $free[$index]--;
                    $placements[] = ['registration_id' => $candidate->registrationId, 'session_id' => $session->sessionId];
                    $wave = $waves[$key];
                    $wave['placed']++;
                    $waves[$key] = $wave;
                    $placed = true;

                    break;
                }
            }

            if (! $placed) {
                $leftOver[] = $candidate->registrationId;
                $wave = $waves[$key];
                $wave['left_over']++;
                $waves[$key] = $wave;
            }
        }

        return new AllocationPlan($placements, $leftOver, $waves);
    }
}
