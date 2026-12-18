<?php

declare(strict_types=1);

use App\Central\Schools\Provisioning\RunStatus;
use App\Central\Schools\Provisioning\StepStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: provisioning of a school (D-203, D-219). One run per school; its steps keep status, times and a short
 * log line or error (never a password or other secret). `options` holds what the wizard asked for (preset, hosts,
 * Super Admin name and email, plan); `temporary_password` is the Super Admin's first password, encrypted, until the
 * Platform Admin who started the run reveals it once.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('provisioning_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            // No foreign key: Platform Admins are deactivated, never deleted, and the account migrations must stay
            // reversible on their own (AccountMigrationsTest rolls `platform_users` back with this table present).
            $table->unsignedBigInteger('started_by')->nullable();
            $table->string('status', 16)->default(RunStatus::Pending->value);
            $table->string('current_step', 40)->nullable();
            $table->jsonb('options');
            $table->text('temporary_password')->nullable();
            $table->timestampTz('password_revealed_at')->nullable();
            $table->timestampTz('invited_at')->nullable();
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->timestampsTz();

            $table->index('school_id');
            $table->index('started_by');
        });

        EnumCheck::add('provisioning_runs', 'status', RunStatus::class, 'central');

        Schema::connection('central')->create('provisioning_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('run_id')->constrained('provisioning_runs')->cascadeOnDelete();
            $table->string('key', 40);
            $table->unsignedSmallInteger('position');
            $table->string('status', 16)->default(StepStatus::Pending->value);
            $table->timestampTz('started_at')->nullable();
            $table->timestampTz('finished_at')->nullable();
            $table->string('message', 500)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestampsTz();

            $table->unique(['run_id', 'key']);
        });

        EnumCheck::add('provisioning_steps', 'status', StepStatus::class, 'central');
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('provisioning_steps');
        Schema::connection('central')->dropIfExists('provisioning_runs');
    }
};
