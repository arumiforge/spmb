<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Documents;

use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Pdf\Exceptions\PdfEngineFailed;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform Admin downloads of any school's invoice and receipt PDFs (central hosts, guard `platform`, D-233):
 * `/pembayaran/tagihan/{invoice}/pdf` and `/pembayaran/{payment}/kuitansi/pdf`. The file comes from the school's own
 * archive (BillingDocuments makes the school current for the read and restores the central context afterwards).
 */
final readonly class BillingPdfController
{
    public function __construct(private BillingDocuments $documents) {}

    public function invoice(int $invoice): Response
    {
        $row = Invoice::query()->find($invoice);
        abort_unless($row instanceof Invoice, 404);

        try {
            return $this->documents->invoicePdf($row)->download();
        } catch (PdfEngineFailed) {
            abort(503);
        }
    }

    public function receipt(int $payment): Response
    {
        $row = Payment::query()->whereNotNull('receipt_number')->find($payment);
        abort_unless($row instanceof Payment, 404);

        try {
            return $this->documents->receiptPdf($row)->download();
        } catch (PdfEngineFailed) {
            abort(503);
        }
    }
}
