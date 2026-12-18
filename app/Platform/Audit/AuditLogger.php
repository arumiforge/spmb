<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\AuditRecord;
use App\Platform\Audit\Models\CentralAuditLog;

/**
 * Writes audit rows (D-184): `audit_logs` of the current school or the central `central_audit_logs`. The actor
 * defaults to the current one (AuditActorResolver); request id, IP address and user agent come from RequestContext.
 * Values are stored as given: callers mask secrets and leave out excluded attributes (AuditsChanges does that for
 * models, the settings store for settings).
 */
final readonly class AuditLogger
{
    public function __construct(
        private AuditActorResolver $actors,
        private RequestContext $request,
    ) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function school(
        AuditEvent $event,
        string $auditableType,
        int|string|null $auditableId,
        ?array $old,
        ?array $new,
        ?AuditActor $actor = null,
    ): AuditLog {
        $log = new AuditLog;
        $this->fill($log, $event, $auditableType, $auditableId, $old, $new, $actor);
        $log->save();

        return $log;
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function central(
        AuditEvent $event,
        string $auditableType,
        int|string|null $auditableId,
        ?array $old,
        ?array $new,
        ?string $schoolId = null,
        ?AuditActor $actor = null,
    ): CentralAuditLog {
        $log = new CentralAuditLog;
        $this->fill($log, $event, $auditableType, $auditableId, $old, $new, $actor);
        $log->setAttribute('school_id', $schoolId);
        $log->save();

        return $log;
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function fill(
        AuditRecord $log,
        AuditEvent $event,
        string $auditableType,
        int|string|null $auditableId,
        ?array $old,
        ?array $new,
        ?AuditActor $actor,
    ): void {
        $actor ??= $this->actors->current();

        $log->forceFill([
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId === null ? null : (string) $auditableId,
            'old_values' => $old,
            'new_values' => $new,
            'actor_type' => $actor->type,
            'actor_id' => $actor->id === null ? null : (string) $actor->id,
            'actor_name' => $actor->name,
            'support_session_id' => $actor->supportSessionId,
            'request_id' => $this->request->requestId(),
            'ip_address' => $this->request->ipAddress(),
            'user_agent' => $this->request->userAgent(),
        ]);
    }
}
