<?php

declare(strict_types=1);

use App\Modules\Tes\Enums\ComponentKind;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: what a school scores on the placement test (D-123, D-155, data dictionary C.6), per academic year. A
 * component is a number within a range (optionally with a weight) or one of a few choices such as A, B, C.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('code', 30);
            $table->text('name');
            $table->text('kind')->default(ComponentKind::Score->value);
            $table->decimal('min_score', 6, 2)->nullable();
            $table->decimal('max_score', 6, 2)->nullable();
            $table->decimal('weight', 5, 2)->nullable();
            $table->jsonb('grade_options')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->unique(['academic_year_id', 'code']);
        });

        EnumCheck::add('test_components', 'kind', ComponentKind::class);
        DB::statement(<<<'SQL'
            ALTER TABLE test_components
                ADD CONSTRAINT test_components_shape_check CHECK (
                    (kind = 'score' AND min_score IS NOT NULL AND max_score IS NOT NULL AND min_score < max_score AND grade_options IS NULL)
                    OR (kind = 'grade' AND min_score IS NULL AND max_score IS NULL AND weight IS NULL AND grade_options IS NOT NULL)
                ),
                ADD CONSTRAINT test_components_weight_check CHECK (weight IS NULL OR weight > 0)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('test_components');
    }
};
