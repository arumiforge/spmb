<?php

declare(strict_types=1);

namespace App\Central\Schools;

use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;

/**
 * Writes the changes to a school row that the "Sekolah" pages and the Provisioner make, each with a central audit
 * row (D-184, D-219): creation and status changes (suspend, reactivate, archive, end of provisioning). The actor is
 * the current one (the signed-in Platform Admin, or the provisioning run's starter).
 */
final readonly class SchoolChanges
{
    /** Status changes a Platform Admin may make by hand: target status => statuses it may come from. */
    public const array TRANSITIONS = [
        'suspended' => [SchoolStatus::Active],
        'active' => [SchoolStatus::Suspended, SchoolStatus::Archived],
        'archived' => [SchoolStatus::Active, SchoolStatus::Suspended],
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $extra  non-secret details of the creation (preset, hosts)
     */
    public function created(School $school, array $extra = []): void
    {
        $this->audit->central(AuditEvent::Created, $school->getMorphClass(), $school->id, null, [
            'slug' => $school->slug,
            'name' => $school->name,
            'status' => $school->status->value,
            'database_name' => $school->database_name,
            ...$extra,
        ], $school->id);
    }

    /**
     * Whether a Platform Admin may move the school to `$to` by hand.
     */
    public static function allows(School $school, SchoolStatus $to): bool
    {
        return in_array($school->status, self::TRANSITIONS[$to->value] ?? [], true);
    }

    public function setStatus(School $school, SchoolStatus $to): void
    {
        $from = $school->status;

        if ($from === $to) {
            return;
        }

        $school->status = $to;
        $school->save();

        $this->audit->central(AuditEvent::Updated, $school->getMorphClass(), $school->id, ['status' => $from->value], ['status' => $to->value], $school->id);
    }
}
