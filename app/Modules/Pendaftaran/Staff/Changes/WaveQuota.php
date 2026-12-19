<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\RegistrationWave;
use LogicException;

/**
 * Quotas stay per wave when staff move or bring back a registration (D-047, D-243, D-251): the wave row is locked
 * (`FOR UPDATE`, inside the caller's transaction) and counted as on the public form (RegistrationAvailability). A
 * wave that closes at its quota counts any registration; an online limit only counts registrations sent online.
 * Staff are never refused (D-255, R7-1): a full wave only means a warning that it is now over its quota.
 */
final readonly class WaveQuota
{
    public function __construct(private RegistrationAvailability $availability) {}

    /**
     * Whether adding `$registration` to `$wave` takes the wave over its quota; the wave row stays locked until the
     * caller's transaction ends.
     *
     * @throws LogicException when no transaction is open
     */
    public function lockAndCheck(RegistrationWave $wave, Registration $registration): bool
    {
        if (RegistrationWave::query()->getConnection()->transactionLevel() === 0) {
            throw new LogicException('lockAndCheck() runs only inside a transaction.');
        }

        $locked = RegistrationWave::query()->whereKey($wave->id)->lockForUpdate()->first() ?? $wave;

        $counts = match ($locked->quota_mode) {
            QuotaMode::None => false,
            QuotaMode::Close => true,
            QuotaMode::OnlineLimit => $registration->channel === RegistrationChannel::Public,
        };

        return $counts && $this->availability->isFull($locked);
    }
}
