<?php

declare(strict_types=1);

namespace App\Platform\Audit\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * Audit log of the central app (central `central_audit_logs`, D-184): changes to central and reference records,
 * platform and plan settings. `school_id` names the school a change concerns, when there is one; it is not a
 * foreign key, so rows outlive a removed school.
 *
 * @property string|null $school_id
 */
#[Connection('central')]
#[Table(name: 'central_audit_logs')]
final class CentralAuditLog extends AuditRecord {}
