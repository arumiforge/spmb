<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: a public form being filled (D-241). The random token lives only in the applicant's session; the row keeps
 * its SHA-256. `data` holds the answers of the steps as encrypted JSON (drafts hold NIK). Rows past `expires_at` are
 * deleted with their uploads by `pendaftaran:drafts:prune`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_drafts', function (Blueprint $table): void {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('wave_id')->nullable()->constrained('registration_waves')->nullOnDelete();
            $table->foreignId('class_type_id')->nullable()->constrained('class_types')->nullOnDelete();
            $table->foreignId('form_definition_id')->nullable()->constrained('form_definitions')->nullOnDelete();
            $table->text('method')->nullable();
            $table->string('locale', 2)->default('id');
            $table->string('current_step', 40)->nullable();
            $table->text('data')->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });

        EnumCheck::add('registration_drafts', 'method', RegistrationMethod::class, nullable: true);
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_drafts');
    }
};
