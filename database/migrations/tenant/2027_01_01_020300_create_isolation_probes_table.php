<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: a tiny table the isolation suite (tests/Isolation) writes to prove that one school's rows are never
 * visible from another school. Holds no real data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('isolation_probes', function (Blueprint $table): void {
            $table->id();
            $table->text('label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('isolation_probes');
    }
};
