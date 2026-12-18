<?php

declare(strict_types=1);

use App\Pdf\Drivers\MpdfDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PaperSize;
use App\Pdf\PdfDocument;
use App\Pdf\PdfHtml;
use App\Pdf\PdfOptions;
use App\Pdf\PdfOutput;
use App\Pdf\Samples\SampleDocument;
use Illuminate\Support\Facades\File;
use Tests\Feature\Pdf\Support\PdfText;

function mpdfRender(PdfDocument $document): PdfOutput
{
    return resolve(MpdfDriver::class)->render($document, resolve(PdfHtml::class)->render($document));
}

/** @return list<array{0: float, 1: float}> width and height in points of each page's MediaBox */
function mediaBoxes(string $pdf): array
{
    preg_match_all('/\/MediaBox\s*\[\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)\s+([\d.]+)\s*\]/', $pdf, $matches, PREG_SET_ORDER);

    return array_map(static fn (array $box): array => [(float) $box[3] - (float) $box[1], (float) $box[4] - (float) $box[2]], $matches);
}

it('renders the sample document with the embedded DejaVu Sans', function (): void {
    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext');

    $output = mpdfRender(SampleDocument::make('Sekolah Uji'));

    expect($output->engine)->toBe(Engine::Mpdf)
        ->and($output->filename)->toBe('contoh-dokumen.pdf')
        ->and($output->content)->toStartWith('%PDF-')
        ->toContain('/BaseFont /MPDFAA+DejaVuSans')
        ->toContain('/FontFile2')
        ->and(PdfText::pages($output->content))->toBe(1);
    PdfText::assertSampleText($output->content, 'Sekolah Uji');
});

it('sizes the page from the options, F4 landscape included', function (PdfOptions $options, float $width, float $height): void {
    $document = new PdfDocument('sample', 'pdf::sample', SampleDocument::make()->data, 'Contoh', 'contoh.pdf', $options);
    $output = mpdfRender($document);
    $points = static fn (float $millimetres): float => round($millimetres / 25.4 * 72, 1);

    // The sample fits one page: the @page size from the layout must not shrink or shift the landscape sheet.
    expect(PdfText::pages($output->content))->toBe(1);

    foreach (mediaBoxes($output->content) as [$boxWidth, $boxHeight]) {
        expect(round($boxWidth, 1))->toBe($points($width))
            ->and(round($boxHeight, 1))->toBe($points($height));
    }
})->with([
    'A4 portrait' => [new PdfOptions, 210.0, 297.0],
    'F4 landscape' => [new PdfOptions(PaperSize::F4, landscape: true), 330.0, 215.0],
]);

it('removes only the size of @page rules', function (): void {
    $html = '<style>@page { size: 330mm 215mm; margin: 15mm; } p { font-size: 10pt; }</style>';

    expect(MpdfDriver::withoutPageSize($html))
        ->toBe('<style>@page { margin: 15mm; } p { font-size: 10pt; }</style>');
});

it('fails without document data in the message when mPDF cannot run', function (): void {
    // A temporary directory below a plain file cannot be created.
    $file = tempnam(sys_get_temp_dir(), 'spmb-mpdf-');
    config(['pdf.mpdf.temp_dir' => $file.'/mpdf']);

    try {
        resolve(MpdfDriver::class)->render(SampleDocument::make(), '<p>Aisyah Putri Ramadhani</p>');
        $this->fail('No exception.');
    } catch (PdfEngineFailed $exception) {
        expect($exception->engine)->toBe(Engine::Mpdf)
            ->and($exception->getMessage())->toStartWith('PDF engine mpdf failed: rendering failed (')
            ->not->toContain('Aisyah')
            ->and($exception->getPrevious())->not->toBeNull();
    } finally {
        File::delete($file);
    }
});
