<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ResultStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: one applicant's value for one test component (D-123, D-155, data dictionary C.6). Only a draft may be empty
 * (a value staff cleared again). `session_id` is where the value was entered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('component_id')->constrained('test_components')->restrictOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('test_sessions')->nullOnDelete();
            $table->decimal('score', 6, 2)->nullable();
            $table->text('grade')->nullable();
            $table->text('note')->nullable();
            $table->text('status')->default(ResultStatus::Draft->value);
            $table->smallInteger('version')->default(1);
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->unique(['registration_id', 'component_id']);
            $table->index('component_id');
            $table->index(['session_id', 'status']);
        });

        EnumCheck::add('test_results', 'status', ResultStatus::class);
        DB::statement(<<<'SQL'
            ALTER TABLE test_results
                ADD CONSTRAINT test_results_value_check CHECK (score IS NULL OR grade IS NULL),
                ADD CONSTRAINT test_results_approved_check CHECK (
                    status = 'draft' OR (approved_at IS NOT NULL AND (score IS NOT NULL OR grade IS NOT NULL))
                ),
                ADD CONSTRAINT test_results_version_check CHECK (version >= 1)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('test_results');
    }
};
