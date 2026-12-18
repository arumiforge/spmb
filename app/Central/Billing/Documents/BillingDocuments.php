<?php

declare(strict_types=1);

namespace App\Central\Billing\Documents;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Plans\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Invoices and receipts of a subscription (D-233). `openInvoice()` returns the school's unpaid invoice or issues one
 * for the next period of its plan; `issueReceipt()` gives a confirmed payment its receipt number once. Numbers come
 * from the central BillingCounter: `INV-<year>-<000001>` and `KWT-<year>-<000001>`, counted per year.
 *
 * PDFs (stage R9, wave 2) are added here: the invoice and the receipt are rendered through PdfRenderer and archived
 * with PdfArchiver in the school's archive; the archive ids are stored on the rows.
 */
final readonly class BillingDocuments
{
    public function __construct(
        private BillingCounter $counter,
        private BillingSettings $settings,
        private AuditActorResolver $actors,
    ) {}

    public function openInvoice(Subscription $subscription, CarbonImmutable $today): Invoice
    {
        return DB::connection('central')->transaction(function () use ($subscription, $today): Invoice {
            Subscription::query()->whereKey($subscription->id)->lockForUpdate()->first();

            $open = Invoice::query()
                ->where('subscription_id', $subscription->id)
                ->where('status', InvoiceStatus::Unpaid)
                ->orderByDesc('id')
                ->first();

            if ($open instanceof Invoice) {
                return $open;
            }

            $plan = $subscription->plan;

            if (! $plan instanceof Plan) {
                throw new InvalidArgumentException('The subscription has no plan to invoice.');
            }

            $base = $subscription->ends_on->lessThan($today) ? $today->subDay() : $subscription->ends_on;

            return Invoice::query()->create([
                'number' => $this->number('INV', $today),
                'school_id' => $subscription->school_id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'period' => $plan->period,
                'period_starts_on' => $base->addDay(),
                'period_ends_on' => $plan->period->advance($base),
                'amount' => $plan->price,
                'status' => InvoiceStatus::Unpaid,
                'issued_on' => $today,
                'due_on' => $today->addDays($this->settings->invoiceDueDays()),
                'created_by' => $this->actors->current()->key(),
            ]);
        });
    }

    public function issueReceipt(Payment $payment, CarbonImmutable $today): Payment
    {
        if ($payment->receipt_number === null) {
            $payment->receipt_number = $this->number('KWT', $today);
            $payment->save();
        }

        return $payment;
    }

    private function number(string $prefix, CarbonImmutable $today): string
    {
        $year = $today->format('Y');

        return sprintf('%s-%s-%06d', $prefix, $year, $this->counter->next(strtolower($prefix).':'.$year));
    }
}
