<?php

declare(strict_types=1);

namespace App\Pdf\Contracts;

use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfDocument;
use App\Pdf\PdfOutput;

/**
 * One PDF engine. Drivers hold no per-school or per-request state (Octane): everything comes in the arguments.
 */
interface PdfDriver
{
    public function engine(): Engine;

    /**
     * Renders the complete HTML (from PdfHtml) of the document.
     *
     * @throws PdfEngineFailed when the engine is unreachable, times out or returns no PDF
     */
    public function render(PdfDocument $document, string $html): PdfOutput;
}
