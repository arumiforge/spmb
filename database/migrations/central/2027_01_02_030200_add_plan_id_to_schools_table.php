<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: the plan a school is on (D-185). Null means the default "Dasar" limits (rewrite plan §5.2). A plan that
 * schools use cannot be deleted; it is switched off (`plans.active`) instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->foreignUuid('plan_id')->nullable()->constrained('plans')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('plan_id');
        });
    }
};
