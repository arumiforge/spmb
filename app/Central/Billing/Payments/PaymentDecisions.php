<?php

declare(strict_types=1);

namespace App\Central\Billing\Payments;

use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActorResolver;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Subscription payments (D-233): a school's Super Admin sends one with a proof, a Platform Admin records one by hand,
 * and a Platform Admin confirms or rejects it. A subscription has at most one pending payment at a time (checked
 * with the subscription row locked). Each payment belongs to the subscription's open invoice (opened when there is
 * none). Every row is audited through AuditsChanges; actors are audit actor keys, never foreign keys.
 *
 * Confirming is one central transaction: the payment is confirmed (who, when, the end date before and after), the
 * invoice is paid, the subscription is extended by one period of its plan (SubscriptionChanges::extendByPeriod) and
 * the receipt is numbered (BillingDocuments::issueReceipt); PaymentConfirmed is dispatched after the commit.
 */
final readonly class PaymentDecisions
{
    public function __construct(
        private BillingDocuments $documents,
        private SubscriptionChanges $changes,
        private BillingClock $clock,
        private AuditActorResolver $actors,
        private ProofStorage $proofs,
    ) {}

    /**
     * The school's own payment with its proof. The file is written first and removed again when the row cannot be
     * saved (for example a second pending payment).
     *
     * @throws PaymentRefused `pending`
     */
    public function submit(Subscription $subscription, PaymentInput $input, UploadedFile $proof): Payment
    {
        $school = $subscription->school;
        $stored = $this->proofs->put($school, $proof);

        try {
            return DB::connection('central')->transaction(function () use ($subscription, $input, $stored): Payment {
                $payment = $this->create($subscription, PaymentSource::School, $input);
                $this->proofs->attach($payment, $stored);

                return $payment;
            });
        } catch (Throwable $exception) {
            $this->proofs->delete($school, $stored['path']);

            throw $exception;
        }
    }

    /**
     * A payment the Platform Admin records by hand (no proof); with `$confirm` it is confirmed at once.
     *
     * @throws PaymentRefused `pending`
     */
    public function record(Subscription $subscription, PaymentInput $input, bool $confirm, ?string $reason = null): Payment
    {
        return DB::connection('central')->transaction(function () use ($subscription, $input, $confirm, $reason): Payment {
            $payment = $this->create($subscription, PaymentSource::Platform, $input);

            return $confirm ? $this->confirm($payment, $reason) : $payment;
        });
    }

    /**
     * @throws PaymentRefused `decided` when the payment is no longer pending
     */
    public function confirm(Payment $payment, ?string $reason = null): Payment
    {
        return DB::connection('central')->transaction(function () use ($payment, $reason): Payment {
            $payment = $this->lockPending($payment);
            $subscription = Subscription::query()->whereKey($payment->subscription_id)->lockForUpdate()->firstOrFail();
            $school = School::query()->findOrFail($payment->school_id);
            $today = $this->clock->today($school);
            $actor = $this->actors->current();
            $from = $subscription->ends_on;

            $to = $this->changes->extendByPeriod(
                $subscription,
                $reason ?? 'Pembayaran diterima',
                $today,
                ['payment_id' => $payment->id, 'invoice_id' => $payment->invoice_id],
            );

            $payment->fill([
                'status' => PaymentStatus::Confirmed,
                'decided_by' => $actor->key(),
                'decided_by_name' => $actor->name,
                'decided_at' => CarbonImmutable::now(),
                'rejection_reason' => null,
                'extended_from' => $from,
                'extended_to' => $to,
            ])->save();

            $invoice = $payment->invoice;

            if ($invoice instanceof Invoice && $invoice->status === InvoiceStatus::Unpaid) {
                $invoice->fill(['status' => InvoiceStatus::Paid, 'paid_at' => CarbonImmutable::now()])->save();
            }

            $payment = $this->documents->issueReceipt($payment, $today);
            event(new PaymentConfirmed($payment));

            return $payment;
        });
    }

    /**
     * @throws PaymentRefused `decided` when the payment is no longer pending
     */
    public function reject(Payment $payment, string $reason): Payment
    {
        return DB::connection('central')->transaction(function () use ($payment, $reason): Payment {
            $payment = $this->lockPending($payment);
            $actor = $this->actors->current();

            $payment->fill([
                'status' => PaymentStatus::Rejected,
                'decided_by' => $actor->key(),
                'decided_by_name' => $actor->name,
                'decided_at' => CarbonImmutable::now(),
                'rejection_reason' => $reason,
            ])->save();

            return $payment;
        });
    }

    public static function hasPending(Subscription $subscription): bool
    {
        return Payment::query()
            ->where('subscription_id', $subscription->id)
            ->where('status', PaymentStatus::Pending)
            ->exists();
    }

    private function create(Subscription $subscription, PaymentSource $source, PaymentInput $input): Payment
    {
        $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

        if (self::hasPending($locked)) {
            throw new PaymentRefused('pending');
        }

        $invoice = $this->documents->openInvoice($locked, $this->clock->today($locked->school));
        $actor = $this->actors->current();

        return Payment::query()->create([
            'school_id' => $locked->school_id,
            'subscription_id' => $locked->id,
            'invoice_id' => $invoice->id,
            'source' => $source,
            'method' => $input->method,
            'amount' => $input->amount,
            'paid_on' => $input->paidOn,
            'reference' => $input->reference,
            'note' => $input->note,
            'status' => PaymentStatus::Pending,
            'submitted_by' => $actor->key(),
            'submitted_by_name' => $actor->name,
        ]);
    }

    private function lockPending(Payment $payment): Payment
    {
        $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

        if ($locked->status !== PaymentStatus::Pending) {
            throw new PaymentRefused('decided');
        }

        return $locked;
    }
}
