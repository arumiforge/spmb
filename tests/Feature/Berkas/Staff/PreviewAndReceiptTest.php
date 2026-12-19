<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Staff\BerkasCopy;
use App\Modules\Berkas\Staff\BerkasReceiptPdf;
use App\Modules\Berkas\Staff\RegistrationDocumentsData;
use App\Modules\Berkas\Uploads\UploadService;
use App\Pdf\PdfHtml;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Support\StaffAccounts;

/**
 * Staff-only file previews through short-lived signed links, and the paper receipt PDF (R13).
 */
beforeEach(function (): void {
    school('a');
});

it('shows a file to staff who may see registrations through a short-lived signed link', function (SchoolRole $role, int $status): void {
    $pdf = BerkasFixtures::pdf(2);
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, Fx::uploadType(), contents: $pdf);
    $version = StudentDocumentVersion::query()->findOrFail($document->current_version_id);
    $url = RegistrationDocumentsData::previewUrl($version);
    $staff = StaffAccounts::make($role);

    $response = $this->actingAs($staff, 'web')->get('http://a.test'.$url)->assertStatus($status);

    if ($status === 200) {
        expect($response->streamedContent())->toBe($pdf)
            ->and($response->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($response->headers->get('Content-Disposition'))->toStartWith('inline');
    }
})->with([
    'panitia' => [SchoolRole::Panitia, 200],
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'bendahara (may view registrations)' => [SchoolRole::Bendahara, 200],
    'petugas perlengkapan' => [SchoolRole::PetugasPerlengkapan, 403],
    'petugas tes' => [SchoolRole::PetugasTes, 403],
]);

it('refuses an unsigned, altered or expired preview link and guests', function (): void {
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, Fx::uploadType());
    $version = StudentDocumentVersion::query()->findOrFail($document->current_version_id);
    $url = RegistrationDocumentsData::previewUrl($version);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    expect($url)->not->toContain((string) $registration->student->nik);

    $this->get('http://a.test'.$url)->assertRedirect('/masuk');
    $this->actingAs($panitia, 'web')->get('http://a.test/admin/berkas/versi/'.$version->id)->assertForbidden();
    $this->actingAs($panitia, 'web')->get('http://a.test'.str_replace('signature=', 'signature=0', $url))->assertForbidden();

    $this->travel(UploadService::PREVIEW_MINUTES + 1)->minutes();
    $this->actingAs($panitia, 'web')->get('http://a.test'.$url)->assertForbidden();
});

it('builds the paper receipt with the received documents and the school note', function (): void {
    schoolSetting('a', 'staff.receipt_note', 'Simpan tanda terima ini sampai daftar ulang.');
    schoolSetting('a', 'school.identity.name', 'Sekolah Uji Tanda Terima');
    $panitia = StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Rina Petugas']);
    $skl = Fx::paperType(['code' => 'skl', 'name' => 'Surat Keterangan Lulus']);
    $akta = Fx::paperType(['code' => 'akta', 'name' => 'Akta Kelahiran']);
    $registration = Fx::registration(['full_name' => 'Ani Lestari'], ['registration_number' => 'TT-0001']);

    $this->actingAs($panitia, 'web')->withHeader('Accept', 'application/json')
        ->post(Fx::base($registration, $skl).'/terima', ['receipt_note' => 'Fotokopi dilegalisir'])->assertRedirect();

    school('a');
    $document = resolve(BerkasReceiptPdf::class)->document($registration, $panitia);
    $html = resolve(PdfHtml::class)->render($document);

    expect($document->type)->toBe('receipt')
        ->and($document->data['rows'])->toHaveCount(1)
        ->and($document->data['rows'][0]['name'])->toBe('Surat Keterangan Lulus')
        ->and($document->data['rows'][0]['receivedBy'])->toBe('Rina Petugas')
        ->and($document->data['note'])->toBe('Simpan tanda terima ini sampai daftar ulang.')
        ->and($document->filename)->toEndWith('.pdf')->not->toContain('Ani')
        ->and($html)->toContain('Sekolah Uji Tanda Terima')
        ->toContain('TT-0001')
        ->toContain('Ani Lestari')
        ->toContain('Surat Keterangan Lulus')
        ->toContain('Fotokopi dilegalisir')
        ->toContain('Simpan tanda terima ini sampai daftar ulang.')
        ->not->toContain('Akta Kelahiran')
        ->and($akta->id)->toBeInt();
});

it('says so on the receipt when nothing was received yet and leaves the note out when unset', function (): void {
    $registration = Fx::registration();
    school('a');
    $document = resolve(BerkasReceiptPdf::class)->document($registration, StaffAccounts::make(SchoolRole::Panitia));
    $html = resolve(PdfHtml::class)->render($document);

    expect($document->data['rows'])->toBe([])
        ->and($document->data['note'])->toBe('')
        ->and($html)->toContain(e(BerkasCopy::get('receipt.none')));
});

it('serves the receipt PDF to checking staff, privately', function (): void {
    FakePdfDriver::bind();
    $registration = Fx::registration();
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $response = $this->actingAs($panitia, 'web')->get('http://a.test/admin/berkas/'.$registration->id.'/tanda-terima')->assertOk();

    expect($response->headers->get('Content-Type'))->toBeIn(['application/pdf', 'text/html; charset=UTF-8'])
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    if ($response->headers->get('Content-Type') === 'application/pdf') {
        expect($response->getContent())->toStartWith('%PDF')
            ->and($response->headers->get('Content-Disposition'))->toStartWith('inline; filename="');
    }
});
