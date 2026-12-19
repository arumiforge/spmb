<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Http;

use App\Pdf\PdfOutput;
use Illuminate\Http\Response;

/**
 * The answer that carries a rendered card: the PDF as a download, or, for the browser engine, the HTML page that
 * makes the PDF on the viewer's device (BrowserDriver). Private and never cached: the card names a child.
 */
final class CardResponse
{
    public static function make(PdfOutput $output): Response
    {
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
