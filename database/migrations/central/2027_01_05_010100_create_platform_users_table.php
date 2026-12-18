<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: Platform Admin accounts (Arumi Studios, D-167, D-206), signed in with the `platform` guard on central
 * hosts only. Same sign-in columns as a school's `users` (D-207); never deleted, only deactivated. Their password
 * reset tokens live in `platform_password_reset_tokens`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_users', function (Blueprint $table): void {
            $table->id();
            $table->text('name');
            $table->string('email')->unique();
            $table->string('username', 32)->nullable()->unique();
            $table->string('password');
            $table->rememberToken();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestampTz('two_factor_confirmed_at')->nullable();
            $table->boolean('password_change_required')->default(false);
            $table->timestampTz('deactivated_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('platform_password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestampTz('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_password_reset_tokens');
        Schema::dropIfExists('platform_users');
    }
};
