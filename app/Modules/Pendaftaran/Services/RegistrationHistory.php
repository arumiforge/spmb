<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use Modules\Pendaftaran\Models\RegistrationHistoryModel;
use Throwable;

/**
 * Writes registration_history rows (D-115, D-121, D-127): one per change of class, wave or an area
 * status. The audit log records the same change through the models; this table is the readable
 * timeline on the registration detail.
 */
class RegistrationHistory
{
    public function __construct(private ?RegistrationHistoryModel $model = null)
    {
        $this->model ??= model(RegistrationHistoryModel::class, false);
    }

    /**
     * @param string|int|null $from Code or id before the change (null = none)
     * @param string|int|null $to   Code or id after the change
     * @param int|null        $by   Staff user; null = the signed-in user, or the applicant/system
     */
    public function record(int $registrationId, string $area, string|int|null $from, string|int|null $to, ?string $reason = null, ?int $by = null): void
    {
        $reason = $reason === null ? null : trim($reason);

        $this->model->insert([
            'registration_id' => $registrationId,
            'area'            => mb_substr($area, 0, 30),
            'from_value'      => $from === null ? null : mb_substr((string) $from, 0, 60),
            'to_value'        => $to === null ? null : mb_substr((string) $to, 0, 60),
            'reason'          => $reason === null || $reason === '' ? null : mb_substr($reason, 0, 255),
            'changed_by'      => $by ?? self::currentUserId(),
        ]);
    }

    /**
     * The signed-in staff user, or null (public pages, commands, tests without a session).
     */
    public static function currentUserId(): ?int
    {
        try {
            $auth = auth('session');

            return $auth->loggedIn() ? (int) $auth->id() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
