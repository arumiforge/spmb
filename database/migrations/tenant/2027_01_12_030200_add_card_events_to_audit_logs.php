<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Tenant: the audit log also records the card events `card_issued`, `card_revoked` and `card_printed` (D-035, D-247).
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('audit_logs', 'event', AuditEvent::class);
    }
};
