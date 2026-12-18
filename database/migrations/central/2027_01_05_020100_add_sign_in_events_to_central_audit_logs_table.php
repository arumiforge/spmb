<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Central: the audit log also records sign-in and sign-out (`signed_in`, `signed_out`, R5, D-206).
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('central_audit_logs', 'event', AuditEvent::class);
    }
};
