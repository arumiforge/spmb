<?php

declare(strict_types=1);

namespace App\Modules\Tes\Enums;

use App\Support\Enums\HasValues;

/**
 * Status of a test value and of an applicant's totals (`test_results.status`, `test_summaries.status`, D-155). Only a
 * draft is changed by entry; approved and published values are opened again first, with a reason. Publishing itself
 * comes with the announcements (R17, D-271).
 */
enum ResultStatus: string
{
    use HasValues;

    case Draft = 'draft';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Approved => 'Disetujui',
            self::Published => 'Diumumkan',
        };
    }

    /** The less advanced of two statuses. */
    public function least(self $other): self
    {
        return $this->rank() <= $other->rank() ? $this : $other;
    }

    private function rank(): int
    {
        return match ($this) {
            self::Draft => 0,
            self::Approved => 1,
            self::Published => 2,
        };
    }
}
