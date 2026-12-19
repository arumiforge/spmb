<?php

declare(strict_types=1);

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\ReminderReason;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Support\Database\EnumCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Central: invoices, payments, payment proofs, the number counters and the reminders sent (D-230, D-233, D-234).
 * - Invoice and receipt numbers come from `billing_counters` (one row per kind and year, locked while counting).
 * - Archived PDFs live in the school's own `pdf_archive` (R4); the ids are kept here without a foreign key because
 *   that table is in the school database.
 * - A proof file lives on the school's own storage (`schools/<uuid>/…`); the row keeps its path, type, size and hash.
 * - `subscription_reminders` is unique per (subscription, day): at most one reminder a day.
 */
return new class extends Migration
{
    protected $connection = 'central';

    public function up(): void
    {
        $schema = Schema::connection('central');

        $schema->create('billing_counters', function (Blueprint $table): void {
            $table->text('key')->primary();
            $table->unsignedBigInteger('value')->default(0);
            $table->timestampTz('updated_at')->nullable();
        });

        $schema->create('subscription_invoices', function (Blueprint $table): void {
            $table->id();
            $table->text('number')->unique();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignUuid('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->text('plan_name');
            $table->text('period');
            $table->date('period_starts_on');
            $table->date('period_ends_on');
            $table->decimal('amount', 14, 2);
            $table->text('status')->default(InvoiceStatus::Unpaid->value);
            $table->date('issued_on');
            $table->date('due_on');
            $table->timestampTz('paid_at')->nullable();
            $table->unsignedBigInteger('pdf_archive_id')->nullable();
            $table->text('created_by');
            $table->timestampsTz();

            $table->index(['school_id', 'issued_on']);
            $table->index(['status', 'due_on']);
        });

        EnumCheck::add('subscription_invoices', 'status', InvoiceStatus::class, 'central');

        $schema->create('subscription_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('subscription_invoices')->nullOnDelete();
            $table->text('source');
            $table->text('method');
            $table->decimal('amount', 14, 2);
            $table->date('paid_on');
            $table->text('reference')->nullable();
            $table->text('note')->nullable();
            $table->text('status')->default(PaymentStatus::Pending->value);
            $table->text('submitted_by');
            $table->text('submitted_by_name')->nullable();
            $table->text('decided_by')->nullable();
            $table->text('decided_by_name')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('receipt_number')->nullable()->unique();
            $table->unsignedBigInteger('receipt_pdf_archive_id')->nullable();
            $table->date('extended_from')->nullable();
            $table->date('extended_to')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index(['school_id', 'created_at']);
        });

        EnumCheck::add('subscription_payments', 'source', PaymentSource::class, 'central');
        EnumCheck::add('subscription_payments', 'method', PaymentMethod::class, 'central');
        EnumCheck::add('subscription_payments', 'status', PaymentStatus::class, 'central');

        $schema->create('subscription_payment_proofs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('subscription_payments')->cascadeOnDelete();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->text('path');
            $table->text('original_name');
            $table->text('mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64);
            $table->timestampTz('created_at');
        });

        $schema->create('subscription_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->date('sent_on');
            $table->text('reason');
            $table->smallInteger('days_before')->nullable();
            $table->text('status')->nullable();
            $table->jsonb('channels');
            $table->timestampTz('created_at');

            $table->unique(['subscription_id', 'sent_on']);
        });

        EnumCheck::add('subscription_reminders', 'reason', ReminderReason::class, 'central');
        EnumCheck::add('subscription_reminders', 'status', SubscriptionStatus::class, 'central', nullable: true);
    }

    public function down(): void
    {
        $schema = Schema::connection('central');
        $schema->dropIfExists('subscription_reminders');
        $schema->dropIfExists('subscription_payment_proofs');
        $schema->dropIfExists('subscription_payments');
        $schema->dropIfExists('subscription_invoices');
        $schema->dropIfExists('billing_counters');
    }
};
