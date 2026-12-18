<?php

declare(strict_types=1);

namespace App\Pdf;

use Illuminate\Contracts\View\Factory;

/**
 * Builds the complete HTML of a document from its template, the shared CSS subset and the page set-up (D-193).
 * The same string goes to every engine.
 */
final readonly class PdfHtml
{
    public function __construct(private Factory $views) {}

    public function render(PdfDocument $document): string
    {
        return $this->views->make($document->view, [
            ...$document->data,
            'pdfTitle' => $document->title,
            'pdfOptions' => $document->options->toArray(),
            'pdfCss' => self::css(),
        ])->render();
    }

    public static function css(): string
    {
        return (string) file_get_contents(self::resourcePath('base.css'));
    }

    /** @return array<string, string> font file name => absolute path (embedded by every engine) */
    public static function fonts(): array
    {
        $fonts = [];

        foreach (['DejaVuSans', 'DejaVuSans-Bold', 'DejaVuSans-Oblique', 'DejaVuSans-BoldOblique'] as $name) {
            $fonts[$name.'.ttf'] = self::resourcePath('fonts/'.$name.'.ttf');
        }

        return $fonts;
    }

    public static function resourcePath(string $path = ''): string
    {
        return resource_path('pdf'.($path === '' ? '' : '/'.$path));
    }
}
