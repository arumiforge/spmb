<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: platform settings stored by Super Admin (rewrite plan §5.1, D-183). Only keys from the settings catalogue;
 * a missing row means the catalogue default. Secret values are encrypted with the app key (`encrypted` is true and
 * `value` holds the cipher text as a JSON string). `updated_by` is the audit actor array of the last change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->text('key')->primary();
            $table->jsonb('value')->nullable();
            $table->boolean('encrypted')->default(false);
            $table->jsonb('updated_by')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
    }
};
