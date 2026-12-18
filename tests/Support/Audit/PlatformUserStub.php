<?php

declare(strict_types=1);

namespace Tests\Support\Audit;

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\ProvidesAuditActor;
use Illuminate\Foundation\Auth\User;

/**
 * An authenticatable that says it is a platform user (the real platform users come in R5). Never saved.
 *
 * @property int $id
 * @property string $name
 */
final class PlatformUserStub extends User implements ProvidesAuditActor
{
    public function auditActor(): AuditActor
    {
        return AuditActor::platformUser($this->id, $this->name);
    }
}
