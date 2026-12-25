<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ResultStatus;
use App\Support\Database\AppendOnly;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant, append-only: every state a test result has had (D-123, D-155, data dictionary C.6), one row per version.
 * `reason` is filled when an approved value is opened again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_result_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('test_result_id')->constrained('test_results')->cascadeOnDelete();
            $table->smallInteger('version');
            $table->decimal('score', 6, 2)->nullable();
            $table->text('grade')->nullable();
            $table->text('status');
            $table->text('note')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['test_result_id', 'version']);
        });

        EnumCheck::add('test_result_versions', 'status', ResultStatus::class);
        AppendOnly::revoke('test_result_versions');
    }

    public function down(): void
    {
        Schema::dropIfExists('test_result_versions');
    }
};
