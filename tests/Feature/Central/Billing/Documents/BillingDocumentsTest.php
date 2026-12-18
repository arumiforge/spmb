<?php

declare(strict_types=1);

use App\Central\Billing\Documents\BillingCounter;
use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Tests\Support\BillingFixtures;

/**
 * Invoice and receipt numbers from the central counter (D-233).
 */
it('counts each key on its own', function (): void {
    $counter = resolve(BillingCounter::class);

    expect([$counter->next('invoice:2027'), $counter->next('invoice:2027'), $counter->next('receipt:2027'), $counter->next('invoice:2028')])
        ->toBe([1, 2, 1, 1]);
});

it('opens one invoice for the next period and reuses it while it is unpaid', function (): void {
    $school = school('a', makeCurrent: false);
    $today = CarbonImmutable::parse('2027-03-10');
    $subscription = resolve(SubscriptionChanges::class)
        ->start($school, BillingFixtures::plan(period: PlanPeriod::Monthly, price: '250000'), SubscriptionStatus::Active, $today->subMonth(), CarbonImmutable::parse('2027-03-31'));
    $documents = resolve(BillingDocuments::class);

    $invoice = $documents->openInvoice($subscription, $today);
    $again = $documents->openInvoice($subscription, $today);

    expect($again->id)->toBe($invoice->id)
        ->and($invoice->number)->toBe('INV-2027-000001')
        ->and($invoice->status)->toBe(InvoiceStatus::Unpaid)
        ->and($invoice->period_starts_on->toDateString())->toBe('2027-04-01')
        ->and($invoice->period_ends_on->toDateString())->toBe('2027-04-30')
        ->and($invoice->amount)->toBe('250000.00')
        ->and($invoice->due_on->toDateString())->toBe('2027-03-24')
        ->and($invoice->school_id)->toBe($school->id);
});

it('gives a payment its receipt number once', function (): void {
    $school = school('a', makeCurrent: false);
    $today = CarbonImmutable::parse('2027-03-10');
    $subscription = resolve(SubscriptionChanges::class)
        ->start($school, BillingFixtures::plan(), SubscriptionStatus::Active, $today, $today->addYear());
    $payment = Payment::query()->create([
        'school_id' => $school->id,
        'subscription_id' => $subscription->id,
        'source' => PaymentSource::Platform,
        'method' => PaymentMethod::Transfer,
        'amount' => '1200000',
        'paid_on' => $today,
        'status' => PaymentStatus::Confirmed,
        'submitted_by' => 'system',
    ]);
    $documents = resolve(BillingDocuments::class);

    $documents->issueReceipt($payment, $today);
    $documents->issueReceipt($payment, $today);

    expect($payment->fresh()?->receipt_number)->toBe('KWT-2027-000001');
});
