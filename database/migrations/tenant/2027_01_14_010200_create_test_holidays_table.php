<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: days without placement tests (D-059, data dictionary C.6). No session is generated or filled on a holiday.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->unique();
            $table->text('note')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_holidays');
    }
};
