<?php

declare(strict_types=1);

use App\Central\Support\SupportSessionEndReason;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: one row per support session (D-209): a Platform Admin inside a school under a grant. Created with a
 * one-time hand-over token (only its SHA-256 hash is stored, valid until `handover_expires_at`); the school route
 * consumes it (sets `started_at`, clears the hash). The id is carried in the school session and in every audit row
 * of the session (`support_session_id`).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('support_grant_id')->constrained('support_grants')->cascadeOnDelete();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('platform_user_id')->constrained('platform_users');
            $table->string('handover_token_hash', 64)->nullable()->unique();
            $table->timestampTz('handover_expires_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestampTz('ended_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampsTz();

            $table->index(['school_id', 'ended_at']);
            $table->index(['platform_user_id', 'ended_at']);
        });

        EnumCheck::add('support_sessions', 'end_reason', SupportSessionEndReason::class, nullable: true);
    }

    public function down(): void
    {
        Schema::dropIfExists('support_sessions');
    }
};
