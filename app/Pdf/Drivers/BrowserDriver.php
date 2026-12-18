<?php

declare(strict_types=1);

namespace App\Pdf\Drivers;

use App\Pdf\Contracts\PdfDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfDocument;
use App\Pdf\PdfOutput;

/**
 * Placeholder until the R4 wave-1 agent builds this driver.
 */
final class BrowserDriver implements PdfDriver
{
    public function engine(): Engine
    {
        return Engine::Browser;
    }

    public function render(PdfDocument $document, string $html): PdfOutput
    {
        throw PdfEngineFailed::because($this->engine(), 'not built yet');
    }
}
