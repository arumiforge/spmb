<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Tenant: the audit log also records the steps of an announcement, of a selection result (on the registration) and the
 * publishing of test scores (R17, D-156, D-273). Rebuilds the event CHECK from the enum.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('audit_logs', 'event', AuditEvent::class);
    }
};
