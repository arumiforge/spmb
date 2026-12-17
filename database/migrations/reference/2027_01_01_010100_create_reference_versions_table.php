<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Reference (spmb_reference): which version of each shared reference list is loaded. The lists themselves
 * (regions, SD/MI schools) arrive with their import stage; this table keeps the folder migratable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_versions', function (Blueprint $table): void {
            $table->id();
            $table->text('dataset')->unique();
            $table->text('version');
            $table->timestampTz('imported_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_versions');
    }
};
