<?php

declare(strict_types=1);

use App\Platform\Audit\Contracts\AuditActorType;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;

/*
 * Central: a visitor without an account is its own audit actor type, `guest` (D-213), instead of the system actor
 * named "guest". Rebuilds the actor_type CHECK from the enum; a fresh database already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        EnumCheck::replace('central_audit_logs', 'actor_type', AuditActorType::class);
    }
};
