<?php

declare(strict_types=1);

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Berkas\Uploads\DraftFilePruner;
use App\Modules\Berkas\Uploads\UploadRefused;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Support\Applicants;

/**
 * Moving draft uploads into the registration's documents at submit, and the daily clean-up of draft files nobody
 * owns any more.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @return array{RegistrationDraft, UploadDraft, UploadDraft}
 */
function draftWithTwoUploads(): array
{
    [$draft] = BerkasFixtures::draft();
    $service = resolve(UploadService::class);
    $photo = $service->storeDraftUpload($draft, DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png']), BerkasFixtures::file('foto.png', BerkasFixtures::png(40, 50)));
    $letter = $service->storeDraftUpload($draft, DocumentType::factory()->create(['extensions' => 'pdf']), BerkasFixtures::file('surat.pdf', BerkasFixtures::pdf(2)));

    return [$draft, $photo, $letter];
}

it('moves the uploads into the registration\'s documents once the submit commits', function (): void {
    $registration = Applicants::registration();
    [$draft, $photo, $letter] = draftWithTwoUploads();
    $disk = Storage::disk(PrefixStorageTask::DISK);
    $letterBytes = $disk->get($letter->file_path);

    DB::connection('tenant')->transaction(fn () => resolve(UploadService::class)->promote($draft, $registration));

    $documents = StudentDocument::query()->with('currentVersion')->get()->keyBy('document_type_id');
    $version = $documents[$letter->document_type_id]->currentVersion;

    expect($documents)->toHaveCount(2)
        ->and($documents[$photo->document_type_id]->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and($documents[$photo->document_type_id]->student_id)->toBe($registration->student_id)
        ->and($version?->file_path)->toStartWith('documents/'.$registration->id.'/')
        ->and($version?->original_name)->toBe('surat.pdf')
        ->and($version?->uploaded_by)->toBeNull()
        ->and($version?->sha256)->toBe($letter->sha256)
        ->and($disk->get((string) $version?->file_path))->toBe($letterBytes)
        ->and(UploadDraft::query()->count())->toBe(0)
        ->and($disk->exists($photo->file_path))->toBeFalse()
        ->and($disk->exists($letter->file_path))->toBeFalse();
});

it('keeps the draft complete when the submit rolls back', function (): void {
    $registration = Applicants::registration();
    [$draft, $photo] = draftWithTwoUploads();
    $disk = Storage::disk(PrefixStorageTask::DISK);

    expect(fn () => DB::connection('tenant')->transaction(function () use ($draft, $registration): void {
        resolve(UploadService::class)->promote($draft, $registration);

        throw new RuntimeException('submit failed');
    }))->toThrow(RuntimeException::class, 'submit failed');

    expect(UploadDraft::query()->count())->toBe(2)
        ->and(StudentDocument::query()->count())->toBe(0)
        ->and($disk->exists($photo->file_path))->toBeTrue()
        ->and($disk->allFiles('documents'))->toBe([]);
});

it('refuses to promote when a draft file is gone, and leaves no copies behind', function (): void {
    $registration = Applicants::registration();
    [$draft, $photo, $letter] = draftWithTwoUploads();
    $disk = Storage::disk(PrefixStorageTask::DISK);
    $disk->delete($letter->file_path);

    $refused = null;

    try {
        DB::connection('tenant')->transaction(fn () => resolve(UploadService::class)->promote($draft, $registration));
    } catch (UploadRefused $exception) {
        $refused = $exception;
    }

    expect($refused?->reason)->toBe(UploadRefused::MISSING);

    expect($disk->allFiles('documents'))->toBe([])
        ->and($disk->exists($photo->file_path))->toBeTrue()
        ->and(UploadDraft::query()->count())->toBe(2);
});

it('lists, deletes and forgets the files of a draft', function (): void {
    [$draft, $photo, $letter] = draftWithTwoUploads();
    $service = resolve(UploadService::class);
    $disk = Storage::disk(PrefixStorageTask::DISK);

    expect($service->draftUploads($draft)->pluck('id')->sort()->values()->all())->toBe(collect([$photo->id, $letter->id])->sort()->values()->all())
        ->and($service->usedBytes())->toBe($photo->size_bytes + $letter->size_bytes);

    $service->deleteDraftUpload($photo);
    expect($disk->exists($photo->file_path))->toBeFalse()
        ->and($service->draftUploads($draft)->pluck('id')->all())->toBe([$letter->id]);

    $service->deleteDraftFiles($draft);
    expect($disk->allFiles('drafts/'.$draft->id))->toBe([]);
});

it('prunes draft files nobody owns after an hour, and keeps the rest', function (): void {
    [$kept, $keptPhoto] = draftWithTwoUploads();
    [$gone] = draftWithTwoUploads();
    $disk = Storage::disk(PrefixStorageTask::DISK);
    $goneFiles = $disk->allFiles('drafts/'.$gone->id);
    $gone->delete();
    $disk->put('drafts/'.$kept->id.'/lepas.pdf', BerkasFixtures::pdf());

    // Fresh files are left alone: an upload may still be on its way to its row.
    expect(resolve(DraftFilePruner::class)->prune())->toBe(['rows' => 0, 'files' => 0]);

    $this->travel(DraftFilePruner::GRACE_MINUTES + 1)->minutes();

    expect(resolve(DraftFilePruner::class)->prune())->toBe(['rows' => 0, 'files' => 3])
        ->and($goneFiles)->toHaveCount(2)
        ->and($disk->exists($goneFiles[0]))->toBeFalse()
        ->and($disk->exists('drafts/'.$kept->id.'/lepas.pdf'))->toBeFalse()
        ->and($disk->exists($keptPhoto->file_path))->toBeTrue()
        ->and($disk->directories('drafts'))->toBe(['drafts/'.$kept->id])
        ->and(UploadDraft::query()->count())->toBe(2);
});

it('runs the prune command for each school', function (): void {
    [$draft] = draftWithTwoUploads();
    $disk = Storage::disk(PrefixStorageTask::DISK);
    $draft->delete();
    $this->travel(DraftFilePruner::GRACE_MINUTES + 1)->minutes();

    $this->artisan('berkas:prune', ['slug' => [school('a')->slug]])
        ->expectsOutputToContain('2 file')
        ->assertSuccessful();

    school('a');
    expect($disk->allFiles('drafts'))->toBe([]);
});
