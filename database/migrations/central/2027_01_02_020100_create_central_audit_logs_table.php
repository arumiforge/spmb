<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Support\Database\AppendOnly;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: the audit log of the central app (D-184), append-only. Changes to central and reference records and to
 * platform and plan settings. `school_id` names the school a change concerns (no foreign key: rows outlive a school).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('central_audit_logs', function (Blueprint $table): void {
            $table->bigInteger('id')->generatedAs()->always()->primary();
            $table->uuid('school_id')->nullable();
            $table->text('event');
            $table->text('auditable_type');
            $table->text('auditable_id')->nullable();
            $table->jsonb('old_values')->nullable();
            $table->jsonb('new_values')->nullable();
            $table->text('actor_type');
            $table->text('actor_id')->nullable();
            $table->text('actor_name')->nullable();
            $table->text('support_session_id')->nullable();
            $table->text('request_id')->nullable();
            $table->ipAddress()->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
            $table->index(['actor_type', 'actor_id']);
            $table->index(['school_id', 'created_at']);
        });

        EnumCheck::add('central_audit_logs', 'event', AuditEvent::class);
        EnumCheck::add('central_audit_logs', 'actor_type', AuditActorType::class);
        AppendOnly::revoke('central_audit_logs');
    }

    public function down(): void
    {
        Schema::dropIfExists('central_audit_logs');
    }
};
