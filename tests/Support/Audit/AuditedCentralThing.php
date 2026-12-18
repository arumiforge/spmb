<?php

declare(strict_types=1);

namespace Tests\Support\Audit;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A fake central record for the audit tests (logged to `central_audit_logs`).
 *
 * @property int $id
 * @property string $label
 */
#[Connection('central')]
#[Table(name: 'audit_test_central_things')]
#[Fillable(['label'])]
final class AuditedCentralThing extends Model implements Auditable
{
    use AuditsChanges;

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }
}
