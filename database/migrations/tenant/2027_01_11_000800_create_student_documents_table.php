<?php

declare(strict_types=1);

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: one document type of a registration (D-118, D-240; data dictionary C.4) with its status and the current file
 * version. `current_version_id` gets its foreign key in the next migration, once `student_document_versions` exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->text('status')->default(StudentDocumentStatus::Belum->value);
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->timestampTz('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('receipt_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('verified_at')->nullable();
            $table->text('note')->nullable();
            $table->timestampsTz();

            $table->unique(['registration_id', 'document_type_id']);
            $table->index('student_id');
        });

        EnumCheck::add('student_documents', 'status', StudentDocumentStatus::class);
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
    }
};
