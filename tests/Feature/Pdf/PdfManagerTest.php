<?php

declare(strict_types=1);

use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\PdfContext;
use App\Pdf\PdfManager;
use App\Pdf\Samples\SampleDocument;
use Illuminate\Support\Facades\Log;
use Tests\Feature\Pdf\Support\FakePdfDriver;

beforeEach(function (): void {
    config([
        'pdf.default_engine' => 'gotenberg',
        'pdf.engines' => [],
        'pdf.fallback' => ['gotenberg', 'mpdf'],
        'pdf.allowed_engines' => ['gotenberg', 'mpdf', 'browser'],
    ]);
});

it('is the renderer modules get from the container', function (): void {
    expect(resolve(PdfRenderer::class))->toBeInstanceOf(PdfManager::class);
});

it('renders with the default engine when nothing fails', function (): void {
    $fakes = FakePdfDriver::bind();

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make());

    expect($output->engine)->toBe(Engine::Gotenberg)
        ->and($output->isPdf())->toBeTrue()
        ->and($output->failed)->toBe([])
        ->and($output->filename)->toBe('contoh-dokumen.pdf')
        ->and($fakes['gotenberg']->calls)->toBe(1)
        ->and($fakes['mpdf']->calls)->toBe(0);
});

it('falls back to the next engine and logs a warning without document data', function (): void {
    Log::spy();
    $fakes = FakePdfDriver::bind(failing: [Engine::Gotenberg]);

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make('Sekolah Uji'));

    expect($output->engine)->toBe(Engine::Mpdf)
        ->and($output->failed)->toBe([Engine::Gotenberg])
        ->and($output->content)->toStartWith('%PDF-')
        ->and($fakes['gotenberg']->calls)->toBe(1)
        ->and($fakes['mpdf']->calls)->toBe(1);

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
        $logged = $message.json_encode($context, JSON_THROW_ON_ERROR);

        return $context['document_type'] === 'sample'
            && $context['engine'] === 'gotenberg'
            && ! str_contains($logged, 'Aisyah')
            && ! str_contains($logged, 'REG-2027-0042')
            && ! str_contains($logged, 'Sekolah Uji');
    });
});

it('throws when every engine in the chain fails', function (): void {
    Log::spy();
    $fakes = FakePdfDriver::bind(failing: [Engine::Gotenberg, Engine::Mpdf]);

    expect(fn () => resolve(PdfRenderer::class)->render(SampleDocument::make()))
        ->toThrow(PdfEngineFailed::class, 'Every PDF engine failed for sample: gotenberg, mpdf.');

    expect($fakes['gotenberg']->calls)->toBe(1)
        ->and($fakes['mpdf']->calls)->toBe(1)
        ->and($fakes['browser']->calls)->toBe(0);
    Log::shouldHaveReceived('warning')->twice();
});

it('uses the browser engine for a single download when the school chose it', function (): void {
    config(['pdf.engines.card' => 'browser']);
    $fakes = FakePdfDriver::bind();

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'card'));

    expect($output->engine)->toBe(Engine::Browser)
        ->and($output->isPdf())->toBeFalse()
        ->and($fakes['browser']->calls)->toBe(1)
        ->and($fakes['gotenberg']->calls)->toBe(0);
});

it('never uses the browser engine for bulk, email or archive', function (PdfContext $context): void {
    config(['pdf.engines.card' => 'browser', 'pdf.default_engine' => 'browser']);
    $fakes = FakePdfDriver::bind();

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'card'), $context);

    expect($output->engine)->toBe(Engine::Gotenberg)
        ->and($output->isPdf())->toBeTrue()
        ->and($fakes['browser']->calls)->toBe(0);
})->with([PdfContext::Bulk, PdfContext::Email, PdfContext::Archive]);

it('fails for server-only contexts when the plan allows only the browser engine', function (PdfContext $context): void {
    config(['pdf.allowed_engines' => ['browser']]);
    $fakes = FakePdfDriver::bind();

    expect(fn () => resolve(PdfRenderer::class)->render(SampleDocument::make(), $context))
        ->toThrow(PdfEngineFailed::class, 'No PDF engine allowed for sample');

    expect($fakes['browser']->calls)->toBe(0);
})->with([PdfContext::Bulk, PdfContext::Email, PdfContext::Archive]);

it('only uses engines the plan allows', function (): void {
    config(['pdf.allowed_engines' => ['mpdf']]);
    $fakes = FakePdfDriver::bind();

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make());

    expect($output->engine)->toBe(Engine::Mpdf)
        ->and($output->failed)->toBe([])
        ->and($fakes['gotenberg']->calls)->toBe(0);
});

it('does not fall back to an engine the plan does not allow', function (): void {
    Log::spy();
    config(['pdf.allowed_engines' => ['gotenberg', 'browser']]);
    $fakes = FakePdfDriver::bind(failing: [Engine::Gotenberg]);

    expect(fn () => resolve(PdfRenderer::class)->render(SampleDocument::make()))
        ->toThrow(PdfEngineFailed::class, 'Every PDF engine failed for sample: gotenberg.');

    expect($fakes['mpdf']->calls)->toBe(0)
        ->and($fakes['browser']->calls)->toBe(0);
});

it('ignores unknown engine names in the settings', function (): void {
    config([
        'pdf.engines.receipt' => 'wkhtmltopdf',
        'pdf.fallback' => ['dompdf', 'mpdf', 'gotenberg'],
        'pdf.allowed_engines' => ['prince', 'mpdf', 'gotenberg'],
    ]);
    $fakes = FakePdfDriver::bind();

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'receipt'));

    expect($output->engine)->toBe(Engine::Mpdf)
        ->and($fakes['gotenberg']->calls)->toBe(0);
});

it('respects the engine chosen for the document type', function (): void {
    config(['pdf.engines.receipt' => 'mpdf']);
    $fakes = FakePdfDriver::bind();

    expect(resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'receipt'))->engine)->toBe(Engine::Mpdf)
        ->and(resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'card'))->engine)->toBe(Engine::Gotenberg)
        ->and($fakes['mpdf']->calls)->toBe(1)
        ->and($fakes['gotenberg']->calls)->toBe(1);
});

it('falls back from the chosen engine to the fallback chain', function (): void {
    Log::spy();
    config(['pdf.engines.receipt' => 'mpdf']);
    FakePdfDriver::bind(failing: [Engine::Mpdf]);

    $output = resolve(PdfRenderer::class)->render(SampleDocument::make(type: 'receipt'), PdfContext::Email);

    expect($output->engine)->toBe(Engine::Gotenberg)
        ->and($output->failed)->toBe([Engine::Mpdf]);
});
