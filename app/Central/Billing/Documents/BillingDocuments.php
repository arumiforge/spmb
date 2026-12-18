<?php

declare(strict_types=1);

namespace App\Central\Billing\Documents;

use App\Central\Billing\Enums\InvoiceStatus;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingSettings;
use App\Central\Models\School;
use App\Pdf\Archive\PdfArchive;
use App\Pdf\Archive\PdfArchiver;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Plans\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Invoices and receipts of a subscription (D-233). `openInvoice()` returns the school's unpaid invoice or issues one
 * for the next period of its plan; `issueReceipt()` gives a confirmed payment its receipt number once. Numbers come
 * from the central BillingCounter: `INV-<year>-<000001>` and `KWT-<year>-<000001>`, counted per year.
 *
 * PDFs (D-233): the invoice and the receipt are rendered through PdfRenderer on the school's engine choice within
 * its plan (`pdf.engine.invoice` / `pdf.engine.receipt`, `plan.pdf_engines`) and archived with PdfArchiver in THAT
 * school's archive (the school is made current for it, then the previous one comes back); the archive ids are kept
 * on the rows (`pdf_archive_id`, `receipt_pdf_archive_id`). A new invoice and a newly issued receipt are archived at
 * once; when that fails the row still stands, the failure is logged and the PDF is made on the first download.
 * `invoicePdf()` / `receiptPdf()` serve the archived file after checking its SHA-256; a missing or changed file, or
 * an invoice copy archived before the invoice was paid or cancelled, is archived anew.
 */
final readonly class BillingDocuments
{
    public function __construct(
        private BillingCounter $counter,
        private BillingSettings $settings,
        private AuditActorResolver $actors,
        private BillingPdfDocuments $pdfs,
        private PdfArchiver $archiver,
    ) {}

    public function openInvoice(Subscription $subscription, CarbonImmutable $today): Invoice
    {
        $invoice = DB::connection('central')->transaction(function () use ($subscription, $today): Invoice {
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

        if ($invoice->wasRecentlyCreated) {
            $this->quietly($invoice, 'invoice', fn (): BillingPdf => $this->invoicePdf($invoice));
        }

        return $invoice;
    }

    /**
     * Call it once the payment is confirmed and `extended_to` is saved: the archived receipt shows the new last day.
     */
    public function issueReceipt(Payment $payment, CarbonImmutable $today): Payment
    {
        if ($payment->receipt_number === null) {
            $payment->receipt_number = $this->number('KWT', $today);
            $payment->save();

            $this->quietly($payment, 'receipt', fn (): BillingPdf => $this->receiptPdf($payment));
        }

        return $payment;
    }

    /**
     * The invoice's archived PDF; archived first when it has none yet, its file is missing or changed, or the copy
     * predates the invoice being paid or cancelled.
     *
     * @throws PdfEngineFailed when it has to be archived and no server engine can render it
     */
    public function invoicePdf(Invoice $invoice): BillingPdf
    {
        $school = $invoice->school;

        return $this->inSchool($school, function () use ($invoice, $school): BillingPdf {
            $document = $this->pdfs->invoice($invoice, $school);
            $content = $this->stored($invoice->pdf_archive_id, $this->invoiceChangedAt($invoice));

            if ($content === null) {
                $archive = $this->archiver->archive($document, $invoice);
                Invoice::withoutTimestamps(static fn (): bool => $invoice->forceFill(['pdf_archive_id' => $archive->id])->save());
                $content = $this->read($archive);
            }

            return new BillingPdf($content, $document->filename);
        });
    }

    /**
     * The payment's archived receipt; archived first when it has none yet or its file is missing or changed.
     *
     * @throws InvalidArgumentException when the payment has no receipt number (not confirmed)
     * @throws PdfEngineFailed when it has to be archived and no server engine can render it
     */
    public function receiptPdf(Payment $payment): BillingPdf
    {
        if ($payment->receipt_number === null) {
            throw new InvalidArgumentException('The payment has no receipt yet.');
        }

        $school = $payment->school;

        return $this->inSchool($school, function () use ($payment, $school): BillingPdf {
            $document = $this->pdfs->receipt($payment, $school);
            $content = $this->stored($payment->receipt_pdf_archive_id);

            if ($content === null) {
                $archive = $this->archiver->archive($document, $payment);
                Payment::withoutTimestamps(static fn (): bool => $payment->forceFill(['receipt_pdf_archive_id' => $archive->id])->save());
                $content = $this->read($archive);
            }

            return new BillingPdf($content, $document->filename);
        });
    }

    /**
     * When the invoice last changed in a way its PDF shows (paid or cancelled); a copy archived before that is stale.
     */
    private function invoiceChangedAt(Invoice $invoice): ?CarbonImmutable
    {
        return match ($invoice->status) {
            InvoiceStatus::Paid => $invoice->paid_at ?? $invoice->updated_at,
            InvoiceStatus::Cancelled => $invoice->updated_at,
            InvoiceStatus::Unpaid => null,
        };
    }

    /** The archived bytes, or null when there is no usable copy (none, missing, changed or older than `$notBefore`). */
    private function stored(?int $archiveId, ?CarbonImmutable $notBefore = null): ?string
    {
        if ($archiveId === null) {
            return null;
        }

        $archive = PdfArchive::query()->find($archiveId);

        if (! $archive instanceof PdfArchive) {
            Log::warning('Billing PDF archive row is missing; archiving it again.', ['archive_id' => $archiveId]);

            return null;
        }

        if ($notBefore instanceof CarbonImmutable && $archive->created_at instanceof CarbonImmutable && $archive->created_at->lessThan($notBefore)) {
            return null;
        }

        if (! $this->archiver->verify($archive)) {
            Log::warning('Billing PDF archive file is missing or changed; archiving it again.', ['archive_id' => $archiveId]);

            return null;
        }

        return $this->read($archive);
    }

    private function read(PdfArchive $archive): string
    {
        return (string) $this->archiver->disk()->get($archive->path);
    }

    /**
     * Runs `$callback` with `$school` current (the archive disk and database are the school's), then restores the
     * previous current school, or none.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function inSchool(School $school, callable $callback): mixed
    {
        $current = School::current();

        if ($current instanceof School && $current->is($school)) {
            return $callback();
        }

        return $school->execute(static fn (): mixed => $callback());
    }

    /**
     * Archives at issue time without failing the issue: the row stays, the PDF is made on its first download.
     *
     * @param  callable(): BillingPdf  $archive
     */
    private function quietly(Model $row, string $document, callable $archive): void
    {
        try {
            $archive();
        } catch (Throwable $exception) {
            Log::warning('Billing PDF not archived at issue; it is made on the first download.', [
                'document' => $document,
                'id' => $row->getKey(),
                'school_id' => $row->getAttribute('school_id'),
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function number(string $prefix, CarbonImmutable $today): string
    {
        $year = $today->format('Y');

        return sprintf('%s-%s-%06d', $prefix, $year, $this->counter->next(strtolower($prefix).':'.$year));
    }
}
