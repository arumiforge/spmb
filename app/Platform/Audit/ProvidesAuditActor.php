<?php

declare(strict_types=1);

namespace App\Platform\Audit;

use App\Platform\Audit\Contracts\AuditActor;

/**
 * Implemented by an authenticatable model that knows its own audit actor, e.g. a platform user
 * (`AuditActor::platformUser(...)`, with the support session id once R5 adds it). Other authenticated users are
 * logged as `AuditActor::user(id, name)`.
 */
interface ProvidesAuditActor
{
    public function auditActor(): AuditActor;
}
