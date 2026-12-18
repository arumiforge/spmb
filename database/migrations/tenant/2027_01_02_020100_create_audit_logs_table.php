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
 * Tenant: the school's audit log (D-184), append-only. One row per change of an audited record or school setting;
 * sensitive values are stored as "diubah", income never (D-126, D-161).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->bigInteger('id')->generatedAs()->always()->primary();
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
        });

        EnumCheck::add('audit_logs', 'event', AuditEvent::class);
        EnumCheck::add('audit_logs', 'actor_type', AuditActorType::class);
        AppendOnly::revoke('audit_logs');
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
