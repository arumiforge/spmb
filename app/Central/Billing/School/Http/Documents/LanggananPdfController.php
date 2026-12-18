<?php

declare(strict_types=1);

namespace App\Central\Billing\School\Http\Documents;

use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Models\Invoice;
use App\Central\Billing\Models\Payment;
use App\Central\Models\School;
use App\Pdf\Exceptions\PdfEngineFailed;
use Symfony\Component\HttpFoundation\Response;

/**
 * The school Super Admin's downloads of its own invoice and receipt PDFs (`sistem.langganan`, D-233):
 * `/langganan/tagihan/{invoice}/pdf` and `/langganan/kuitansi/{payment}/pdf`. Rows of another school are not found
 * (404), whatever their number.
 */
final readonly class LanggananPdfController
{
    public function __construct(private BillingDocuments $documents) {}

    public function invoice(int $invoice): Response
    {
        $row = Invoice::query()->where('school_id', $this->schoolId())->find($invoice);
        abort_unless($row instanceof Invoice, 404);

        try {
            return $this->documents->invoicePdf($row)->download();
        } catch (PdfEngineFailed) {
            abort(503);
        }
    }

    public function receipt(int $payment): Response
    {
        $row = Payment::query()->where('school_id', $this->schoolId())->whereNotNull('receipt_number')->find($payment);
        abort_unless($row instanceof Payment, 404);

        try {
            return $this->documents->receiptPdf($row)->download();
        } catch (PdfEngineFailed) {
            abort(503);
        }
    }

    private function schoolId(): string
    {
        $school = School::current();
        abort_unless($school instanceof School, 404);

        return $school->id;
    }
}
