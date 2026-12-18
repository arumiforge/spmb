<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: what the "Paket" pages need on top of R2's plans (D-230): a description for the school's page and the
 * moment a plan was retired. A retired plan (`active` false, `retired_at` set) keeps its subscriptions but cannot be
 * chosen for new ones.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->table('plans', function (Blueprint $table): void {
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestampTz('retired_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->table('plans', function (Blueprint $table): void {
            $table->dropColumn(['description', 'sort_order', 'retired_at']);
        });
    }
};
