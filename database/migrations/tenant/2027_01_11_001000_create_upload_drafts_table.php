<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: files uploaded while the form is a draft (D-241, D-244), one per document type. Deleted with the draft
 * (CASCADE); the files under `drafts/<draft id>/` are removed by the clean-up commands. Moved into
 * `student_document_versions` at submit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upload_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_draft_id')->constrained('registration_drafts')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->cascadeOnDelete();
            $table->text('file_path');
            $table->text('original_name');
            $table->text('mime');
            $table->bigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['registration_draft_id', 'document_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('upload_drafts');
    }
};
