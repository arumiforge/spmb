<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Enums\FormStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: versions of the applicant form (D-228). `definition` holds steps → sections → fields (shape in
 * App\Modules\Pengaturan\Forms\FormDefinitionValidator). One draft at a time (kept by SaveFormDraft) and at most one
 * published version (partial unique index); earlier published versions are archived, never deleted, so applicants keep
 * the version they used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_definitions', function (Blueprint $table): void {
            $table->id();
            $table->smallInteger('version')->unique();
            $table->text('status')->default(FormStatus::Draft->value);
            $table->jsonb('definition');
            $table->timestampTz('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });

        EnumCheck::add('form_definitions', 'status', FormStatus::class);
        DB::statement("CREATE UNIQUE INDEX form_definitions_published_unique ON form_definitions (status) WHERE status = 'published'");
        DB::statement("CREATE UNIQUE INDEX form_definitions_draft_unique ON form_definitions (status) WHERE status = 'draft'");
    }

    public function down(): void
    {
        Schema::dropIfExists('form_definitions');
    }
};
