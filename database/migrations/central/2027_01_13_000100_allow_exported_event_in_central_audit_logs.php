<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Central: the `exported` audit event for downloads of applicant lists (the Data Pendaftar export, D-252). Rebuilds
 * the event CHECK from the enum; a fresh database already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('central_audit_logs', 'event', AuditEvent::class);
    }
};
