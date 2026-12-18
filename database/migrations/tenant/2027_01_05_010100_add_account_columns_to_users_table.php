<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: sign-in columns of a staff account (D-206, D-207, D-209). `username` is an optional second sign-in name
 * (unique per school); the two-factor columns are Fortify's (secret and recovery codes encrypted by the model);
 * `password_change_required` sends the user to "Ganti kata sandi" until a new password is chosen; staff are never
 * deleted, only deactivated (`deactivated_at`, D-208). `support_platform_user_id` marks the hidden support user of
 * one Platform Admin (D-209): no password sign-in, not in user lists or staff counts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 32)->nullable()->unique();
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestampTz('two_factor_confirmed_at')->nullable();
            $table->boolean('password_change_required')->default(false);
            $table->timestampTz('deactivated_at')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->unsignedBigInteger('support_platform_user_id')->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'username',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'password_change_required',
                'deactivated_at',
                'last_login_at',
                'support_platform_user_id',
            ]);
        });
    }
};
