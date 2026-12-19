<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: the rooms a placement test is held in (D-059, data dictionary C.6). The capacity is the default quota of a
 * session in the room; the location (building, floor) is shown to applicants. A room in use is never deleted, only
 * soft deleted or switched off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_rooms', function (Blueprint $table): void {
            $table->id();
            $table->text('name');
            $table->smallInteger('capacity');
            $table->text('location')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement('ALTER TABLE test_rooms ADD CONSTRAINT test_rooms_capacity_check CHECK (capacity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('test_rooms');
    }
};
