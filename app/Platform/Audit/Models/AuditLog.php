<?php

declare(strict_types=1);

namespace App\Platform\Audit\Models;

use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * Audit log of one school (tenant `audit_logs`, D-184): changes to the school's records and settings. Read by the
 * Riwayat module (R16).
 */
#[Connection('tenant')]
#[Table(name: 'audit_logs')]
final class AuditLog extends AuditRecord {}
