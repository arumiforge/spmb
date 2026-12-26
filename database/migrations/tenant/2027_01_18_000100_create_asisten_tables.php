<?php

declare(strict_types=1);

use App\Modules\Asisten\Enums\AnswerKind;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the question log of Tanya Asisten (masked text, no IP and no visitor key) and the daily count of AI answers
 * (D-110, D-279). `asisten_usage` holds one row per visitor hash and one row `_site` for the whole school.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asisten_questions', function (Blueprint $table): void {
            $table->id();
            $table->text('question');
            $table->string('question_key', 191);
            $table->string('locale', 5)->default('id');
            $table->string('answered_by', 20);
            $table->foreignId('site_qna_item_id')->nullable()->constrained('site_qna_items')->nullOnDelete();
            $table->string('choice_id', 40)->nullable();
            $table->string('connection_name', 80)->nullable();
            $table->integer('tokens_in')->nullable();
            $table->integer('tokens_out')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['answered_by', 'question_key']);
            $table->index('created_at');
        });

        EnumCheck::add('asisten_questions', 'answered_by', AnswerKind::class);
        DB::statement("ALTER TABLE asisten_questions ADD CONSTRAINT asisten_questions_locale_check CHECK (locale IN ('id', 'en', 'ar'))");

        Schema::create('asisten_usage', function (Blueprint $table): void {
            $table->date('date');
            $table->string('visitor', 32);
            $table->integer('ai_count')->default(0);

            $table->primary(['date', 'visitor']);
        });

        DB::statement('ALTER TABLE asisten_usage ADD CONSTRAINT asisten_usage_ai_count_check CHECK (ai_count >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('asisten_usage');
        Schema::dropIfExists('asisten_questions');
    }
};
