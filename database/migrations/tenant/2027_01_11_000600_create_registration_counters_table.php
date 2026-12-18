<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: number counters per scope (`year:<academic_year_id>` or `all`; later receipts and invoices), read and
 * incremented with SELECT … FOR UPDATE inside the transaction that issues the number, so a rolled-back registration
 * uses no number (D-031, D-242). Not a PostgreSQL sequence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_counters', function (Blueprint $table): void {
            $table->string('scope', 40)->primary();
            $table->integer('last_number')->default(0);
            $table->timestampTz('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_counters');
    }
};
