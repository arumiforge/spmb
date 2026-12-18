<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Reference: administrative regions of Indonesia (D-111, D-211): provinces, regencies and cities, districts and
 * villages, keyed by their Kemendagri code (`33`, `33.19`, `33.19.01`, `33.19.01.2001`). Shared by every school,
 * written only by `php artisan referensi:import` (rewrite plan §6.3). Public data, no personal data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table): void {
            $table->text('code')->primary();
            $table->text('parent_code')->nullable()->index();
            $table->smallInteger('level');
            $table->text('name');
            $table->text('search_name');
            $table->text('version');

            $table->index(['level', 'parent_code']);
        });

        DB::statement('ALTER TABLE regions ADD CONSTRAINT regions_level_check CHECK (level BETWEEN 1 AND 4)');
        DB::statement('CREATE INDEX regions_search_name_trgm ON regions USING gin (search_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
