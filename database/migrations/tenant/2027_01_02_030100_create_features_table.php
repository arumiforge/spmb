<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tenant: Laravel Pennant's feature values (D-185). Module switches are features named `module:<key>` scoped to
 * the school (App\Tenancy\Tasks\ScopePennantTask). Same columns as Pennant's own migration; `value` is jsonb.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('features', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('scope');
            $table->jsonb('value');
            $table->timestampsTz();

            $table->unique(['name', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
