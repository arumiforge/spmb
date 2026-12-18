<?php

declare(strict_types=1);

namespace App\Central\Billing\School\Http;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Payments\PaymentDecisions;
use App\Central\Billing\Payments\ProofStorage;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use App\Platform\Plans\Models\Plan;

/**
 * Props of the school's "Langganan" page (types in resources/js/pages/Langganan/types.ts). Only the current
 * school's rows; no Platform Admin names beyond "Tim portal", no internal notes of the Platform Admin.
 */
final readonly class LanggananPresenter
{
    public const int LIST_LIMIT = 24;

    public function __construct(private BillingClock $clock, private BillingSettings $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function page(School $school): array
    {
        $subscription = Subscription::query()->with('plan')->where('school_id', $school->id)->first();
        $invoices = Invoice::query()->where('school_id', $school->id)->latest('issued_on')->orderByDesc('id')->limit(self::LIST_LIMIT)->get();
        $payments = Payment::query()->with('invoice')->where('school_id', $school->id)->latest()->orderByDesc('id')->limit(self::LIST_LIMIT)->get();
        $open = $invoices->first(static fn (Invoice $invoice): bool => $invoice->status === InvoiceStatus::Unpaid);
        $pending = $subscription instanceof Subscription && PaymentDecisions::hasPending($subscription);
        $payable = $subscription instanceof Subscription && $subscription->status !== SubscriptionStatus::Archived && $subscription->plan instanceof Plan;

        return [
            'subscription' => $subscription instanceof Subscription ? $this->subscription($subscription) : null,
            'openInvoice' => $open instanceof Invoice ? $this->invoice($open) : null,
            'invoices' => $invoices->map($this->invoice(...))->values()->all(),
            'payments' => $payments->map($this->payment(...))->values()->all(),
            'hasPending' => $pending,
            'canOpenInvoice' => $payable && ! $open instanceof Invoice,
            'canPay' => $payable && ! $pending,
            'form' => [
                'amount' => $open instanceof Invoice ? $open->amount : ($subscription?->plan instanceof Plan ? $subscription->plan->price : ''),
                'methods' => array_map(static fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::cases()),
                'proofMaxKb' => $this->settings->proofMaxKilobytes(),
                'proofTypes' => array_keys(ProofStorage::TYPES),
            ],
            'today' => $this->clock->today($school)->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function subscription(Subscription $subscription): array
    {
        $plan = $subscription->plan;

        return [
            'status' => $subscription->status->value,
            'statusLabel' => LanggananCopy::get('page.status.'.$subscription->status->value.'.label'),
            'statusHint' => LanggananCopy::get('page.status.'.$subscription->status->value.'.hint'),
            'plan' => $plan?->name,
            'price' => $plan?->price,
            'period' => $plan === null ? null : LanggananCopy::get('page.period.'.$plan->period->value),
            'endsOn' => $subscription->ends_on->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function invoice(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'plan' => $invoice->plan_name,
            'periodStartsOn' => $invoice->period_starts_on->toDateString(),
            'periodEndsOn' => $invoice->period_ends_on->toDateString(),
            'amount' => $invoice->amount,
            'status' => $invoice->status->value,
            'statusLabel' => $invoice->status->label(),
            'issuedOn' => $invoice->issued_on->toDateString(),
            'dueOn' => $invoice->due_on->toDateString(),
            'pdfUrl' => route('langganan.dokumen.tagihan', ['invoice' => $invoice->id], false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'invoiceNumber' => $payment->invoice?->number,
            'amount' => $payment->amount,
            'paidOn' => $payment->paid_on->toDateString(),
            'method' => $payment->method->label(),
            'reference' => $payment->reference,
            'status' => $payment->status->value,
            'statusLabel' => $payment->status->label(),
            'rejectionReason' => $payment->status === PaymentStatus::Rejected ? $payment->rejection_reason : null,
            'receiptNumber' => $payment->receipt_number,
            'receiptUrl' => $payment->receipt_number === null ? null : route('langganan.dokumen.kuitansi', ['payment' => $payment->id], false),
            'extendedTo' => $payment->extended_to?->toDateString(),
            'sentAt' => $payment->created_at?->toIso8601String(),
        ];
    }
}
