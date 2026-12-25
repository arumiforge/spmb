<?php

declare(strict_types=1);

namespace App\Modules\Tes\Http\Controllers\DaftarHadir;

use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Sheet\AttendanceSheet;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\PdfContext;
use Illuminate\Http\Response;

/**
 * "Cetak Daftar Hadir" (`/admin/tes/sesi/{testSession}/daftar-hadir`, permission `tes.kehadiran`): the attendance
 * sheet of one session as a download, or, for the browser engine, the page that makes the PDF on the viewer's device.
 * Private and never cached: it names children.
 */
final readonly class DaftarHadirController
{
    public function __invoke(TestSession $testSession, AttendanceSheet $sheet, PdfRenderer $renderer): Response
    {
        $output = $renderer->render($sheet->build($testSession), PdfContext::Download);
        $headers = $output->isPdf()
            ? [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => sprintf('attachment; filename="%s"', $output->filename),
                'Content-Length' => (string) strlen($output->content),
            ]
            : ['Content-Type' => 'text/html; charset=UTF-8'];

        return response($output->content, 200, [
            ...$headers,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
