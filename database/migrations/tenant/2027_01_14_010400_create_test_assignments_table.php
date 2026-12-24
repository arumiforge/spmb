<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\AssignmentStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: an applicant's current test seat (D-059, data dictionary C.6), at most one per registration. Written only by
 * App\Modules\Tes\Seats\SeatService. The seat number is unique within its session (a guard behind the session row
 * lock). `assigned_by` NULL means the automatic allocation; attendance (`attended_at`, `recorded_by`) is R15.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('session_id')->constrained('test_sessions')->restrictOnDelete();
            $table->smallInteger('seat_number')->nullable();
            $table->text('status')->default(AssignmentStatus::Pending->value);
            $table->timestampTz('attended_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->index(['session_id', 'status']);
            $table->unique(['session_id', 'seat_number']);
        });

        EnumCheck::add('test_assignments', 'status', AssignmentStatus::class);
        DB::statement(
            'ALTER TABLE test_assignments ADD CONSTRAINT test_assignments_seat_number_check CHECK (seat_number > 0)',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('test_assignments');
    }
};
