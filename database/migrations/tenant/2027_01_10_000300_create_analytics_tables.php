<?php

declare(strict_types=1);

use App\Modules\Analitik\Enums\BreakdownDimension;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: visitor numbers of the public website per day (D-106, D-149, D-236). Only totals, never a person: no IP,
 * browser string, cookie or hash is stored here (the daily-salted visitor hashes live only in Valkey and expire).
 * Written in batches by App\Modules\Analitik\Jobs\FlushVisits (additive upserts), read by the footer counter and the
 * admin page (R16). `date` is the day in the school's time zone.
 *
 * - analytics_daily: page views and unique visitors per day.
 * - analytics_daily_breakdowns: page views per day split by page path, referrer host, device type or language.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_daily', function (Blueprint $table): void {
            $table->date('date')->primary();
            $table->integer('page_views')->default(0);
            $table->integer('visitors')->default(0);
            $table->timestampTz('updated_at')->nullable();
        });

        DB::statement('ALTER TABLE analytics_daily ADD CONSTRAINT analytics_daily_counts_check CHECK (page_views >= 0 AND visitors >= 0)');

        Schema::create('analytics_daily_breakdowns', function (Blueprint $table): void {
            $table->date('date');
            $table->text('dimension');
            $table->text('value');
            $table->integer('views')->default(0);
            $table->primary(['date', 'dimension', 'value']);
        });

        EnumCheck::add('analytics_daily_breakdowns', 'dimension', BreakdownDimension::class);
        DB::statement('ALTER TABLE analytics_daily_breakdowns ADD CONSTRAINT analytics_daily_breakdowns_value_check CHECK (char_length(value) BETWEEN 1 AND 191 AND views >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_breakdowns');
        Schema::dropIfExists('analytics_daily');
    }
};
