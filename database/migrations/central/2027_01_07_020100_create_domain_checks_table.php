<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: history of a domain's checklist runs (D-166, D-220). `results` holds one entry per checklist item
 * (key, state ok/failed/skipped, hint); only the newest runs per domain are kept (DomainChecker::KEEP).
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('domain_checks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('domain_id')->constrained('domains')->cascadeOnDelete();
            $table->jsonb('results');
            $table->boolean('ok');
            $table->timestampTz('checked_at');
            $table->index(['domain_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('domain_checks');
    }
};
