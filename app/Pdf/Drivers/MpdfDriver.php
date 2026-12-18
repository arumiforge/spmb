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
use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Throwable;

/**
 * Renders in-process with mPDF (D-170, D-194), the fallback that needs no other service. Only the embedded DejaVu
 * Sans from resources/pdf/fonts is registered, and automatic script and language font switching is off, so the
 * output does not depend on mPDF's bundled fonts. The sheet size comes from PdfOptions (see withoutPageSize()).
 * A new Mpdf per call: no static or shared state (Octane).
 */
final readonly class MpdfDriver implements PdfDriver
{
    /** mPDF's font key; base.css lists it after "DejaVu Sans" (mPDF lowercases and drops the space). */
    public const string FONT = 'dejavusans';

    public function __construct(private Repository $config) {}

    public function engine(): Engine
    {
        return Engine::Mpdf;
    }

    public function render(PdfDocument $document, string $html): PdfOutput
    {
        try {
            $mpdf = new Mpdf($this->settings($document));
            $mpdf->SetTitle($document->title);
            $mpdf->WriteHTML(self::withoutPageSize($html));
            $content = $mpdf->Output('', Destination::STRING_RETURN);
        } catch (Throwable $exception) {
            throw PdfEngineFailed::because($this->engine(), 'rendering failed ('.$exception::class.')', $exception);
        }

        if (! is_string($content) || ! str_starts_with($content, '%PDF-')) {
            throw PdfEngineFailed::because($this->engine(), 'the output is not a PDF');
        }

        return new PdfOutput($this->engine(), $content, $document->filename);
    }

    /**
     * The HTML without the `size` of its `@page` rules. mPDF reads `size` as a page box inside the sheet and clamps
     * it to the portrait sheet, which shrinks and shifts landscape pages; the sheet comes from PdfOptions instead.
     */
    public static function withoutPageSize(string $html): string
    {
        return (string) preg_replace('/(@page\b[^{]*\{[^}]*?)(?<![\w-])size\s*:[^;}]*;?\s*/i', '$1', $html);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(PdfDocument $document): array
    {
        $options = $document->options;
        $tempDir = $this->config->string('pdf.mpdf.temp_dir');
        File::ensureDirectoryExists($tempDir);

        return [
            'mode' => 'utf-8',
            // Portrait size of the paper; mPDF turns it for landscape.
            'format' => $options->paper->millimetres(),
            'orientation' => $options->landscape ? 'L' : 'P',
            'margin_top' => $options->marginTop,
            'margin_right' => $options->marginRight,
            'margin_bottom' => $options->marginBottom,
            'margin_left' => $options->marginLeft,
            'margin_header' => 0,
            'margin_footer' => 0,
            'tempDir' => $tempDir,
            'fontDir' => [PdfHtml::resourcePath('fonts')],
            'fontdata' => [
                self::FONT => [
                    'R' => 'DejaVuSans.ttf',
                    'B' => 'DejaVuSans-Bold.ttf',
                    'I' => 'DejaVuSans-Oblique.ttf',
                    'BI' => 'DejaVuSans-BoldOblique.ttf',
                ],
            ],
            'default_font' => self::FONT,
            'autoScriptToLang' => false,
            'autoLangToFont' => false,
            'useSubstitutions' => false,
        ];
    }
}
