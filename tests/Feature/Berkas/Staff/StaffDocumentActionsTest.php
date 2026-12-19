<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Staff\BerkasCopy;
use App\Modules\Berkas\Staff\DocumentProgressCalculator;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationMethod;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Support\StaffAccounts;
use Tests\TestCase;

/**
 * Staff checks of documents (R13): verify, reject, ask for a fix, note paper received and replace a file. Each change
 * writes the registration history (area `berkas`), the audit log and the recomputed `document_status`.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @return list<array{string, string|null, string|null}>
 */
function berkasHistory(Registration $registration): array
{
    school('a');

    return RegistrationHistory::query()->where('registration_id', $registration->id)->orderBy('id')->get()
        ->map(fn (RegistrationHistory $row): array => [$row->area, $row->from_value, $row->to_value])->all();
}

/**
 * Sends the next request as JSON, so a refusal answers 422 with its messages (the session errors of a school host
 * are not readable after the request) and a saved change still redirects.
 */
function berkasJson(TestCase $test, User $staff): TestCase
{
    return $test->actingAs($staff, 'web')->withHeader('Accept', 'application/json');
}

function berkasAudited(StudentDocument $document): bool
{
    school('a');

    return AuditLog::query()->where('auditable_type', $document->getMorphClass())
        ->where('auditable_id', (string) $document->id)->exists();
}

it('accepts an uploaded document and marks the registration complete', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType(['code' => 'kk']);
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, $type);

    $response = berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/periksa', ['verdict' => 'diterima'])
        ->assertRedirect();

    expect(StaffAccounts::flash($response)['success'] ?? null)->not->toBeNull();

    school('a');
    $document->refresh();
    expect($document->status)->toBe(StudentDocumentStatus::Diterima)
        ->and($document->verified_by)->toBe($panitia->id)
        ->and($document->verified_at)->not->toBeNull()
        ->and($document->note)->toBeNull()
        ->and($registration->fresh()?->document_status)->toBe(DocumentProgress::Complete)
        ->and(berkasHistory($registration))->toBe([
            ['berkas', 'kk:diunggah', 'kk:diterima'],
            ['document_status', 'incomplete', 'complete'],
        ])
        ->and(berkasAudited($document))->toBeTrue();
});

it('rejects or asks for a fix only with a reason the family can read', function (string $verdict): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType(['code' => 'akta']);
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, $type);
    $url = Fx::base($registration, $type).'/periksa';

    berkasJson($this, $panitia)->post($url, ['verdict' => $verdict, 'note' => '   '])
        ->assertJsonValidationErrors(['note' => BerkasCopy::get('errors.noteRequired')]);

    school('a');
    expect($document->fresh()?->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and(berkasHistory($registration))->toBe([]);

    berkasJson($this, $panitia)->post($url, ['verdict' => $verdict, 'note' => 'Foto kurang jelas, mohon kirim ulang.'])
        ->assertRedirect();

    school('a');
    $document->refresh();
    expect($document->status->value)->toBe($verdict)
        ->and($document->note)->toBe('Foto kurang jelas, mohon kirim ulang.')
        ->and($registration->fresh()?->document_status)->toBe(DocumentProgress::Incomplete)
        ->and(RegistrationHistory::query()->where('area', 'berkas')->sole()->reason)->toBe('Foto kurang jelas, mohon kirim ulang.')
        ->and(berkasHistory($registration))->toBe([['berkas', 'akta:diunggah', 'akta:'.$verdict]])
        ->and(berkasAudited($document))->toBeTrue();
})->with(['ditolak', 'perlu_diperbaiki']);

it('refuses an unknown verdict, a paper document and a document without a file', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $upload = Fx::uploadType();
    $paper = Fx::paperType();
    $registration = Fx::registration();
    Fx::uploaded($registration, $upload);

    berkasJson($this, $panitia)->post(Fx::base($registration, $upload).'/periksa', ['verdict' => 'diunggah'])
        ->assertJsonValidationErrors('verdict');
    berkasJson($this, $panitia)->post(Fx::base($registration, $paper).'/periksa', ['verdict' => 'diterima'])
        ->assertJsonValidationErrors(['verdict' => BerkasCopy::get('errors.paperOnly')]);

    school('a');
    $other = Fx::uploadType();
    berkasJson($this, $panitia)->post(Fx::base($registration, $other).'/periksa', ['verdict' => 'diterima'])
        ->assertJsonValidationErrors(['verdict' => BerkasCopy::get('errors.noFile')]);

    school('a');
    expect(StudentDocument::query()->count())->toBe(1)
        ->and(RegistrationHistory::query()->count())->toBe(0);
});

it('notes a paper document received with an optional note', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::paperType(['code' => 'skl']);
    $registration = Fx::registration();

    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/terima', ['receipt_note' => ' Asli dan fotokopi '])
        ->assertRedirect();

    school('a');
    $document = StudentDocument::query()->sole();
    expect($document->status)->toBe(StudentDocumentStatus::Diterima)
        ->and($document->received_by)->toBe($panitia->id)
        ->and($document->received_at)->not->toBeNull()
        ->and($document->receipt_note)->toBe('Asli dan fotokopi')
        ->and($document->current_version_id)->toBeNull()
        ->and($registration->fresh()?->document_status)->toBe(DocumentProgress::Complete)
        ->and(berkasHistory($registration))->toBe([
            ['berkas', 'skl:belum', 'skl:diterima'],
            ['document_status', 'incomplete', 'complete'],
        ])
        ->and(berkasAudited($document))->toBeTrue();

    berkasJson($this, $panitia)->post(Fx::base($registration, Fx::uploadType()).'/terima')
        ->assertJsonValidationErrors(['receipt_note' => BerkasCopy::get('errors.uploadOnly')]);
});

it('keeps a replacement file from staff as a new version waiting for a check', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType(['code' => 'kk']);
    $registration = Fx::registration();
    $document = Fx::uploaded($registration, $type, StudentDocumentStatus::Ditolak);
    $document->forceFill(['note' => 'Buram', 'verified_by' => $panitia->id, 'verified_at' => now()])->save();
    $first = $document->current_version_id;
    $pdf = BerkasFixtures::pdf(3);

    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/ganti', ['file' => BerkasFixtures::file('kk baru.pdf', $pdf)])
        ->assertRedirect();

    school('a');
    $document->refresh();
    $version = StudentDocumentVersion::query()->findOrFail($document->current_version_id);
    expect($version->id)->not->toBe($first)
        ->and($version->uploaded_by)->toBe($panitia->id)
        ->and($version->file_path)->toStartWith('documents/'.$registration->id.'/')->not->toContain('kk baru')
        ->and(Storage::disk(PrefixStorageTask::DISK)->get($version->file_path))->toBe($pdf)
        ->and($document->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and($document->note)->toBeNull()
        ->and($document->verified_by)->toBeNull()
        ->and(StudentDocumentVersion::query()->where('student_document_id', $document->id)->count())->toBe(2)
        ->and($registration->fresh()?->document_status)->toBe(DocumentProgress::Pending)
        ->and(berkasHistory($registration))->toBe([
            ['berkas', 'kk:ditolak', 'kk:diunggah'],
            ['document_status', 'incomplete', 'pending'],
        ])
        ->and(berkasAudited($document))->toBeTrue();
});

it('refuses a replacement the document type does not allow', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType(['extensions' => 'pdf']);
    $registration = Fx::registration();

    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/ganti', ['file' => BerkasFixtures::file('foto.png', BerkasFixtures::png(40, 40))])
        ->assertJsonValidationErrors('file');
    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/ganti')
        ->assertJsonValidationErrors(['file' => BerkasCopy::get('errors.file')]);

    school('a');
    expect(StudentDocument::query()->count())->toBe(0)
        ->and(StudentDocumentVersion::query()->count())->toBe(0);
});

it('leaves a cancelled registration as it is', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType();
    $registration = Fx::registration(registration: ['status' => RegistrationStatus::Cancelled]);
    $document = Fx::uploaded($registration, $type);

    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/periksa', ['verdict' => 'diterima'])
        ->assertJsonValidationErrors(['registration' => BerkasCopy::get('errors.cancelled')]);

    school('a');
    expect($document->fresh()?->status)->toBe(StudentDocumentStatus::Diunggah);
});

it('answers not found for a type the registration does not need', function (): void {
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $type = Fx::uploadType(['due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::None]);
    $registration = Fx::registration();

    berkasJson($this, $panitia)->post(Fx::base($registration, $type).'/ganti', ['file' => BerkasFixtures::file('a.pdf', BerkasFixtures::pdf())])
        ->assertNotFound();
});

it('sums up the documents with the documented rule', function (): void {
    $calculator = resolve(DocumentProgressCalculator::class);
    $kk = Fx::uploadType(['code' => 'kk']);
    $skl = Fx::paperType(['code' => 'skl', 'may_follow' => true]);
    $later = Fx::uploadType(['code' => 'ijazah', 'due_self' => DocumentDue::Reregistration, 'due_assisted' => DocumentDue::Registration]);
    Fx::uploadType(['code' => 'piagam', 'is_required' => false]);

    $registration = Fx::registration(registration: ['method' => RegistrationMethod::Mandiri]);
    expect($calculator->compute($registration))->toBe(DocumentProgress::Incomplete);

    $document = Fx::uploaded($registration, $kk);
    expect($calculator->compute($registration))->toBe(DocumentProgress::Pending);

    $document->forceFill(['status' => StudentDocumentStatus::Diterima])->save();
    expect($calculator->compute($registration))->toBe(DocumentProgress::ToFollow);

    StudentDocument::query()->create(['registration_id' => $registration->id, 'student_id' => $registration->student_id, 'document_type_id' => $skl->id, 'status' => StudentDocumentStatus::Diterima]);
    Fx::uploaded($registration, $later, StudentDocumentStatus::Diterima);
    expect($calculator->compute($registration))->toBe(DocumentProgress::Complete);

    $document->forceFill(['status' => StudentDocumentStatus::PerluDiperbaiki])->save();
    expect($calculator->compute($registration))->toBe(DocumentProgress::Incomplete);
});

it('works on the document types of the presets', function (string $preset): void {
    resolve(PresetApplier::class)->apply(resolve(PresetLoader::class)->load($preset), school('a', makeCurrent: false));
    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $types = DocumentType::query()->get()->keyBy('code');
    $registration = Fx::registration();

    berkasJson($this, $panitia)->post(Fx::base($registration, $types['sk-aktif']).'/ganti', ['file' => BerkasFixtures::file('surat.pdf', BerkasFixtures::pdf(2))])
        ->assertRedirect();
    berkasJson($this, $panitia)->post(Fx::base($registration, $types['sk-aktif']).'/periksa', ['verdict' => 'diterima'])
        ->assertRedirect();
    berkasJson($this, $panitia)->post(Fx::base($registration, $types['kk']).'/terima')
        ->assertRedirect();

    school('a');
    expect(StudentDocument::query()->where('status', StudentDocumentStatus::Diterima)->count())->toBe(2)
        // The photo is still missing, so the registration stays incomplete.
        ->and($registration->fresh()?->document_status)->toBe(DocumentProgress::Incomplete);
})->with(['umum', 'demo']);
