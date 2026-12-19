<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Support\Database\AppendOnly;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: one current subscription per school and its append-only history (D-168, D-230).
 * - `ends_on` is the last paid (or trial) day, in the school's time zone.
 * - `status_since` is the day the current status began; the daily tick counts grace, read-only and suspended days
 *   from it (D-231), so a hold during an open wave (`held_since`, `hold_reason`) delays every later step.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        Schema::connection('central')->create('subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->unique()->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('plan_id')->nullable()->constrained('plans')->restrictOnDelete();
            $table->text('status');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('status_since');
            $table->date('held_since')->nullable();
            $table->text('hold_reason')->nullable();
            $table->timestampTz('ticked_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'ends_on']);
        });

        EnumCheck::add('subscriptions', 'status', SubscriptionStatus::class, 'central');

        Schema::connection('central')->create('subscription_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->text('type');
            $table->text('from_status')->nullable();
            $table->text('to_status')->nullable();
            $table->date('from_ends_on')->nullable();
            $table->date('to_ends_on')->nullable();
            $table->uuid('from_plan_id')->nullable();
            $table->uuid('to_plan_id')->nullable();
            $table->text('reason')->nullable();
            $table->text('actor');
            $table->text('actor_name')->nullable();
            $table->jsonb('details')->nullable();
            $table->timestampTz('created_at');

            $table->index(['subscription_id', 'created_at']);
        });

        EnumCheck::add('subscription_events', 'type', SubscriptionEventType::class, 'central');
        EnumCheck::add('subscription_events', 'from_status', SubscriptionStatus::class, 'central', nullable: true);
        EnumCheck::add('subscription_events', 'to_status', SubscriptionStatus::class, 'central', nullable: true);
        AppendOnly::revoke('subscription_events', 'central');
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('subscription_events');
        Schema::connection('central')->dropIfExists('subscriptions');
    }
};
