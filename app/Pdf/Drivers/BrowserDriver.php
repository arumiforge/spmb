<?php

declare(strict_types=1);

namespace App\Pdf\Drivers;

use App\Pdf\Contracts\PdfDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfDocument;
use App\Pdf\PdfHtml;
use App\Pdf\PdfOutput;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Vite;
use Throwable;

/**
 * The browser engine (D-170, D-195). The server cannot make this PDF: it returns an HTML page (PdfOutput::isPdf()
 * is false) that carries the document HTML, the page set-up, the file name and the DejaVu Sans fonts as one JSON
 * payload. resources/js/pdf/browser.js renders the PDF on the viewer's device with pdfmake + html-to-pdfmake and
 * starts the download. Only PdfContext::Download reaches this driver (EngineResolver).
 *
 * The fonts are inlined as base64 so the page needs no extra route or public copy of the fonts; the oblique files
 * are left out when the document has no italic text (about half the size).
 */
final readonly class BrowserDriver implements PdfDriver
{
    /** Config key of the Vite entry that loads the page script (empty = engine not available yet). */
    public const string ENTRY_KEY = 'pdf.browser.entry';

    public function __construct(
        private Factory $views,
        private Repository $config,
        private Vite $vite,
    ) {}

    public function engine(): Engine
    {
        return Engine::Browser;
    }

    public function render(PdfDocument $document, string $html): PdfOutput
    {
        $entry = $this->config->get(self::ENTRY_KEY);

        if (! is_string($entry) || $entry === '') {
            throw PdfEngineFailed::because($this->engine(), 'no page script ('.self::ENTRY_KEY.' is empty)');
        }

        try {
            $page = $this->views->make('pdf::browser', [
                'title' => $document->title,
                'filename' => $document->filename,
                'scripts' => $this->vite->__invoke($entry)->toHtml(),
                'payload' => self::payload($document, $html),
            ])->render();
        } catch (Throwable $exception) {
            throw PdfEngineFailed::because($this->engine(), $exception->getMessage(), $exception);
        }

        return new PdfOutput($this->engine(), $page, $document->filename);
    }

    /**
     * The JSON the page script reads. Every `<`, `>`, `&`, `'` and `"` is escaped, so the document HTML cannot end
     * the surrounding script element.
     */
    public static function payload(PdfDocument $document, string $html): string
    {
        return json_encode([
            'filename' => $document->filename,
            'options' => $document->options->toArray(),
            'html' => $html,
            'fonts' => self::fonts($html),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * DejaVu Sans for pdfmake: file name => base64, and variant => file name.
     *
     * @return array{files: array<string, string>, variants: array{normal: string, bold: string, italics: string, bolditalics: string}}
     */
    public static function fonts(string $html): array
    {
        $variants = self::hasItalics($html)
            ? ['normal' => 'DejaVuSans.ttf', 'bold' => 'DejaVuSans-Bold.ttf', 'italics' => 'DejaVuSans-Oblique.ttf', 'bolditalics' => 'DejaVuSans-BoldOblique.ttf']
            : ['normal' => 'DejaVuSans.ttf', 'bold' => 'DejaVuSans-Bold.ttf', 'italics' => 'DejaVuSans.ttf', 'bolditalics' => 'DejaVuSans-Bold.ttf'];

        $paths = PdfHtml::fonts();
        $files = [];

        foreach (array_unique($variants) as $file) {
            $data = is_file($paths[$file]) ? file_get_contents($paths[$file]) : false;

            if ($data === false) {
                throw PdfEngineFailed::because(Engine::Browser, 'font file missing: '.$file);
            }

            $files[$file] = base64_encode($data);
        }

        return ['files' => $files, 'variants' => $variants];
    }

    /** Whether the document body can show italic text (the stylesheet's @font-face rules do not count). */
    public static function hasItalics(string $html): bool
    {
        $start = stripos($html, '<body');
        $body = $start === false ? $html : substr($html, $start);

        return preg_match('/<(em|i|cite|var|dfn|address)[\s>]|italic|oblique/i', $body) === 1;
    }
}
