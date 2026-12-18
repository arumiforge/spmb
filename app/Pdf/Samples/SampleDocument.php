<?php

declare(strict_types=1);

namespace App\Pdf\Samples;

use App\Pdf\PdfDocument;

/**
 * The sample document used by the engine tests and the demo (R4). The school name is passed in; nothing is per
 * school here.
 */
final class SampleDocument
{
    public static function make(string $schoolName = 'Sekolah Contoh', string $type = 'sample'): PdfDocument
    {
        return new PdfDocument(
            type: $type,
            view: 'pdf::sample',
            data: [
                'schoolName' => $schoolName,
                'printedAt' => '18 Desember 2026',
                'registrationNumber' => 'REG-2027-0042',
                'applicantName' => 'Aisyah Putri Ramadhani',
                'track' => 'Reguler',
                'schedule' => [
                    ['activity' => 'Tes tulis', 'date' => '5 Januari 2027', 'room' => 'Ruang 1'],
                    ['activity' => 'Wawancara', 'date' => '6 Januari 2027', 'room' => 'Ruang 2'],
                ],
            ],
            title: 'Contoh Dokumen',
            filename: 'contoh-dokumen.pdf',
        );
    }
}
