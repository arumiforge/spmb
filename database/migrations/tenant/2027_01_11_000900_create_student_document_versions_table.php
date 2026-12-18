<?php

declare(strict_types=1);

use App\Support\Database\AppendOnly;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant, append-only: every file uploaded for a student document (D-118, D-244; data dictionary C.4). Files live on
 * the private school disk, never public. Also adds `student_documents.current_version_id` → this table (SET NULL).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_document_id')->constrained('student_documents')->cascadeOnDelete();
            $table->text('file_path');
            $table->text('original_name');
            $table->text('mime');
            $table->bigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();

            $table->index('student_document_id');
        });

        Schema::table('student_documents', function (Blueprint $table): void {
            $table->foreign('current_version_id')->references('id')->on('student_document_versions')->nullOnDelete();
        });

        AppendOnly::revoke('student_document_versions');
    }

    public function down(): void
    {
        Schema::table('student_documents', function (Blueprint $table): void {
            $table->dropForeign(['current_version_id']);
        });

        Schema::dropIfExists('student_document_versions');
    }
};
