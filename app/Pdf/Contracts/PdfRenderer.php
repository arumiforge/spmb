<?php

declare(strict_types=1);

namespace App\Pdf\Contracts;

use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfContext;
use App\Pdf\PdfDocument;
use App\Pdf\PdfOutput;

/**
 * The one entry point modules use (D-170). Picks the engine for the document type of the current school, filtered by
 * the plan and the context, then walks the fallback chain.
 */
interface PdfRenderer
{
    /**
     * @throws PdfEngineFailed when every engine in the chain failed
     */
    public function render(PdfDocument $document, PdfContext $context = PdfContext::Download): PdfOutput;
}
