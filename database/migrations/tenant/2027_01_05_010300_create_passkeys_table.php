<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: passkeys of staff accounts (D-207), the shape of laravel/passkeys' migration with a foreign key to
 * `users` (model App\Auth\Passkeys\SchoolPasskey). Platform Admin passkeys live in central `platform_passkeys`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passkeys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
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
        Schema::dropIfExists('passkeys');
    }
};
