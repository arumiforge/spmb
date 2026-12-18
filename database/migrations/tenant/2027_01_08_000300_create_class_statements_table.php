<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: statements an applicant ticks (D-116, D-224), for one class or (class_type_id NULL) for every class.
 * `version` goes up whenever `text` changes, so consent records (R11) name the wording that was agreed to. `code` is
 * unique per class, the NULL class included (NULLS NOT DISTINCT), among rows not deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_statements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_type_id')->nullable()->constrained('class_types')->restrictOnDelete();
            $table->string('code', 40);
            $table->text('text');
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->smallInteger('version')->default(1);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->default(0);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('CREATE UNIQUE INDEX class_statements_class_type_id_code_unique ON class_statements (class_type_id, code) NULLS NOT DISTINCT WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('class_statements');
    }
};
