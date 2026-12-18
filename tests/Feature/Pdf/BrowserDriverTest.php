<?php

declare(strict_types=1);

use App\Pdf\Drivers\BrowserDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PaperSize;
use App\Pdf\PdfDocument;
use App\Pdf\PdfHtml;
use App\Pdf\PdfOptions;
use App\Pdf\Samples\SampleDocument;
use Tests\Feature\Pdf\Support\BrowserHarness;
use Tests\Feature\Pdf\Support\PdfText;

function browserPage(PdfDocument $document): string
{
    config([BrowserDriver::ENTRY_KEY => 'resources/js/pdf/browser.js']);
    test()->withoutVite();

    $html = resolve(PdfHtml::class)->render($document);
    $output = resolve(BrowserDriver::class)->render($document, $html);

    expect($output->engine)->toBe(Engine::Browser)
        ->and($output->isPdf())->toBeFalse()
        ->and($output->filename)->toBe($document->filename);

    return $output->content;
}

/** @return array<string, mixed> */
function browserPayload(string $page): array
{
    $open = '<script type="application/json" id="spmb-pdf">';
    $start = strpos($page, $open);
    expect($start)->toBeInt();

    $json = substr($page, $start + strlen($open));

    return json_decode(substr($json, 0, (int) strpos($json, '</script>')), true, flags: JSON_THROW_ON_ERROR);
}

it('returns an HTML page that makes the PDF in the browser', function (): void {
    $page = browserPage(SampleDocument::make('Sekolah Uji Peramban'));

    expect($page)
        ->toStartWith('<!DOCTYPE html>')
        ->toContain('id="spmb-pdf-status"')
        ->toContain('Menyiapkan PDF…')
        ->toContain('Nama berkas: contoh-dokumen.pdf')
        ->not->toContain('%PDF-');

    $payload = browserPayload($page);

    expect($payload['filename'])->toBe('contoh-dokumen.pdf')
        ->and($payload['options'])->toEqual((new PdfOptions)->toArray())
        ->and($payload['html'])->toContain('Sekolah Uji Peramban')->toContain('REG-2027-0042')
        ->and(array_keys($payload['fonts']['variants']))->toBe(['normal', 'bold', 'italics', 'bolditalics']);
});

it('keeps the document HTML inside the JSON payload', function (): void {
    $page = browserPage(SampleDocument::make('Sekolah </script><b>Uji</b> & "Kutip"'));

    // The only closing script tag is the payload's own.
    expect(substr_count($page, '</script>'))->toBe(1)
        ->and(browserPayload($page)['html'])->toContain('Sekolah &lt;/script&gt;&lt;b&gt;Uji&lt;/b&gt; &amp; &quot;Kutip&quot;');
});

it('passes the page set-up and leaves out the oblique fonts when nothing is italic', function (): void {
    $sample = SampleDocument::make();
    $document = new PdfDocument($sample->type, $sample->view, $sample->data, $sample->title, 'f4.pdf', new PdfOptions(PaperSize::F4, landscape: true, marginLeft: 20));

    $payload = browserPayload(browserPage($document));

    expect($payload['options'])->toMatchArray(['paper' => 'F4', 'landscape' => true, 'width' => 330, 'height' => 215, 'margins' => [15, 15, 15, 20]])
        ->and(array_keys($payload['fonts']['files']))->toBe(['DejaVuSans.ttf', 'DejaVuSans-Bold.ttf'])
        ->and($payload['fonts']['variants']['italics'])->toBe('DejaVuSans.ttf')
        ->and(BrowserDriver::hasItalics('<style>@font-face { font-style: italic; }</style><body><p>a</p>'))->toBeFalse()
        ->and(BrowserDriver::hasItalics('<body><p><em>a</em></p>'))->toBeTrue()
        ->and(count(BrowserDriver::fonts('<body><i>a</i>')['files']))->toBe(4);
});

it('names no school in the page, the view or the scripts', function (): void {
    $page = browserPage(SampleDocument::make('Sekolah Netral'));
    $sources = implode("\n", [
        (string) file_get_contents(app_path('Pdf/Drivers/BrowserDriver.php')),
        (string) file_get_contents(resource_path('pdf/browser.blade.php')),
        (string) file_get_contents(resource_path('js/pdf/render.js')),
        (string) file_get_contents(resource_path('js/pdf/browser.js')),
    ]);

    expect(substr_count($page, 'Sekolah Netral'))->toBe(1);

    // No school level names, school domains or hosts: everything per school comes in the document.
    expect($sources)->not->toMatch('/\b(SD|MI|SMP|MTs|SMA|SMK|MA)\b|\.sch\.id|\.com\b|\.localhost/');
});

it('fails over to the next engine when the page script is not configured', function (): void {
    config([BrowserDriver::ENTRY_KEY => null]);
    $document = SampleDocument::make();

    resolve(BrowserDriver::class)->render($document, resolve(PdfHtml::class)->render($document));
})->throws(PdfEngineFailed::class, 'pdf.browser.entry');

it('renders a real PDF with the right text in headless Chrome', function (): void {
    PdfText::requireOrSkip(BrowserHarness::available(), 'Chrome or Chromium and node_modules (pdfmake, html-to-pdfmake)');
    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext (poppler-utils)');

    $document = SampleDocument::make('Sekolah Uji Peramban');
    $html = resolve(PdfHtml::class)->render($document);
    $pdf = BrowserHarness::render(BrowserDriver::payload($document, $html));

    PdfText::assertSampleText($pdf, 'Sekolah Uji Peramban');
    expect(PdfText::pages($pdf))->toBe(1)
        ->and($pdf)->toContain('DejaVuSans');
});
