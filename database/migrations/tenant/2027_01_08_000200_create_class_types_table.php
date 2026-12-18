<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: classes an applicant can choose (D-115, D-224). `code` 0–9 is the `{K}` token of the registration number
 * (D-226), unique among rows not deleted. Translated text in the kept-table style (`<col>_en`, `<col>_ar`, D-187).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_types', function (Blueprint $table): void {
            $table->id();
            $table->smallInteger('code');
            $table->text('name');
            $table->text('name_en')->nullable();
            $table->text('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE class_types ADD CONSTRAINT class_types_code_check CHECK (code BETWEEN 0 AND 9)');
        DB::statement('CREATE UNIQUE INDEX class_types_code_unique ON class_types (code) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('class_types');
    }
};
