<?php

declare(strict_types=1);

namespace App\Central\Billing\Lifecycle;

use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\Date;

/**
 * Whether a school has a registration wave open right now (D-168): a switched-on wave whose opening and closing
 * instants contain "now". Waves are tenant data, so the school is made current only for this read; the school that
 * was current before (or none) is current again afterwards.
 */
final readonly class OpenWave
{
    public function isOpen(School $school): bool
    {
        if ($school->status === SchoolStatus::Provisioning) {
            return false;
        }

        $now = Date::now();

        /** @var bool */
        return $school->execute(static fn (): bool => RegistrationWave::query()
            ->where('is_active', true)
            ->where('opens_at', '<=', $now)
            ->where('closes_at', '>=', $now)
            ->exists());
    }
}
