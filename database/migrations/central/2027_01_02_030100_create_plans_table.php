<?php

declare(strict_types=1);

use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: the plans schools are on (rewrite plan §5.2, §6.3, D-185) and their limits. A limit row overrides the
 * default of its key (App\Platform\Plans\PlanLimitKey); a missing row means the default. Subscriptions come in R9.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->text('name');
            $table->decimal('price', 14, 2)->default(0);
            $table->text('period')->default(PlanPeriod::Yearly->value);
            $table->boolean('active')->default(true);
            $table->timestampsTz();
        });

        EnumCheck::add('plans', 'period', PlanPeriod::class);

        Schema::create('plan_limits', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('plan_id')->constrained('plans')->cascadeOnDelete();
            $table->text('key');
            $table->jsonb('value')->nullable();
            $table->timestampsTz();

            $table->unique(['plan_id', 'key']);
        });

        EnumCheck::add('plan_limits', 'key', PlanLimitKey::class);
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_limits');
        Schema::dropIfExists('plans');
    }
};
