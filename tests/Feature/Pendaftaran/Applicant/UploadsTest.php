<?php

declare(strict_types=1);

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\UploadDraft;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationDraft;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * The applicant's uploads on the status page (`POST /cek-status/berkas/{documentType}`, D-246): only the documents
 * still missing or sent back, through Berkas's upload rules, audited as the applicant.
 */
beforeEach(function (): void {
    school('a');
});

function sendDocument(Registration $registration, string $type, ?UploadedFile $file = null, string $locale = 'id'): TestResponse
{
    $response = StatusFixtures::as($registration)->post('http://a.test/cek-status/berkas/'.$type, [
        'file' => $file ?? BerkasFixtures::file('akta.pdf', BerkasFixtures::pdf(2)),
        'locale' => $locale,
    ]);
    school('a');

    return $response;
}

function documentOf(Registration $registration, DocumentType $type): ?StudentDocument
{
    return StudentDocument::query()->with('currentVersion')
        ->where('registration_id', $registration->id)
        ->where('document_type_id', $type->id)
        ->first();
}

it('keeps a missing document as a new uploaded version and leaves no draft behind', function (): void {
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType();

    $response = sendDocument($registration, (string) $type->id)->assertRedirect('http://a.test/cek-status/data');
    $document = documentOf($registration, $type);

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(trans('PendaftaranStatusData.uploaded'))
        ->and($document?->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and($document?->currentVersion?->original_name)->toBe('akta.pdf')
        ->and($document?->currentVersion?->uploaded_by)->toBeNull()
        ->and(Storage::disk(PrefixStorageTask::DISK)->exists((string) $document?->currentVersion?->file_path))->toBeTrue()
        ->and(RegistrationDraft::query()->count())->toBe(0)
        ->and(UploadDraft::query()->count())->toBe(0)
        ->and(AuditLog::query()
            ->where('auditable_type', (new StudentDocument)->getMorphClass())
            ->where('auditable_id', (string) $document?->id)
            ->where('actor_type', 'guest')
            ->exists())->toBeTrue();
});

it('works out the document status at once, with one history row by nobody on the staff', function (): void {
    DocumentType::query()->update(['is_active' => false]);
    $registration = Applicants::registration();
    [$birth, $family] = [StatusFixtures::uploadType(['is_required' => true]), StatusFixtures::uploadType(['is_required' => true])];
    $history = static fn (): array => RegistrationHistory::query()
        ->where('registration_id', $registration->id)
        ->where('area', 'document_status')
        ->get()
        ->map(static fn (RegistrationHistory $row): array => [$row->from_value, $row->to_value, $row->changed_by])
        ->all();

    sendDocument($registration, (string) $birth->id)->assertRedirect('http://a.test/cek-status/data');

    expect($registration->refresh()->document_status)->toBe(DocumentProgress::Incomplete)
        ->and($history())->toBe([]);

    sendDocument($registration, (string) $family->id)->assertRedirect('http://a.test/cek-status/data');

    expect($registration->refresh()->document_status)->toBe(DocumentProgress::Pending)
        ->and($history())->toBe([['incomplete', 'pending', null]]);

    // Already sent: refused, and nothing is written again.
    sendDocument($registration, (string) $family->id);

    expect($registration->refresh()->document_status)->toBe(DocumentProgress::Pending)
        ->and($history())->toHaveCount(1);
});

it('leaves the document status alone when the file is refused', function (): void {
    DocumentType::query()->update(['is_active' => false]);
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType(['extensions' => 'pdf', 'is_required' => true]);

    sendDocument($registration, (string) $type->id, BerkasFixtures::file('foto.png', BerkasFixtures::png(20, 20)))
        ->assertRedirect();
    expect(documentOf($registration, $type))->toBeNull();

    expect($registration->refresh()->document_status)->toBe(DocumentProgress::Incomplete)
        ->and(RegistrationHistory::query()->where('area', 'document_status')->count())->toBe(0);
});

it('takes a new version of a document that was sent back', function (string $status): void {
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType();
    sendDocument($registration, (string) $type->id);
    documentOf($registration, $type)?->forceFill(['status' => $status, 'note' => 'Foto buram'])->save();

    sendDocument($registration, (string) $type->id, BerkasFixtures::file('akta-baru.pdf', BerkasFixtures::pdf(3)))
        ->assertRedirect('http://a.test/cek-status/data');
    $document = documentOf($registration, $type);

    expect($document?->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and($document?->currentVersion?->original_name)->toBe('akta-baru.pdf')
        ->and($document?->versions()->count())->toBe(2);
})->with(['ditolak', 'perlu_diperbaiki']);

it('refuses documents the applicant may not send', function (string $case): void {
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType();

    match ($case) {
        'accepted' => tap(sendDocument($registration, (string) $type->id), fn () => documentOf($registration, $type)?->forceFill(['status' => 'diterima'])->save()),
        'uploaded' => sendDocument($registration, (string) $type->id),
        'paper' => $type->forceFill(['kind' => DocumentKind::Paper])->save(),
        'inactive' => $type->forceFill(['is_active' => false])->save(),
        'off' => resolve(SchoolSettings::class)->set('status_page.uploads_enabled', false),
        'cancelled' => $registration->forceFill(['status' => RegistrationStatus::Cancelled])->save(),
        default => null,
    };
    $before = documentOf($registration, $type)?->versions()->count() ?? 0;

    StatusFixtures::as($registration)
        ->postJson('http://a.test/cek-status/berkas/'.$type->id, ['file' => BerkasFixtures::file('akta.pdf', BerkasFixtures::pdf()), 'locale' => 'id'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.file.0', trans('PendaftaranStatusData.upload_closed'));
    school('a');

    expect(documentOf($registration, $type)?->versions()->count() ?? 0)->toBe($before)
        ->and(RegistrationDraft::query()->count())->toBe(0);
})->with(['accepted', 'uploaded', 'paper', 'inactive', 'off', 'cancelled']);

it('checks the file like the form does', function (): void {
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType(['extensions' => 'pdf', 'max_size_kb' => 100]);

    foreach ([BerkasFixtures::file('foto.png', BerkasFixtures::png(20, 20)), BerkasFixtures::file('besar.pdf', BerkasFixtures::pdf(300))] as $file) {
        StatusFixtures::as($registration)
            ->postJson('http://a.test/cek-status/berkas/'.$type->id, ['file' => $file, 'locale' => 'id'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);
        school('a');
    }

    StatusFixtures::as($registration)->postJson('http://a.test/cek-status/berkas/'.$type->id, ['locale' => 'id'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file']);
    school('a');

    expect(documentOf($registration, $type))->toBeNull()
        ->and(RegistrationDraft::query()->count())->toBe(0)
        ->and(UploadDraft::query()->count())->toBe(0);
});

it('does not know other document ids', function (): void {
    $registration = Applicants::registration();

    sendDocument($registration, '999999')->assertNotFound();
    sendDocument($registration, 'abc')->assertNotFound();
});

it('answers in the page\'s language', function (): void {
    resolve(SchoolSettings::class)->set('school.languages', ['id', 'en', 'ar']);
    $registration = Applicants::registration();
    $type = StatusFixtures::uploadType();

    $response = sendDocument($registration, (string) $type->id, locale: 'ar')->assertRedirect('http://a.test/ar/cek-status/data');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(trans('PendaftaranStatusData.uploaded', locale: 'ar'));
});
