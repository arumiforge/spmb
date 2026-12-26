<?php

declare(strict_types=1);

use App\Central\Ai\AiProvider;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Central: the AI connections of Tanya Asisten (D-110, D-278), managed by a Platform Admin and shared by all schools.
 * `api_key` is encrypted; `used_seq` drives the round robin, `rested_until` the rest after a failure.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('ai_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('provider', 30);
            $table->text('base_url')->nullable();
            $table->string('model', 120);
            $table->text('api_key')->nullable();
            $table->smallInteger('timeout_seconds')->default(15);
            $table->smallInteger('max_tokens')->default(500);
            $table->decimal('temperature', 3, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->bigInteger('used_seq')->default(0);
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampTz('rested_until')->nullable();
            $table->timestampTz('last_error_at')->nullable();
            $table->string('last_error', 300)->nullable();
            $table->timestampsTz();
        });

        EnumCheck::add('ai_connections', 'provider', AiProvider::class, 'central');
        DB::connection('central')->statement('ALTER TABLE ai_connections ADD CONSTRAINT ai_connections_limits_check CHECK (timeout_seconds BETWEEN 5 AND 30 AND max_tokens BETWEEN 50 AND 4000)');
        DB::connection('central')->statement("ALTER TABLE ai_connections ADD CONSTRAINT ai_connections_base_url_check CHECK (base_url IS NULL OR base_url LIKE 'https://%')");
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('ai_connections');
    }
};
