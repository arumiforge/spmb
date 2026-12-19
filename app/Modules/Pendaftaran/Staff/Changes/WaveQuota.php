<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Validation\ValidationException;

/**
 * Quotas stay per wave when staff move or bring back a registration (D-047, D-243, D-251): the wave row is locked
 * (`FOR UPDATE`, inside the caller's transaction) and counted as on the public form (RegistrationAvailability). A
 * wave that closes at its quota refuses any registration; an online limit only refuses registrations sent online.
 */
final readonly class WaveQuota
{
    public function __construct(private RegistrationAvailability $availability) {}

    /**
     * @throws ValidationException under `$errorKey` when the wave has no room for `$registration`
     */
    public function assertRoom(RegistrationWave $wave, Registration $registration, string $errorKey): void
    {
        $locked = RegistrationWave::query()->whereKey($wave->id)->lockForUpdate()->first() ?? $wave;

        $counts = match ($locked->quota_mode) {
            QuotaMode::None => false,
            QuotaMode::Close => true,
            QuotaMode::OnlineLimit => $registration->channel === RegistrationChannel::Public,
        };

        if ($counts && $this->availability->isFull($locked)) {
            throw ValidationException::withMessages([$errorKey => __('PendaftaranStafDetail.errors.waveFull', ['wave' => $locked->name])]);
        }
    }
}
