<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Billing\Documents\BillingPdfDocuments;
use App\Central\Billing\Models\Invoice;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Pdf\Archive\PdfArchive;
use App\Pdf\Archive\PdfArchiver;
use App\Pdf\Contracts\EngineSettings;
use App\Pdf\Engine;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Central\Billing\Documents\Support\BillingDocumentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Feature\Pdf\Support\PdfText;
use Tests\Support\StaffAccounts;

/**
 * Invoice and receipt PDFs (D-233): rendered on the school's engine within its plan, archived once in the school's
 * own archive, served from the archive by the Platform Admin and the school's Super Admin.
 */
beforeEach(function (): void {
    resolve(PlatformSettings::class)->set('platform.identity.name', 'Penerbit Uji');
    resolve(PlatformSettings::class)->set('platform.identity.bank_accounts', [['bank' => 'Bank Uji', 'number' => '0001112223', 'holder' => 'Penerbit Uji']]);
    schoolSetting('a', 'school.identity.name', 'Sekolah Uji Tagihan');
    School::forgetCurrent();
});

/** @return list<PdfArchive> archive rows of the school, oldest first */
$b2Archives = static fn (School $school): array => $school->execute(
    static fn (): array => PdfArchive::query()->orderBy('id')->get()->all(),
);

it('renders and archives the invoice and the receipt on every server engine', function (string $engine) use ($b2Archives): void {
    if ($engine === 'gotenberg') {
        school('a');
        $url = rtrim(resolve(EngineSettings::class)->gotenbergUrl(), '/');
        $reachable = $url !== '' && rescue(
            static fn (): bool => resolve(Factory::class)->connectTimeout(2)->timeout(5)->get($url.'/health')->successful(),
            false,
            report: false,
        );
        School::forgetCurrent();
        PdfText::requireOrSkip($reachable, 'Gotenberg ('.($url === '' ? 'PDF_GOTENBERG_URL not set' : $url).')');
    }

    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext');
    schoolSetting('a', 'pdf.engine.invoice', $engine);
    schoolSetting('a', 'pdf.engine.receipt', $engine);
    schoolSetting('a', 'pdf.fallback', []);
    $school = school('a', makeCurrent: false);

    $invoice = BillingDocumentFixtures::invoice($school);
    expect($invoice->pdf_archive_id)->not->toBeNull()
        ->and(School::current())->toBeNull();

    $invoicePdf = resolve(BillingDocuments::class)->invoicePdf($invoice->fresh() ?? $invoice);
    $text = PdfText::flat($invoicePdf->content);

    foreach (['Penerbit Uji', 'Tagihan', 'INV-2027-000001', 'Sekolah Uji Tagihan', '10 Maret 2027', '24 Maret 2027', 'Paket Dasar', '1 April 2027', '31 Maret 2028', 'Rp 1.200.000', 'Belum dibayar', 'Bank Uji 0001112223'] as $expected) {
        expect($text)->toContain($expected);
    }

    $payment = BillingDocumentFixtures::confirmedPayment($invoice);
    expect($payment->receipt_number)->toBe('KWT-2027-000001')
        ->and($payment->receipt_pdf_archive_id)->not->toBeNull();

    $receipt = PdfText::flat(resolve(BillingDocuments::class)->receiptPdf($payment)->content);

    foreach (['Penerbit Uji', 'Kuitansi', 'KWT-2027-000001', 'INV-2027-000001', 'Sekolah Uji Tagihan', 'Bu Sari', '12 Maret 2027', 'Transfer bank', 'Rp 1.200.000', '31 Maret 2028'] as $expected) {
        expect($receipt)->toContain($expected);
    }

    expect($receipt)->not->toContain('REF-RAHASIA-123')->not->toContain('Catatan internal');

    $archives = $b2Archives($school);
    expect(array_map(static fn (PdfArchive $row): string => $row->document_type, $archives))->toBe(['invoice', 'receipt'])
        ->and(array_map(static fn (PdfArchive $row): Engine => $row->engine, $archives))->toBe([Engine::from($engine), Engine::from($engine)])
        ->and($archives[0]->id)->toBe($invoice->fresh()?->pdf_archive_id)
        ->and($archives[1]->id)->toBe($payment->receipt_pdf_archive_id)
        ->and($archives[0]->subject_id)->toBe((string) $invoice->id);

    // The receipt is archived once: downloading it again serves the same file.
    expect(resolve(BillingDocuments::class)->receiptPdf($payment->fresh() ?? $payment)->content)
        ->toBe($school->execute(static fn (): string => (string) resolve(PdfArchiver::class)->disk()->get($archives[1]->path)))
        ->and($b2Archives($school))->toHaveCount(2);
})->with(['mpdf', 'gotenberg']);

it('archives on a server engine when the school chose the browser engine', function () use ($b2Archives): void {
    FakePdfDriver::bind();
    schoolSetting('a', 'pdf.engine.invoice', 'browser');
    $school = school('a', makeCurrent: false);

    BillingDocumentFixtures::invoice($school);

    expect($b2Archives($school)[0]->engine->rendersOnServer())->toBeTrue();
});

it('uses only engines the school\'s plan allows', function () use ($b2Archives): void {
    FakePdfDriver::bind();
    schoolSetting('a', 'pdf.engine.invoice', 'gotenberg');
    $school = school('a', makeCurrent: false);

    $invoice = BillingDocumentFixtures::invoice($school);
    $invoice->subscription->plan?->setLimit(PlanLimitKey::PdfEngines, ['mpdf']);
    Invoice::withoutTimestamps(static fn (): bool => $invoice->forceFill(['pdf_archive_id' => null])->save());

    resolve(BillingDocuments::class)->invoicePdf($invoice);

    expect(array_map(static fn (PdfArchive $row): Engine => $row->engine, $b2Archives($school)))->toBe([Engine::Gotenberg, Engine::Mpdf]);
});

it('keeps the invoice when the PDF cannot be made and makes it on the first download', function () use ($b2Archives): void {
    FakePdfDriver::bind([Engine::Gotenberg, Engine::Mpdf]);
    Log::spy();
    $school = school('a', makeCurrent: false);

    $invoice = BillingDocumentFixtures::invoice($school);

    expect($invoice->exists)->toBeTrue()
        ->and($invoice->pdf_archive_id)->toBeNull()
        ->and($b2Archives($school))->toBe([])
        ->and(School::current())->toBeNull();
    Log::shouldHaveReceived('warning')->withArgs(static fn (string $message, array $context): bool => ($context['document'] ?? null) === 'invoice' && ($context['id'] ?? null) === $invoice->id)->once();

    FakePdfDriver::bind();
    $pdf = resolve(BillingDocuments::class)->invoicePdf($invoice);

    expect($pdf->filename)->toBe('tagihan-INV-2027-000001.pdf')
        ->and($pdf->content)->toBe(FakePdfDriver::pdf('gotenberg'))
        ->and($invoice->fresh()?->pdf_archive_id)->toBe($b2Archives($school)[0]->id);
});

it('archives the invoice again once it is paid, and again when its file was changed', function () use ($b2Archives): void {
    FakePdfDriver::bind();
    $school = school('a', makeCurrent: false);
    $invoice = BillingDocumentFixtures::invoice($school);
    $first = $invoice->pdf_archive_id;

    resolve(BillingDocuments::class)->invoicePdf($invoice);
    expect($b2Archives($school))->toHaveCount(1);

    BillingDocumentFixtures::confirmedPayment($invoice);
    resolve(BillingDocuments::class)->invoicePdf($invoice);
    $paidCopy = $invoice->fresh()?->pdf_archive_id;

    expect($paidCopy)->not->toBe($first)
        ->and($b2Archives($school))->toHaveCount(3);

    resolve(BillingDocuments::class)->invoicePdf($invoice->fresh() ?? $invoice);
    expect($b2Archives($school))->toHaveCount(3);

    $school->execute(static function () use ($paidCopy): void {
        $archive = PdfArchive::query()->findOrFail($paidCopy);
        Storage::disk('school')->put($archive->path, '%PDF-1.4 tampered');
    });

    $served = resolve(BillingDocuments::class)->invoicePdf($invoice->fresh() ?? $invoice);

    expect($served->content)->toBe(FakePdfDriver::pdf('gotenberg'))
        ->and($invoice->fresh()?->pdf_archive_id)->not->toBe($paidCopy)
        ->and($b2Archives($school))->toHaveCount(4);
});

it('shows the paid date on a paid invoice', function (): void {
    $school = school('a', makeCurrent: false);
    FakePdfDriver::bind();
    $invoice = BillingDocumentFixtures::invoice($school);
    BillingDocumentFixtures::confirmedPayment($invoice);

    $data = $school->execute(static fn (): array => resolve(BillingPdfDocuments::class)->invoice($invoice, $school)->data);

    expect($data['status'])->toBe('Lunas')
        ->and($data['paid'])->toBeTrue()
        ->and($data['paidOn'])->toBe(BillingPdfDocuments::date(now()->toImmutable()->setTimezone('Asia/Jakarta')))
        ->and($data['unpaid'])->toBeFalse();
});

it('formats Rupiah amounts', function (string $amount, string $expected): void {
    expect(BillingPdfDocuments::rupiah($amount))->toBe($expected);
})->with([
    ['1200000.00', 'Rp 1.200.000'],
    ['250000', 'Rp 250.000'],
    ['999.50', 'Rp 999,50'],
    ['0.00', 'Rp 0'],
    ['12345678901.05', 'Rp 12.345.678.901,05'],
]);

describe('downloads', function (): void {
    beforeEach(function (): void {
        FakePdfDriver::bind();
    });

    it('lets the school Super Admin download its own invoice and receipt', function (): void {
        $school = school('a', makeCurrent: false);
        $invoice = BillingDocumentFixtures::invoice($school);
        $payment = BillingDocumentFixtures::confirmedPayment($invoice);
        $school->makeCurrent();
        $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
        School::forgetCurrent();

        $this->actingAs($owner, 'web')->get('http://a.test/langganan/tagihan/'.$invoice->id.'/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('tagihan-INV-2027-000001.pdf');
        $this->actingAs($owner, 'web')->get('http://a.test/langganan/kuitansi/'.$payment->id.'/pdf')
            ->assertOk()
            ->assertDownload('kuitansi-KWT-2027-000001.pdf');

        expect(route('langganan.dokumen.tagihan', ['invoice' => $invoice->id], false))->toBe('/langganan/tagihan/'.$invoice->id.'/pdf')
            ->and(route('langganan.dokumen.kuitansi', ['payment' => $payment->id], false))->toBe('/langganan/kuitansi/'.$payment->id.'/pdf');
    });

    it('refuses school staff without the subscription permission and guests', function (SchoolRole $role): void {
        $school = school('a', makeCurrent: false);
        $invoice = BillingDocumentFixtures::invoice($school);
        $payment = BillingDocumentFixtures::confirmedPayment($invoice);
        $school->makeCurrent();
        $staff = StaffAccounts::make($role);
        School::forgetCurrent();

        foreach (['/langganan/tagihan/'.$invoice->id.'/pdf', '/langganan/kuitansi/'.$payment->id.'/pdf'] as $path) {
            $this->actingAs($staff, 'web')->get('http://a.test'.$path)->assertForbidden();
            auth()->forgetGuards();
            $this->get('http://a.test'.$path)->assertRedirect();
        }
    })->with([SchoolRole::AdminSekolah, SchoolRole::Bendahara]);

    it('has no receipt before the payment is confirmed', function (): void {
        $school = school('a', makeCurrent: false);
        $invoice = BillingDocumentFixtures::invoice($school);
        $payment = BillingDocumentFixtures::confirmedPayment($invoice);
        $payment->forceFill(['receipt_number' => null])->save();
        $school->makeCurrent();
        $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
        School::forgetCurrent();

        $this->actingAs($owner, 'web')->get('http://a.test/langganan/kuitansi/'.$payment->id.'/pdf')->assertNotFound();
        $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')
            ->get('http://localhost/pembayaran/'.$payment->id.'/kuitansi/pdf')->assertNotFound();
    });

    it('lets the Platform Admin download any school\'s invoice and receipt on the central host', function (): void {
        $school = school('a', makeCurrent: false);
        $invoice = BillingDocumentFixtures::invoice($school);
        $payment = BillingDocumentFixtures::confirmedPayment($invoice);
        $admin = PlatformUser::factory()->twoFactor()->create();

        $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/tagihan/'.$invoice->id.'/pdf')
            ->assertOk()
            ->assertDownload('tagihan-INV-2027-000001.pdf');
        $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/'.$payment->id.'/kuitansi/pdf')
            ->assertOk()
            ->assertDownload('kuitansi-KWT-2027-000001.pdf');
        $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/tagihan/999999/pdf')->assertNotFound();

        expect(School::current())->toBeNull()
            ->and(route('platform.pembayaran.tagihan.pdf', ['invoice' => $invoice->id], false))->toBe('/pembayaran/tagihan/'.$invoice->id.'/pdf')
            ->and(route('platform.pembayaran.kuitansi.pdf', ['payment' => $payment->id], false))->toBe('/pembayaran/'.$payment->id.'/kuitansi/pdf');
    });

    it('refuses the platform downloads to guests and school staff', function (): void {
        $school = school('a', makeCurrent: false);
        $invoice = BillingDocumentFixtures::invoice($school);
        $school->makeCurrent();
        $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
        School::forgetCurrent();

        $this->getJson('http://localhost/pembayaran/tagihan/'.$invoice->id.'/pdf')->assertUnauthorized();
        $this->actingAs($owner, 'web')->getJson('http://localhost/pembayaran/tagihan/'.$invoice->id.'/pdf')->assertUnauthorized();
    });
});
