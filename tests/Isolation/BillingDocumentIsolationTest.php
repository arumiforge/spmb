<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Documents\BillingDocuments;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Pdf\Archive\PdfArchive;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Central\Billing\Documents\Support\BillingDocumentFixtures;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\StaffAccounts;

/**
 * Invoice and receipt PDFs (D-233): each school's documents are archived in that school's own database and storage
 * only, a school's Super Admin reaches only its own rows, the Platform Admin routes live on the central hosts only,
 * and archiving for one school never leaves another school (or a school instead of none) current.
 */
beforeEach(function (): void {
    FakePdfDriver::bind();
});

/** @return array{0: list<string>, 1: list<string>} archive paths of the school, and the files on its disk */
$b2IsoStored = static fn (School $school): array => $school->execute(static fn (): array => [
    PdfArchive::query()->orderBy('id')->pluck('path')->all(),
    Storage::disk('school')->allFiles('pdf-arsip'),
]);

it('archives each school\'s documents in its own database and storage only', function () use ($b2IsoStored): void {
    $schoolA = school('a', makeCurrent: false);
    $schoolB = school('b', makeCurrent: false);
    School::forgetCurrent();

    $invoiceA = BillingDocumentFixtures::invoice($schoolA, 'dasar-a');
    BillingDocumentFixtures::confirmedPayment($invoiceA);

    [$rowsA, $filesA] = $b2IsoStored($schoolA);
    [$rowsB, $filesB] = $b2IsoStored($schoolB);

    expect($rowsA)->toHaveCount(2)
        ->and($filesA)->toEqualCanonicalizing($rowsA)
        ->and($rowsB)->toBe([])
        ->and($filesB)->toBe([])
        ->and(School::current())->toBeNull();
});

it('restores the current school after archiving another school\'s document', function () use ($b2IsoStored): void {
    $schoolA = school('a', makeCurrent: false);
    $schoolB = school('b', makeCurrent: false);
    $invoiceB = BillingDocumentFixtures::invoice($schoolB, 'dasar-b');

    $schoolA->makeCurrent();
    resolve(BillingDocuments::class)->invoicePdf($invoiceB);

    expect(School::current()?->id)->toBe($schoolA->id)
        ->and($b2IsoStored($schoolA)[0])->toBe([])
        ->and($b2IsoStored($schoolB)[0])->toHaveCount(1);
});

it('keeps a school\'s Super Admin to its own invoices and receipts', function (): void {
    $schoolA = school('a', makeCurrent: false);
    $schoolB = school('b', makeCurrent: false);
    $invoiceA = BillingDocumentFixtures::invoice($schoolA, 'dasar-a');
    $paymentA = BillingDocumentFixtures::confirmedPayment($invoiceA);
    $invoiceB = BillingDocumentFixtures::invoice($schoolB, 'dasar-b');
    $paymentB = BillingDocumentFixtures::confirmedPayment($invoiceB);

    $schoolA->makeCurrent();
    $ownerA = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    foreach (['a', 'b', 'a'] as $_) {
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/tagihan/'.$invoiceB->id.'/pdf')->assertNotFound();
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/kuitansi/'.$paymentB->id.'/pdf')->assertNotFound();
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/tagihan/'.$invoiceA->id.'/pdf')->assertOk()->assertDownload('tagihan-'.$invoiceA->number.'.pdf');
        $this->actingAs($ownerA, 'web')->get('http://a.test/langganan/kuitansi/'.$paymentA->id.'/pdf')->assertOk()->assertDownload('kuitansi-'.$paymentA->receipt_number.'.pdf');
        expect(School::current())->toBeNull();
    }

    // A's account has no role on B's host: refused, never B's PDF.
    $response = $this->actingAs($ownerA, 'web')->get('http://b.test/langganan/tagihan/'.$invoiceB->id.'/pdf');
    expect($response->status())->toBeIn([302, 403, 404])
        ->and((string) $response->getContent())->not->toStartWith('%PDF-');
});

it('serves the Platform Admin downloads on central hosts only, from the school\'s own archive', function () use ($b2IsoStored): void {
    $schoolA = school('a', makeCurrent: false);
    $schoolB = school('b', makeCurrent: false);
    $invoiceB = BillingDocumentFixtures::invoice($schoolB, 'dasar-b');
    $paymentB = BillingDocumentFixtures::confirmedPayment($invoiceB);
    $admin = PlatformUser::factory()->twoFactor()->create();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($admin, 'platform')->get('http://'.$key.'.test/pembayaran/tagihan/'.$invoiceB->id.'/pdf')->assertNotFound();
        $this->actingAs($admin, 'platform')->get('http://'.$key.'.test/pembayaran/'.$paymentB->id.'/kuitansi/pdf')->assertNotFound();
    }

    $before = $b2IsoStored($schoolB)[0];
    $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/tagihan/'.$invoiceB->id.'/pdf')->assertOk();
    $this->actingAs($admin, 'platform')->get('http://localhost/pembayaran/'.$paymentB->id.'/kuitansi/pdf')->assertOk();

    expect(School::current())->toBeNull()
        ->and($b2IsoStored($schoolA))->toBe([[], []])
        ->and($b2IsoStored($schoolB)[0])->toHaveCount(count($before) + 1);
});
