<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: one placement test session, a room on a date between two clock times of the school (D-059, data
 * dictionary C.6). `wave_id` NULL means every wave; the quota defaults to the room capacity. An inactive session takes
 * no new seats; a session with seats is switched off, never deleted (the seats restrict the delete).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('wave_id')->nullable()->constrained('registration_waves')->nullOnDelete();
            $table->date('test_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->foreignId('room_id')->index()->constrained('test_rooms')->restrictOnDelete();
            $table->smallInteger('quota');
            $table->text('label')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['academic_year_id', 'test_date', 'starts_at']);
        });

        DB::statement('ALTER TABLE test_sessions ADD CONSTRAINT test_sessions_quota_check CHECK (quota >= 0)');
        DB::statement('ALTER TABLE test_sessions ADD CONSTRAINT test_sessions_time_check CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('test_sessions');
    }
};
