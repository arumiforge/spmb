<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Support\Database\AppendOnly;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant, append-only: every change of an applicant's test seat (D-059, data dictionary C.6), the source of the
 * scheduling history. The session ids are kept without a foreign key so the log outlives a deleted session.
 * `changed_by` NULL means the system (automatic allocation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_schedule_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->unsignedBigInteger('from_session_id')->nullable();
            $table->unsignedBigInteger('to_session_id')->nullable();
            $table->text('kind');
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['registration_id', 'id']);
            $table->index('created_at');
        });

        EnumCheck::add('test_schedule_changes', 'kind', ScheduleChangeKind::class);
        AppendOnly::revoke('test_schedule_changes');
    }

    public function down(): void
    {
        Schema::dropIfExists('test_schedule_changes');
    }
};
