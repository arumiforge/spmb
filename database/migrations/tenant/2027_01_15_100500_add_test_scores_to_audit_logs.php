<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Tenant: the audit log also records `score_entered`, `score_approved` and `score_reopened` (on the registration), one
 * event per applicant (R15b, D-155). Rebuilds the event CHECK from the enum; a fresh database already has them.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('audit_logs', 'event', AuditEvent::class);
    }
};
