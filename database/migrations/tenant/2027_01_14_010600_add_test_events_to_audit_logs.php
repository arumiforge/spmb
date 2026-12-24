<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Tenant: the audit log also records the test seat events `test_allocated`, `test_assigned`, `test_moved`,
 * `test_removed` (on the registration) and `sessions_generated` (D-059, D-064). Rebuilds the event CHECK from the
 * enum; a fresh database already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('audit_logs', 'event', AuditEvent::class);
    }
};
