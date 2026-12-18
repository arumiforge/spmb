<?php

declare(strict_types=1);

namespace App\Central\Billing\Documents;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Models\School;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Pdf\PdfDocument;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;

/**
 * Builds the invoice (`tagihan`) and receipt (`kuitansi`) PDFs of a subscription (D-233): Indonesian, A4, the
 * platform as issuer (`platform.identity.*`) and the school as the billed party. Only the school and the payer's
 * name appear; no other personal data. Call it with the invoice's school current (the school's own name setting and
 * time zone are read from it). Holds no state (Octane): the settings stores are resolved on every call.
 */
final readonly class BillingPdfDocuments
{
    /** Document types: the keys of the `pdf.engine.<type>` school settings. */
    public const string INVOICE = 'invoice';

    public const string RECEIPT = 'receipt';

    public function __construct(private Container $container) {}

    public function invoice(Invoice $invoice, School $school): PdfDocument
    {
        $zone = $this->zone();
        $paidAt = $invoice->status === InvoiceStatus::Paid ? $invoice->paid_at : null;

        return new PdfDocument(
            type: self::INVOICE,
            view: 'pdf::billing.invoice',
            data: [
                'issuer' => $this->issuer(),
                'schoolName' => $this->schoolName($school),
                'number' => $invoice->number,
                'issuedOn' => self::date($invoice->issued_on),
                'dueOn' => self::date($invoice->due_on),
                'planName' => $invoice->plan_name,
                'periodLabel' => $invoice->period->label(),
                'periodRange' => self::date($invoice->period_starts_on).' – '.self::date($invoice->period_ends_on),
                'amount' => self::rupiah($invoice->amount),
                'status' => $invoice->status->label(),
                'paid' => $paidAt instanceof CarbonImmutable,
                'paidOn' => $paidAt instanceof CarbonImmutable ? self::date($paidAt->setTimezone($zone)) : null,
                'unpaid' => $invoice->status === InvoiceStatus::Unpaid,
                'bankAccounts' => $this->bankAccounts(),
                'footer' => $this->platformText('platform.identity.invoice_footer'),
            ],
            title: 'Tagihan '.$invoice->number,
            filename: 'tagihan-'.$invoice->number.'.pdf',
        );
    }

    public function receipt(Payment $payment, School $school): PdfDocument
    {
        $invoice = $payment->invoice;
        $number = (string) $payment->receipt_number;

        return new PdfDocument(
            type: self::RECEIPT,
            view: 'pdf::billing.receipt',
            data: [
                'issuer' => $this->issuer(),
                'schoolName' => $this->schoolName($school),
                'number' => $number,
                'invoiceNumber' => $invoice?->number,
                'payerName' => $this->text($payment->submitted_by_name),
                'paidOn' => self::date($payment->paid_on),
                'confirmedOn' => $payment->decided_at instanceof CarbonImmutable ? self::date($payment->decided_at->setTimezone($this->zone())) : null,
                'method' => $payment->method->label(),
                'amount' => self::rupiah($payment->amount),
                'planName' => $invoice instanceof Invoice ? $invoice->plan_name : $payment->subscription->plan?->name,
                'periodRange' => $invoice instanceof Invoice ? self::date($invoice->period_starts_on).' – '.self::date($invoice->period_ends_on) : null,
                'extendedTo' => $payment->extended_to instanceof CarbonImmutable ? self::date($payment->extended_to) : null,
                'footer' => $this->platformText('platform.identity.invoice_footer'),
            ],
            title: 'Kuitansi '.$number,
            filename: 'kuitansi-'.$number.'.pdf',
        );
    }

    /** "Rp 1.250.000" (cents only when not zero, "Rp 1.250.000,50"), from a numeric(14,2) string. */
    public static function rupiah(string $amount): string
    {
        $negative = str_starts_with($amount, '-');
        [$whole, $cents] = array_pad(explode('.', ltrim($amount, '-+'), 2), 2, '');
        $whole = ltrim($whole, '0');
        $whole = $whole === '' ? '0' : $whole;
        $grouped = strrev(implode('.', str_split(strrev($whole), 3)));
        $cents = substr(str_pad($cents, 2, '0'), 0, 2);

        return ($negative ? '-' : '').'Rp '.$grouped.($cents === '00' ? '' : ','.$cents);
    }

    /** "5 Januari 2027". */
    public static function date(CarbonImmutable $date): string
    {
        return $date->settings(['locale' => 'id'])->translatedFormat('j F Y');
    }

    /**
     * @return array{name: string, address: string, email: string, phone: string}
     */
    private function issuer(): array
    {
        $name = $this->platformText('platform.identity.name');
        $fallback = config('app.name');

        return [
            'name' => $name !== '' ? $name : (is_string($fallback) && $fallback !== '' ? $fallback : 'SPMB'),
            'address' => $this->platformText('platform.identity.address'),
            'email' => $this->platformText('platform.identity.email'),
            'phone' => $this->platformText('platform.identity.phone'),
        ];
    }

    /**
     * `platform.identity.bank_accounts` as printable lines. Each entry is an object (bank, number, holder name) or a
     * plain line; unknown shapes print their text values joined.
     *
     * @return list<string>
     */
    private function bankAccounts(): array
    {
        $accounts = $this->container->make(PlatformSettings::class)->get('platform.identity.bank_accounts', []);
        $lines = [];

        foreach (is_array($accounts) ? $accounts : [] as $account) {
            if (is_string($account)) {
                $line = trim($account);
            } elseif (is_array($account)) {
                $bank = $this->text($account['bank'] ?? null);
                $number = $this->text($account['number'] ?? $account['account_number'] ?? null);
                $holder = $this->text($account['holder'] ?? $account['name'] ?? $account['account_name'] ?? null);
                $line = $bank !== '' || $number !== ''
                    ? trim($bank.' '.$number).($holder !== '' ? ' a.n. '.$holder : '')
                    : implode(' ', array_filter(array_map($this->text(...), array_values($account))));
            } else {
                $line = '';
            }

            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /** `school.identity.name` of the current school, else the name on the school record. */
    private function schoolName(School $school): string
    {
        $current = School::current();

        if ($current instanceof School && $current->is($school)) {
            $name = $this->text($this->container->make(SchoolSettings::class)->get('school.identity.name'));

            if ($name !== '') {
                return $name;
            }
        }

        return $school->name;
    }

    private function zone(): string
    {
        return School::current() instanceof School
            ? $this->container->make(SchoolTime::class)->zone()
            : BillingClock::FALLBACK_ZONE;
    }

    private function platformText(string $key): string
    {
        return $this->text($this->container->make(PlatformSettings::class)->get($key));
    }

    private function text(mixed $value): string
    {
        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }
}
