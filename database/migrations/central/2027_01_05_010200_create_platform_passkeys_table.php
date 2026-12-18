<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: passkeys of Platform Admins (D-207), the shape of laravel/passkeys' migration with a foreign key to
 * `platform_users` (model App\Central\Models\PlatformPasskey).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_passkeys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('platform_users')->cascadeOnDelete();
            $table->text('name');
            $table->string('credential_id')->unique();
            $table->jsonb('credential');
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampsTz();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_passkeys');
    }
};
