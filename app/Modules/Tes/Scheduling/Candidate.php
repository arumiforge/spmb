<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

/** An applicant who may get a test seat: registration id, wave, wave order and registration time (D-060). */
final readonly class Candidate
{
    public function __construct(
        public int $registrationId,
        public ?int $waveId,
        public int $waveNumber,
        public string $registeredAt,
    ) {}
}
