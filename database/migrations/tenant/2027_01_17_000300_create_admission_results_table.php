<?php

declare(strict_types=1);

use App\Modules\Pengumuman\Enums\PublicationStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the selection result of one applicant (D-156, data dictionary C.7), decided and approved by staff. The
 * applicant sees it only through a visible announcement it is attached to, so it has no publish time of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('announcement_id')->nullable()->constrained('announcements')->nullOnDelete();
            $table->foreignId('outcome_id')->constrained('result_outcomes')->restrictOnDelete();
            $table->foreignId('class_type_id')->nullable()->constrained('class_types')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->text('status')->default(PublicationStatus::Draft->value);
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();

            $table->index(['announcement_id', 'status']);
            $table->index('outcome_id');
        });

        EnumCheck::add('admission_results', 'status', PublicationStatus::class);
        DB::statement(<<<'SQL'
            ALTER TABLE admission_results ADD CONSTRAINT admission_results_status_check_dates CHECK (
                (status = 'draft' AND approved_at IS NULL AND published_at IS NULL)
                OR (status = 'approved' AND approved_at IS NOT NULL AND published_at IS NULL)
                OR (status = 'published' AND approved_at IS NOT NULL AND published_at IS NOT NULL AND announcement_id IS NOT NULL)
            )
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_results');
    }
};
