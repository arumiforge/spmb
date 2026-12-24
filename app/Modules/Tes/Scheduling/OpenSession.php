<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

/** A session that can take applicants: its wave (null = every wave), date, start time and free seats. */
final readonly class OpenSession
{
    public function __construct(
        public int $sessionId,
        public ?int $waveId,
        public string $date,
        public string $startsAt,
        public int $freeSeats,
    ) {}

    public function isForWave(?int $waveId): bool
    {
        return $this->waveId === null || $this->waveId === $waveId;
    }
}
