<?php

declare(strict_types=1);

use App\Support\Database\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant, append-only, never deleted: each statement the applicant answered at submit, with a snapshot of its code,
 * text and version (D-116, D-240; data dictionary C.3). A registration with consent records cannot be deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->foreignId('statement_id')->nullable()->constrained('class_statements')->nullOnDelete();
            $table->string('statement_code', 40);
            $table->text('text');
            $table->smallInteger('version');
            $table->boolean('answer');
            $table->timestampTz('answered_at');
            $table->ipAddress('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('registration_id');
        });

        AppendOnly::revoke('consent_records');
    }

    public function down(): void
    {
        Schema::dropIfExists('consent_records');
    }
};
