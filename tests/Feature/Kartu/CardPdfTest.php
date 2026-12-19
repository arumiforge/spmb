<?php

declare(strict_types=1);

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Kartu\Cards\CardDocument;
use App\Modules\Kartu\Cards\CardQr;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Models\CardToken;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Pdf\Contracts\PdfRenderer;
use App\Pdf\Drivers\BrowserDriver;
use App\Pdf\Drivers\GotenbergDriver;
use App\Pdf\Drivers\MpdfDriver;
use App\Pdf\Engine;
use App\Pdf\PdfContext;
use App\Pdf\PdfHtml;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Pdf\Support\BrowserHarness;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Feature\Pdf\Support\PdfText;
use Tests\Support\Applicants;

/*
 * The registration card PDF (D-247, D-248): type `card`, on every engine the school may pick; only the check URL in
 * the QR code; never NIK, NISN, KK or anything about income.
 */

const KARTU_NIK = '3319010101100001';
const KARTU_NISN = '0101234567';
const KARTU_KK = '3319010101100099';

/** @return array{0: Registration, 1: CardToken} */
function kartuCard(): array
{
    $registration = Applicants::registration([
        'full_name' => 'Aisyah Putri Kartu',
        'birth_place' => 'Kota Contoh',
        'nik' => KARTU_NIK,
        'nisn' => KARTU_NISN,
        'kk_number' => KARTU_KK,
    ]);

    return [$registration, resolve(CardTokenService::class)->tokenFor($registration)];
}

/** @return array{0: Registration, 1: CardToken, 2: string} the card and its HTML */
function kartuHtml(): array
{
    [$registration, $card] = kartuCard();

    return [$registration, $card, resolve(PdfHtml::class)->render(resolve(CardDocument::class)->build($registration, $card))];
}

beforeEach(function (): void {
    school('a');
    schoolSetting('a', 'school.identity.name', 'Sekolah Uji Kartu');
    schoolSetting('a', 'card.note', 'Bawa kartu ini saat tes.');
});

it('builds a card document with the details, the note and the photo box', function (): void {
    [$registration, $card, $html] = kartuHtml();
    $document = resolve(CardDocument::class)->build($registration, $card);

    expect($document->type)->toBe('card')
        ->and($document->filename)->toBe('kartu-pendaftaran-'.$registration->registration_number.'.pdf')
        ->and($document->data['photo'])->toBeNull()
        ->and($html)->toContain('Sekolah Uji Kartu')
        ->toContain($registration->registration_number)
        ->toContain('Aisyah Putri Kartu')
        ->toContain('Tempel pas foto 3 × 4')
        ->toContain('Bawa kartu ini saat tes.')
        ->toContain('gunting di sini')
        ->toContain('<svg')
        ->not->toContain(KARTU_NIK)
        ->not->toContain(KARTU_NISN)
        ->not->toContain(KARTU_KK);
});

it('puts only the absolute check URL in the QR code', function (): void {
    [$registration, $card] = kartuCard();
    $document = resolve(CardDocument::class)->build($registration, $card);
    $url = CardDocument::checkUrl($card);

    expect($url)->toStartWith('http')->toEndWith('/kartu/'.$card->token)
        ->and($document->data['qr'])->toBe(resolve(CardQr::class)->svg($url))
        ->and($document->data['qr'])->toStartWith('<svg')
        ->not->toContain('<?xml')
        ->and(resolve(CardQr::class)->svg($url.'x'))->not->toBe($document->data['qr']);
});

it('shows the photo of the document type marked for the card, unless it was refused', function (): void {
    [$registration, $card] = kartuCard();
    $type = DocumentType::factory()->create(['show_on_card' => true]);
    $image = imagecreatetruecolor(600, 800);
    ob_start();
    imagepng($image);
    Storage::disk(PrefixStorageTask::DISK)->put('berkas/foto-kartu.png', (string) ob_get_clean());

    $document = StudentDocument::query()->create([
        'registration_id' => $registration->id,
        'student_id' => $registration->student_id,
        'document_type_id' => $type->id,
        'status' => StudentDocumentStatus::Diunggah,
    ]);
    $version = StudentDocumentVersion::query()->create([
        'student_document_id' => $document->id,
        'file_path' => 'berkas/foto-kartu.png',
        'original_name' => 'foto.png',
        'mime' => 'image/png',
        'size_bytes' => 100,
        'sha256' => str_repeat('a', 64),
    ]);
    $document->update(['current_version_id' => $version->id]);

    $photo = resolve(CardDocument::class)->build($registration, $card)->data['photo'];

    expect($photo)->toStartWith('data:image/jpeg;base64,');
    [$width, $height] = (array) getimagesizefromstring((string) base64_decode(substr((string) $photo, 23), true));
    expect(max($width, $height))->toBeLessThanOrEqual(360);

    $document->update(['status' => StudentDocumentStatus::Ditolak]);

    expect(resolve(CardDocument::class)->build($registration, $card)->data['photo'])->toBeNull();
});

it('uses the engine the school chose for the card', function (string $engine): void {
    FakePdfDriver::bind();
    schoolSetting('a', 'pdf.engine.card', $engine);
    [$registration, $card] = kartuCard();

    $output = resolve(PdfRenderer::class)->render(resolve(CardDocument::class)->build($registration, $card), PdfContext::Download);

    expect($output->engine)->toBe(Engine::from($engine))
        ->and($output->filename)->toBe(CardDocument::filename($registration));
})->with(['gotenberg', 'mpdf', 'browser']);

it('renders a real card with mPDF', function (): void {
    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext (poppler-utils)');
    [$registration, $card] = kartuCard();
    $document = resolve(CardDocument::class)->build($registration, $card);

    $output = resolve(MpdfDriver::class)->render($document, resolve(PdfHtml::class)->render($document));
    $text = PdfText::of($output->content);

    expect($output->isPdf())->toBeTrue()
        ->and(PdfText::pages($output->content))->toBe(1)
        ->and($text)->toContain('Sekolah Uji Kartu')
        ->toContain($registration->registration_number)
        ->toContain('Aisyah Putri Kartu')
        ->toContain('gunting di sini')
        ->not->toContain(KARTU_NIK);
});

it('sends the card HTML with the QR code to Gotenberg', function (): void {
    config(['spmb-settings.env.PDF_GOTENBERG_URL' => 'http://gotenberg.test:3000/']);
    Http::fake(['gotenberg.test:3000/*' => Http::response('%PDF-1.7 kartu', 200, ['Content-Type' => 'application/pdf'])]);
    [$registration, $card] = kartuCard();
    $document = resolve(CardDocument::class)->build($registration, $card);

    $output = resolve(GotenbergDriver::class)->render($document, resolve(PdfHtml::class)->render($document));

    expect($output->content)->toBe('%PDF-1.7 kartu');
    Http::assertSent(function (Request $request) use ($registration): bool {
        $html = collect($request->data())->firstWhere('filename', 'index.html')['contents'] ?? '';

        expect((string) $html)->toContain($registration->registration_number)->toContain('<svg')->not->toContain(KARTU_NIK);

        return true;
    });
});

it('gives the browser engine a page that carries the card', function (): void {
    [$registration, $card] = kartuCard();
    $document = resolve(CardDocument::class)->build($registration, $card);
    $html = resolve(PdfHtml::class)->render($document);
    config([BrowserDriver::ENTRY_KEY => 'resources/js/pdf/browser.js']);
    test()->withoutVite();

    $output = resolve(BrowserDriver::class)->render($document, $html);

    expect($output->isPdf())->toBeFalse()
        ->and($output->content)->toContain($registration->registration_number)->toContain('svg')->not->toContain(KARTU_NIK);

    PdfText::requireOrSkip(BrowserHarness::available(), 'Chrome or Chromium and node_modules (pdfmake, html-to-pdfmake)');
    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext (poppler-utils)');

    $text = PdfText::of(BrowserHarness::render(BrowserDriver::payload($document, $html)));

    expect($text)->toContain($registration->registration_number)->toContain('Aisyah Putri Kartu');
});
