<?php

declare(strict_types=1);

use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Support\Presets\PresetFiles;

/**
 * Uploads of the public form (D-244): the rules per document type, photo re-encoding, the plan's storage, one file
 * per type, deleting and the signed preview, always on the draft of the applicant's own session.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @param  array<string, string>  $session
 */
function unggah(array $session, DocumentType|int $type, string $name, string $contents): TestResponse
{
    $id = $type instanceof DocumentType ? $type->id : $type;

    $response = BerkasFixtures::session($session)->post('http://a.test/daftar/berkas/'.$id, ['file' => BerkasFixtures::file($name, $contents)], ['Accept' => 'application/json']);
    school('a');

    return $response;
}

function berkasDisk(): FilesystemAdapter
{
    school('a');
    $disk = Storage::disk(PrefixStorageTask::DISK);
    assert($disk instanceof FilesystemAdapter);

    return $disk;
}

it('keeps a PDF as sent and answers with a preview link', function (): void {
    [$draft, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 2048]);
    $pdf = BerkasFixtures::pdf(3);
    $this->travel(10)->minutes();

    $response = unggah($session, $type, 'surat aktif.pdf', $pdf)->assertCreated()
        ->assertJsonPath('name', 'surat aktif.pdf')
        ->assertJsonPath('mime', 'application/pdf')
        ->assertJsonPath('size', strlen($pdf));

    $upload = UploadDraft::query()->sole();
    $disk = berkasDisk();

    expect($upload->registration_draft_id)->toBe($draft->id)
        ->and($upload->file_path)->toStartWith('drafts/'.$draft->id.'/')->toEndWith('.pdf')
        ->and($upload->file_path)->not->toContain('surat')
        ->and($disk->get($upload->file_path))->toBe($pdf)
        ->and($upload->sha256)->toBe(hash('sha256', $pdf))
        ->and($response->json('preview_url'))->toStartWith('/daftar/berkas/'.$upload->id.'/lihat?expires=')
        ->and($draft->fresh()?->expires_at->greaterThan($draft->expires_at))->toBeTrue();
});

it('re-encodes a photo smaller, turns it upright and drops its metadata', function (): void {
    schoolSetting('a', 'documents.image_max_edge', 400);
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png', 'max_size_kb' => 2048]);
    $photo = BerkasFixtures::jpeg(1200, 600, 100, orientation: 6);

    unggah($session, $type, 'foto.JPEG', $photo)->assertCreated()->assertJsonPath('mime', 'image/jpeg');

    $upload = UploadDraft::query()->sole();
    $stored = berkasDisk()->get($upload->file_path);
    $path = berkasDisk()->path($upload->file_path);
    $size = getimagesize($path);

    expect($upload->file_path)->toEndWith('.jpg')
        ->and($upload->size_bytes)->toBe(strlen((string) $stored))->toBeLessThan(strlen($photo))
        ->and($size[0] ?? null)->toBe(200)
        ->and($size[1] ?? null)->toBe(400)
        ->and((string) $stored)->not->toContain('KameraRahasia')
        ->and(@exif_read_data($path))->not->toHaveKey('Orientation');
});

it('keeps a PNG a PNG', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'png', 'max_size_kb' => 2048]);

    unggah($session, $type, 'foto.png', BerkasFixtures::png(50, 40))->assertCreated()->assertJsonPath('mime', 'image/png');

    expect(getimagesize(berkasDisk()->path(UploadDraft::query()->sole()->file_path)))->toMatchArray([0 => 50, 1 => 40, 'mime' => 'image/png']);
});

it('refuses a file the document type does not take', function (string $name, string $contents, string $extensions): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => $extensions]);

    unggah($session, $type, $name, $contents)->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => 'Jenis berkas ini belum bisa diterima.']);

    expect(UploadDraft::query()->count())->toBe(0)
        ->and(berkasDisk()->allFiles('drafts'))->toBe([]);
})->with([
    'wrong extension' => ['foto.gif', 'GIF89a', 'jpg,jpeg,png,pdf'],
    'pdf not allowed' => ['surat.pdf', BerkasFixtures::pdf(), 'jpg,jpeg,png'],
    'png content named pdf' => ['surat.pdf', PresetFiles::png(), 'jpg,jpeg,png,pdf'],
    'text named jpg' => ['foto.jpg', "<?php echo 'hai';", 'jpg,jpeg,png,pdf'],
    'pdf content named jpg' => ['foto.jpg', BerkasFixtures::pdf(), 'jpg,jpeg,png,pdf'],
]);

it('names the accepted types in the refusal', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png,pdf']);

    unggah($session, $type, 'foto.gif', 'GIF89a')
        ->assertJsonValidationErrors(['file' => 'Pilih berkas JPG, PNG atau PDF.']);
});

it('refuses files that are too big', function (): void {
    schoolSetting('a', 'documents.image_upload_limit_kb', 100);
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png,pdf', 'max_size_kb' => 2]);

    unggah($session, $type, 'surat.pdf', BerkasFixtures::pdf(3))
        ->assertJsonValidationErrors(['file' => 'Ukuran berkas lebih dari 2 KB.']);
    unggah($session, $type, 'foto.jpg', BerkasFixtures::jpeg(600, 600))
        ->assertJsonValidationErrors(['file' => 'Ukuran foto lebih dari 100 KB.']);
    unggah($session, $type, 'foto.jpg', BerkasFixtures::jpeg(150, 150, 100))
        ->assertJsonValidationErrors(['file' => 'Ukuran berkas lebih dari']);

    expect(UploadDraft::query()->count())->toBe(0);
});

it('refuses a photo GD cannot read', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $broken = substr(BerkasFixtures::jpeg(40, 40), 0, 200);

    unggah($session, $type, 'foto.jpg', $broken)->assertJsonValidationErrors(['file' => 'Foto ini tidak bisa dibuka.']);
});

it('refuses politely when the plan\'s storage is full', function (): void {
    [$draft, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Paket Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::StorageMb, 1);
    school('a', makeCurrent: false)->forceFill(['plan_id' => $plan->id])->save();
    $other = DocumentType::factory()->create();
    UploadDraft::query()->create([
        'registration_draft_id' => $draft->id, 'document_type_id' => $other->id, 'file_path' => 'drafts/x/y.pdf',
        'original_name' => 'y.pdf', 'mime' => 'application/pdf', 'size_bytes' => 1024 * 1024 - 2048, 'sha256' => str_repeat('0', 64),
    ]);

    unggah($session, $type, 'surat.pdf', BerkasFixtures::pdf(3))
        ->assertJsonValidationErrors(['file' => 'Maaf, ruang penyimpanan berkas sekolah sedang penuh']);
    unggah($session, $type, 'surat.pdf', BerkasFixtures::pdf(1))->assertCreated();

    school('a');
    expect(resolve(UploadService::class)->usedBytes())->toBe(1024 * 1024 - 2048 + 1024);
});

it('counts document versions in the storage used', function (): void {
    [$draft] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $file = BerkasFixtures::file('surat.pdf', BerkasFixtures::pdf(2));

    resolve(UploadService::class)->storeDraftUpload($draft, $type, $file);

    expect(resolve(UploadService::class)->usedBytes())->toBe(2048)
        ->and(StudentDocumentVersion::query()->count())->toBe(0);
});

it('keeps one upload per document type and deletes the replaced file', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();

    unggah($session, $type, 'satu.pdf', BerkasFixtures::pdf(1))->assertCreated();
    $first = UploadDraft::query()->sole()->file_path;
    unggah($session, $type, 'dua.pdf', BerkasFixtures::pdf(2))->assertCreated()->assertJsonPath('name', 'dua.pdf');

    $upload = UploadDraft::query()->sole();

    expect($upload->original_name)->toBe('dua.pdf')
        ->and(berkasDisk()->exists($first))->toBeFalse()
        ->and(berkasDisk()->allFiles('drafts'))->toBe([$upload->file_path]);
});

it('deletes an upload of the own draft only', function (): void {
    [, $session] = BerkasFixtures::draft();
    [, $otherSession] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $id = unggah($session, $type, 'surat.pdf', BerkasFixtures::pdf())->assertCreated()->json('id');
    $path = UploadDraft::query()->sole()->file_path;

    BerkasFixtures::session($otherSession)->deleteJson('http://a.test/daftar/berkas/'.$id)->assertNotFound();
    BerkasFixtures::session([])->deleteJson('http://a.test/daftar/berkas/'.$id)->assertConflict();
    BerkasFixtures::session($session)->deleteJson('http://a.test/daftar/berkas/'.$id)->assertNoContent();
    school('a');

    expect(UploadDraft::query()->count())->toBe(0)
        ->and(berkasDisk()->exists($path))->toBeFalse();
});

it('answers 409 with a friendly message without a draft, and 404 for types not uploaded in the form', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $paper = DocumentType::factory()->paper()->create();
    $inactive = DocumentType::factory()->create(['is_active' => false]);
    $later = DocumentType::factory()->create(['in_form' => false]);

    unggah([], $type, 'surat.pdf', BerkasFixtures::pdf())->assertConflict()
        ->assertJsonPath('message', 'Formulir Anda sudah tidak aktif karena lama tidak dibuka. Muat ulang halaman, lalu lanjutkan pengisian.');

    foreach ([$paper, $inactive, $later, 999999] as $notHere) {
        unggah($session, $notHere, 'surat.pdf', BerkasFixtures::pdf())->assertNotFound();
    }

    $type->delete();
    unggah($session, $type, 'surat.pdf', BerkasFixtures::pdf())->assertNotFound();
});

it('answers in the applicant\'s language', function (): void {
    [, $session] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create(['extensions' => 'pdf']);
    app()->setLocale('en');

    expect(UploadRefused::because(UploadRefused::TYPE, 'type', ['types' => 'PDF'])->getMessage())
        ->toBe('This type of file cannot be accepted. Please choose a PDF file.');

    app()->setLocale('id');
    unggah($session, $type, 'foto.jpg', BerkasFixtures::jpeg(20, 20))->assertJsonValidationErrors(['file' => 'Pilih berkas PDF.']);
});

it('shows an upload through a signed link to its own draft only', function (): void {
    [, $session] = BerkasFixtures::draft();
    [, $otherSession] = BerkasFixtures::draft();
    $type = DocumentType::factory()->create();
    $pdf = BerkasFixtures::pdf(2);
    $url = 'http://a.test'.unggah($session, $type, 'surat.pdf', $pdf)->json('preview_url');
    $id = UploadDraft::query()->sole()->id;

    $response = BerkasFixtures::session($session)->get($url)->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->streamedContent())->toBe($pdf)
        ->and((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->headers->get('Content-Disposition'))->toStartWith('inline');

    BerkasFixtures::session($session)->get('http://a.test/daftar/berkas/'.$id.'/lihat')->assertForbidden();
    BerkasFixtures::session($otherSession)->get($url)->assertNotFound();
    BerkasFixtures::session([])->get($url)->assertNotFound();

    $this->travel(UploadService::PREVIEW_MINUTES + 1)->minutes();
    BerkasFixtures::session($session)->get($url)->assertForbidden();
});

it('works on the document types of the presets', function (string $preset): void {
    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($preset), school('a', makeCurrent: false));
    school('a');
    [, $session] = BerkasFixtures::draft();
    $types = DocumentType::query()->get()->keyBy('code');

    expect($types->filter(fn (DocumentType $type): bool => UploadService::acceptsUploads($type))->keys()->sort()->values()->all())
        ->toBe(['foto', 'sk-aktif']);

    unggah($session, $types['foto'], 'foto.jpg', BerkasFixtures::jpeg(300, 400, 90))->assertCreated();
    unggah($session, $types['foto'], 'foto.pdf', BerkasFixtures::pdf())->assertUnprocessable();
    unggah($session, $types['sk-aktif'], 'surat.pdf', BerkasFixtures::pdf(4))->assertCreated();
    unggah($session, $types['kk'], 'kk.pdf', BerkasFixtures::pdf())->assertNotFound();

    expect(UploadDraft::query()->count())->toBe(2);
})->with(['umum', 'demo']);
