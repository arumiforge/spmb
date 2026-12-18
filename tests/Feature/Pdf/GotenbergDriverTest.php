<?php

declare(strict_types=1);

use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Drivers\GotenbergDriver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PaperSize;
use App\Pdf\PdfDocument;
use App\Pdf\PdfHtml;
use App\Pdf\PdfOptions;
use App\Pdf\PdfOutput;
use App\Pdf\Samples\SampleDocument;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Pdf\Support\PdfText;

function gotenbergRender(?PdfDocument $document = null): PdfOutput
{
    $document ??= SampleDocument::make('Sekolah Uji');

    return resolve(GotenbergDriver::class)->render($document, resolve(PdfHtml::class)->render($document));
}

/** @return array<string, list<string>> multipart part name => contents (files keyed as name:filename) */
function multipartParts(Request $request): array
{
    $parts = [];

    foreach ($request->data() as $part) {
        $key = $part['name'].(isset($part['filename']) ? ':'.$part['filename'] : '');
        $parts[$key][] = (string) $part['contents'];
    }

    return $parts;
}

describe('with a faked Gotenberg', function (): void {
    beforeEach(function (): void {
        // The environment variable wins over config/pdf.php (`platform.pdf.gotenberg_url`, D-194).
        config(['spmb-settings.env.PDF_GOTENBERG_URL' => 'http://gotenberg.test:3000/']);
    });

    it('posts the HTML, the four fonts and the page set-up to the Chromium route', function (): void {
        Http::fake(['gotenberg.test:3000/*' => Http::response('%PDF-1.7 fake', 200, ['Content-Type' => 'application/pdf'])]);

        $document = new PdfDocument('sample', 'pdf::sample', SampleDocument::make()->data, 'Contoh', 'contoh.pdf', new PdfOptions(PaperSize::F4, landscape: true, marginTop: 25.4));
        $output = gotenbergRender($document);

        expect($output->engine)->toBe(Engine::Gotenberg)
            ->and($output->content)->toBe('%PDF-1.7 fake')
            ->and($output->filename)->toBe('contoh.pdf');

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $parts = multipartParts($request);
            $html = $parts['files:index.html'][0];

            expect($request->url())->toBe('http://gotenberg.test:3000/forms/chromium/convert/html')
                ->and($request->method())->toBe('POST')
                ->and($request->isMultipart())->toBeTrue()
                ->and($html)->toContain('Aisyah Putri Ramadhani')
                ->toContain('url("DejaVuSans-Bold.ttf")')
                ->not->toContain('url("fonts/')
                // F4 landscape: 330 mm x 215 mm.
                ->and($parts['paperWidth'])->toBe(['12.9921'])
                ->and($parts['paperHeight'])->toBe(['8.4646'])
                ->and($parts['marginTop'])->toBe(['1'])
                ->and($parts['marginLeft'])->toBe(['0.5906'])
                ->and($parts['preferCssPageSize'])->toBe(['true'])
                ->and($parts['printBackground'])->toBe(['true']);

            foreach (PdfHtml::fonts() as $name => $path) {
                expect($parts['files:'.$name] ?? null)->toBe([(string) file_get_contents($path)]);
            }

            return true;
        });
    });

    it('fails on an error status without document data in the message', function (): void {
        Http::fake(['*' => Http::response('Internal Server Error: Aisyah', 500)]);

        try {
            gotenbergRender();
            $this->fail('No exception.');
        } catch (PdfEngineFailed $exception) {
            expect($exception->engine)->toBe(Engine::Gotenberg)
                ->and($exception->getMessage())->toBe('PDF engine gotenberg failed: HTTP 500')
                ->not->toContain('Aisyah');
        }
    });

    it('fails when the body is not a PDF', function (): void {
        Http::fake(['*' => Http::response('<html>ok</html>', 200)]);

        expect(fn (): PdfOutput => gotenbergRender())
            ->toThrow(PdfEngineFailed::class, 'PDF engine gotenberg failed: the response is not a PDF');
    });

    it('fails when Gotenberg cannot be reached', function (): void {
        Http::fake(['*' => Http::failedConnection()]);

        try {
            gotenbergRender();
            $this->fail('No exception.');
        } catch (PdfEngineFailed $exception) {
            expect($exception->engine)->toBe(Engine::Gotenberg)
                ->and($exception->getMessage())->toBe('PDF engine gotenberg failed: could not connect or timed out')
                ->and($exception->getPrevious())->not->toBeNull();
        }
    });

    it('fails without a configured URL and sends nothing', function (): void {
        Http::fake();
        config(['spmb-settings.env.PDF_GOTENBERG_URL' => null, 'pdf.gotenberg.url' => '']);

        expect(fn (): PdfOutput => gotenbergRender())
            ->toThrow(PdfEngineFailed::class, 'no Gotenberg URL configured');

        Http::assertNothingSent();
    });

});

it('renders the sample document on a real Gotenberg', function (): void {
    $url = rtrim(resolve(EngineSettings::class)->gotenbergUrl(), '/');
    $reachable = $url !== '' && rescue(
        static fn (): bool => resolve(Factory::class)->connectTimeout(2)->timeout(5)->get($url.'/health')->successful(),
        false,
        report: false,
    );
    PdfText::requireOrSkip($reachable, 'Gotenberg ('.($url === '' ? 'PDF_GOTENBERG_URL not set' : $url).')');
    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext');

    $output = gotenbergRender();

    expect($output->isPdf())->toBeTrue()
        ->and(PdfText::pages($output->content))->toBe(1);
    PdfText::assertSampleText($output->content, 'Sekolah Uji');
});
