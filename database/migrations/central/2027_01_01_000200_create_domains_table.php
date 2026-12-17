<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: host names that resolve to a school (D-165, D-166). Hosts are stored lower case.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('host', 253)->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestampsTz();

            $table->index('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('domains');
    }
};
