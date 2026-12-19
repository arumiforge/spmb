<?php

declare(strict_types=1);

namespace Tests\Feature\Central\Billing\Documents\Support;

use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Enums\PaymentMethod;
use App\Central\Billing\Enums\PaymentSource;
use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Tests\Support\BillingFixtures;

/**
 * Invoices and confirmed payments for the billing PDF tests (D-233). Fixed billing dates: the yearly subscription
 * ends on 31 March 2027, the invoice is issued on 10 March 2027 (due 24 March) for 1 April 2027 – 31 March 2028, the
 * payment is made on 12 March 2027.
 */
final class BillingDocumentFixtures
{
    public const string ISSUED_ON = '2027-03-10';

    public const string PAID_ON = '2027-03-12';

    public static function invoice(School $school, string $planCode = 'dasar', string $price = '1200000'): Invoice
    {
        $subscription = resolve(SubscriptionChanges::class)->start(
            $school,
            BillingFixtures::plan($planCode, price: $price),
            SubscriptionStatus::Active,
            CarbonImmutable::parse('2026-04-01'),
            CarbonImmutable::parse('2027-03-31'),
        );

        return resolve(BillingDocuments::class)->openInvoice($subscription, CarbonImmutable::parse(self::ISSUED_ON));
    }

    /**
     * Confirms a payment for the invoice as the Platform Admin would (invoice paid, subscription extended), one
     * minute after the invoice was archived, and issues its receipt.
     */
    public static function confirmedPayment(Invoice $invoice, string $payerName = 'Bu Sari'): Payment
    {
        Date::setTestNow(Date::now()->addMinute());

        $payment = Payment::query()->create([
            'school_id' => $invoice->school_id,
            'subscription_id' => $invoice->subscription_id,
            'invoice_id' => $invoice->id,
            'source' => PaymentSource::School,
            'method' => PaymentMethod::Transfer,
            'amount' => $invoice->amount,
            'paid_on' => CarbonImmutable::parse(self::PAID_ON),
            'reference' => 'REF-RAHASIA-123',
            'note' => 'Catatan internal',
            'status' => PaymentStatus::Confirmed,
            'submitted_by' => 'user:1',
            'submitted_by_name' => $payerName,
            'decided_by' => 'platform:1',
            'decided_by_name' => 'Admin Platform',
            'decided_at' => CarbonImmutable::now(),
            'extended_from' => $invoice->period_starts_on->subDay(),
            'extended_to' => $invoice->period_ends_on,
        ]);
        $invoice->forceFill(['status' => InvoiceStatus::Paid, 'paid_at' => CarbonImmutable::now()])->save();

        return resolve(BillingDocuments::class)->issueReceipt($payment, CarbonImmutable::parse(self::PAID_ON));
    }
}
