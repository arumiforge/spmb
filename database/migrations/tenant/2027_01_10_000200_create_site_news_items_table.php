<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: items of the news ticker on every public page (D-103, D-235), shown while `site.ticker.enabled` is on.
 * One row per short message with an optional link and an optional date window (`starts_on`/`ends_on`, dates in the
 * school's time zone, both inclusive). Kept from the previous system, so translations stay in `text_en` / `text_ar`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_news_items', function (Blueprint $table): void {
            $table->id();
            $table->text('text');
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->text('url')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE site_news_items ADD CONSTRAINT site_news_items_dates_check CHECK (ends_on IS NULL OR starts_on IS NULL OR ends_on >= starts_on)');
        DB::statement('ALTER TABLE site_news_items ADD CONSTRAINT site_news_items_text_length_check CHECK (char_length(text) <= 200)');
    }

    public function down(): void
    {
        Schema::dropIfExists('site_news_items');
    }
};
