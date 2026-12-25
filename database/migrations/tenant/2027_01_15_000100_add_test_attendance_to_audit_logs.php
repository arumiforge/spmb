<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Tenant: the audit log also records `test_attendance` (on the registration), one event per attendance mark or undo
 * (R15a, D-268). Rebuilds the event CHECK from the enum; a fresh database already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('audit_logs', 'event', AuditEvent::class);
    }
};
