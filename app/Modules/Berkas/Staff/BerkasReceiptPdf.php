<?php

declare(strict_types=1);

namespace App\Modules\Berkas\Staff;

use App\Central\Models\School;
use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Pdf\PdfDocument;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * The paper-document receipt of a registration (D-253): PDF type `receipt`, view `pdf::berkas.receipt`. It lists the
 * documents received on paper with the date and the staff member who received them, under the school's header, and
 * ends with `staff.receipt_note` when the school set one. There is no receipt number (no document-number template
 * exists for it); the registration number identifies it.
 */
final readonly class BerkasReceiptPdf
{
    public const string TYPE = 'receipt';

    public function __construct(
        private SchoolSettings $settings,
        private SchoolTime $time,
    ) {}

    public function document(Registration $registration, User $printedBy): PdfDocument
    {
        $zone = $this->time->zone();
        $documents = StudentDocument::query()
            ->with('documentType')
            ->where('registration_id', $registration->id)
            ->whereNotNull('received_at')
            ->oldest('received_at')
            ->orderBy('id')
            ->get();

        /** @var array<int, string> $names */
        $names = User::query()->whereKey($documents->pluck('received_by')->filter()->unique()->all())->pluck('name', 'id')->all();
        $rows = [];

        foreach ($documents as $document) {
            $rows[] = [
                'name' => $document->documentType->name ?? '-',
                'receivedOn' => $document->received_at instanceof CarbonInterface ? self::date($document->received_at->setTimezone($zone)) : '-',
                'receivedBy' => $document->received_by === null ? '-' : ($names[$document->received_by] ?? '-'),
                'note' => $document->receipt_note ?? '',
            ];
        }

        $number = $registration->registration_number;
        $title = BerkasCopy::get('receipt.title');

        return new PdfDocument(
            type: self::TYPE,
            view: 'pdf::berkas.receipt',
            data: [
                'school' => $this->school(),
                'documentTitle' => $title,
                'number' => $number,
                'studentName' => $registration->student->full_name ?? '',
                'wave' => $registration->wave->name ?? null,
                'rows' => $rows,
                'note' => $this->text($this->settings->get('staff.receipt_note')),
                'printedOn' => self::date(now()->setTimezone($zone)),
                'printedBy' => $printedBy->name,
                'labels' => [
                    'number' => BerkasCopy::get('receipt.number'),
                    'name' => BerkasCopy::get('receipt.name'),
                    'wave' => BerkasCopy::get('receipt.wave'),
                    'document' => BerkasCopy::get('receipt.document'),
                    'date' => BerkasCopy::get('receipt.date'),
                    'by' => BerkasCopy::get('receipt.by'),
                    'rowNote' => BerkasCopy::get('receipt.rowNote'),
                    'none' => BerkasCopy::get('receipt.none'),
                    'printed' => BerkasCopy::get('receipt.printed'),
                    'signature' => BerkasCopy::get('receipt.signature'),
                ],
            ],
            title: $title.' '.$number,
            filename: Str::slug(BerkasCopy::get('receipt.filename', ['number' => $number])).'.pdf',
        );
    }

    /** "5 Januari 2027". */
    public static function date(CarbonInterface $date): string
    {
        return $date->locale('id')->translatedFormat('j F Y');
    }

    /**
     * @return array{name: string, address: string, contact: string}
     */
    private function school(): array
    {
        $name = $this->text($this->settings->get('school.identity.name'));

        if ($name === '') {
            $name = School::current()->name ?? '';
        }

        return [
            'name' => $name,
            'address' => $this->text($this->settings->get('school.identity.address')),
            'contact' => implode(' · ', array_filter([
                $this->text($this->settings->get('school.identity.phone')),
                $this->text($this->settings->get('school.identity.email')),
            ])),
        ];
    }

    private function text(mixed $value): string
    {
        return is_string($value) || is_int($value) ? trim((string) $value) : '';
    }
}
