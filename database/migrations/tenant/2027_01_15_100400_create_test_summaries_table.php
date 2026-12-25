<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ResultStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: one applicant's test totals (D-123, D-155, data dictionary C.6), computed from the active components, plus
 * the committee's own note. Never decides admission by itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_summaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->decimal('total', 8, 2)->nullable();
            $table->decimal('weighted_total', 8, 2)->nullable();
            $table->text('recommendation')->nullable();
            $table->text('status')->default(ResultStatus::Draft->value);
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
        });

        EnumCheck::add('test_summaries', 'status', ResultStatus::class);
    }

    public function down(): void
    {
        Schema::dropIfExists('test_summaries');
    }
};
