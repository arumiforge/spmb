<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Berkas\BerkasFixtures;

/**
 * The public example file of a document type (D-224, D-244): downloadable only while the type is active and its
 * example is shown, as an attachment named after the document.
 */
beforeEach(function (): void {
    school('a');
});

function contohBerkas(DocumentType $type): TestResponse
{
    School::forgetCurrent();
    $response = test()->get('http://a.test/contoh-berkas/'.$type->id);
    school('a');

    return $response;
}

function exampleType(array $attributes = []): DocumentType
{
    $pdf = BerkasFixtures::pdf(2);
    Storage::disk(PrefixStorageTask::DISK)->put('templates/surat-aktif-abc123.pdf', $pdf);

    return DocumentType::factory()->create([
        'name' => 'Surat Keterangan Aktif',
        'template_path' => 'templates/surat-aktif-abc123.pdf',
        'template_name' => 'surat-aktif.pdf',
        'template_enabled' => true,
        ...$attributes,
    ]);
}

it('sends the example as an attachment named after the document', function (): void {
    $type = exampleType();

    $response = contohBerkas($type)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->streamedContent())->toBe(Storage::disk(PrefixStorageTask::DISK)->get('templates/surat-aktif-abc123.pdf'))
        ->and((string) $response->headers->get('Content-Disposition'))->toStartWith('attachment')
        ->toContain('Contoh Surat Keterangan Aktif.pdf');
});

it('hides the example when it is not shown, the type is inactive, the file is gone or the path is odd', function (): void {
    $hidden = exampleType(['template_enabled' => false]);
    $inactive = exampleType(['is_active' => false]);
    $none = DocumentType::factory()->create(['template_path' => null, 'template_enabled' => true]);
    $gone = DocumentType::factory()->create(['template_path' => 'templates/hilang.pdf', 'template_enabled' => true]);
    Storage::disk(PrefixStorageTask::DISK)->put('drafts/1/rahasia.pdf', BerkasFixtures::pdf());
    $outside = DocumentType::factory()->create(['template_path' => 'templates/../drafts/1/rahasia.pdf', 'template_enabled' => true]);
    $trashed = exampleType();
    $trashed->delete();

    foreach ([$hidden, $inactive, $none, $gone, $outside, $trashed] as $type) {
        contohBerkas($type)->assertNotFound();
    }
});
