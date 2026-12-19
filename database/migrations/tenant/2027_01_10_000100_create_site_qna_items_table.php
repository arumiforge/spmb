<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: questions and answers of the public "Tanya jawab" page (D-072, D-235), shown when `site.qna.enabled` is on.
 * Kept from the previous system, so translations stay in `<col>_en` / `<col>_ar` columns (D-187); English and Arabic
 * fall back to Indonesian. `answer` is plain text with simple line breaks (rendered safely, never raw HTML). The
 * admin page is R16; the order is manual (`sort_order`, D-152).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_qna_items', function (Blueprint $table): void {
            $table->id();
            $table->text('topic');
            $table->text('topic_en')->nullable();
            $table->text('topic_ar')->nullable();
            $table->text('question');
            $table->text('question_en')->nullable();
            $table->text('question_ar')->nullable();
            $table->text('answer');
            $table->text('answer_en')->nullable();
            $table->text('answer_ar')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('CREATE INDEX site_qna_items_published_order_index ON site_qna_items (sort_order, id) WHERE is_published AND deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('site_qna_items');
    }
};
