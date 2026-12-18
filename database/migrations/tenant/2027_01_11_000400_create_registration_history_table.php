<?php

declare(strict_types=1);

use App\Support\Database\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant, append-only: every change of a registration's class, wave or area status (D-240, data dictionary C.3).
 * `changed_by` NULL means the applicant or the system.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->text('area');
            $table->text('from_value')->nullable();
            $table->text('to_value')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['registration_id', 'created_at']);
        });

        AppendOnly::revoke('registration_history');
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_history');
    }
};
