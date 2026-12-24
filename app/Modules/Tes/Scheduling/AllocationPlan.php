<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scheduling;

/**
 * The outcome of AllocationPlanner: which registration goes to which session, who is left over, and the counts per
 * wave for the preview (eligible without a seat, will be placed, left over, free seats the wave can use).
 */
final readonly class AllocationPlan
{
    /**
     * @param  list<array{registration_id: int, session_id: int}>  $placements
     * @param  list<int>  $leftOver  registration ids
     * @param  array<int|string, array{eligible: int, placed: int, left_over: int, free_seats: int}>  $waves  keyed by wave id ('' for none)
     */
    public function __construct(
        public array $placements,
        public array $leftOver,
        public array $waves,
    ) {}

    public function placedCount(): int
    {
        return count($this->placements);
    }

    public function leftOverCount(): int
    {
        return count($this->leftOver);
    }
}
