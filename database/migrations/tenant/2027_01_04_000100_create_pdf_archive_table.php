<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: archived PDF proofs (D-170, D-196). One immutable row per stored file on the school disk: what it is
 * (document type, optional subject), which server engine rendered it and its SHA-256, so a proof can be verified
 * later. No personal data: the path is a random token and the subject is only a type and a key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pdf_archive', function (Blueprint $table): void {
            $table->id();
            $table->string('document_type', 64);
            $table->string('subject_type')->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->string('engine', 16);
            $table->char('sha256', 64)->index();
            $table->string('path')->unique();
            $table->unsignedInteger('size');
            $table->string('created_by', 64)->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['document_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pdf_archive');
    }
};
