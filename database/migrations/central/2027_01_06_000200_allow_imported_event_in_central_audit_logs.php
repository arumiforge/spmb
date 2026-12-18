<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Central: the `imported` audit event for bulk loads from a bundled list (the reference import, D-211). Rebuilds
 * the event CHECK from the enum; a fresh database already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('central_audit_logs', 'event', AuditEvent::class);
    }
};
