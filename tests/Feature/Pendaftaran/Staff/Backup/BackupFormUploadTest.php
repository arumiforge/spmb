<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Models\AuditLog;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Support\SignInSession;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Submit/Support.php';

/**
 * The optional upload step of the backup form (D-255 R7-7): staff who may upload on the Berkas tab attach the files
 * the family brought. Each file is kept as a Berkas tab upload (checks, school disk, history, audit) in the same
 * transaction as the registration; documents without a file stay missing; a refused file saves nothing.
 */
beforeEach(function (): void {
    SignInSession::boot($this);
});

/**
 * The answers of kirimAnswers() flat, as the page sends them.
 *
 * @return array<string, mixed>
 */
function unggahAnswers(int $class): array
{
    $flat = [];

    foreach (kirimAnswers($class) as $step) {
        $flat = [...$flat, ...$step];
    }

    unset($flat['statements']);

    return $flat;
}

function unggahStaff(): User
{
    school('a');
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    return $staff;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function unggahType(array $attributes = []): DocumentType
{
    school('a');

    return Fx::uploadType($attributes);
}

/** Only the document types the test creates count: the preset's are switched off. */
function unggahOnlyOwnTypes(): void
{
    school('a');
    DocumentType::query()->update(['is_active' => false]);
}

/**
 * @param  array<string, mixed>  $data
 */
function unggahPost(array $data): TestResponse
{
    $staff = unggahStaff();

    return test()->actingAs($staff, 'web')->withHeader('Accept', 'application/json')
        ->post('http://a.test/admin/pendaftar/tambah', $data);
}

it('lists the document types that take a file for staff who may upload', function (): void {
    kirimSchool();
    unggahOnlyOwnTypes();
    $kk = unggahType(['code' => 'u_kk', 'name' => 'Kartu Keluarga', 'extensions' => 'pdf', 'max_size_kb' => 500]);
    $later = unggahType(['code' => 'u_ijazah', 'due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::Reregistration]);
    unggahType(['code' => 'u_tidak', 'due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::None]);
    Fx::paperType(['code' => 'u_kertas']);
    $staff = unggahStaff();

    $this->actingAs($staff, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('documents', 2)
            ->where('documents.0.id', $kk->id)
            ->where('documents.0.name', 'Kartu Keluarga')
            ->where('documents.0.required', true)
            ->where('documents.0.methods', ['mandiri', 'dibantu'])
            ->where('documents.0.extensions', ['pdf'])
            ->where('documents.0.max_size_kb', 500)
            ->where('documents.1.id', $later->id)
            ->where('documents.1.methods', ['dibantu']));
});

it('leaves the upload step out for staff without the upload permission', function (): void {
    kirimSchool();
    school('a');
    $creator = StaffAccounts::make([], ['pendaftar.view', 'pendaftar.create']);

    $this->actingAs($creator, 'web')->get('http://a.test/admin/pendaftar/tambah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('documents', null));
});

it('keeps an attached file as the first version of its document and works the document status out', function (): void {
    $class = kirimSchool();
    unggahOnlyOwnTypes();
    $kk = unggahType(['code' => 'u_kk']);
    $akta = unggahType(['code' => 'u_akta', 'is_required' => false]);
    $pdf = BerkasFixtures::pdf(3);

    $response = unggahPost([
        'answers' => unggahAnswers($class),
        'statements' => ['data_benar'],
        'method' => 'dibantu',
        'files' => [$kk->id => BerkasFixtures::file('kk keluarga.pdf', $pdf)],
    ]);

    school('a');
    $registration = Registration::query()->sole();
    $response->assertRedirect('http://a.test/admin/pendaftar/'.$registration->id);

    $document = StudentDocument::query()->where('document_type_id', $kk->id)->sole();
    $version = StudentDocumentVersion::query()->findOrFail($document->current_version_id);
    $staffId = RegistrationHistory::query()->where('area', 'status')->sole()->changed_by;

    expect($document->registration_id)->toBe($registration->id)
        ->and($document->status)->toBe(StudentDocumentStatus::Diunggah)
        ->and($version->uploaded_by)->toBe($staffId)
        ->and($version->file_path)->toStartWith('documents/'.$registration->id.'/')->not->toContain('kk keluarga')
        ->and(Storage::disk(PrefixStorageTask::DISK)->get($version->file_path))->toBe($pdf)
        ->and(StudentDocument::query()->where('document_type_id', $akta->id)->exists())->toBeFalse()
        ->and($registration->document_status)->toBe(DocumentProgress::Pending)
        ->and(RegistrationHistory::query()->where('area', 'berkas')->sole()->to_value)->toBe('u_kk:diunggah')
        ->and(AuditLog::query()
            ->where('auditable_type', $document->getMorphClass())
            ->where('auditable_id', (string) $document->id)
            ->where('actor_id', (string) $staffId)
            ->exists())->toBeTrue();
});

it('saves without files when the step is skipped, the documents staying missing', function (): void {
    $class = kirimSchool();
    unggahOnlyOwnTypes();
    unggahType(['code' => 'u_kk']);

    unggahPost(['answers' => unggahAnswers($class), 'statements' => ['data_benar']])->assertRedirect();

    school('a');
    expect(Registration::query()->sole()->document_status)->toBe(DocumentProgress::Incomplete)
        ->and(StudentDocumentVersion::query()->count())->toBe(0);
});

it('saves nothing when a file is refused, and removes the files already stored', function (): void {
    $class = kirimSchool();
    unggahOnlyOwnTypes();
    $kk = unggahType(['code' => 'u_kk']);
    $akta = unggahType(['code' => 'u_akta', 'extensions' => 'pdf']);
    $before = Storage::disk(PrefixStorageTask::DISK)->allFiles('documents');

    unggahPost([
        'answers' => unggahAnswers($class),
        'statements' => ['data_benar'],
        'files' => [
            $kk->id => BerkasFixtures::file('kk.pdf', BerkasFixtures::pdf()),
            $akta->id => BerkasFixtures::file('akta.png', BerkasFixtures::png(40, 40)),
        ],
    ])->assertJsonValidationErrors(['form', 'files.'.$akta->id])
        ->assertJsonMissingValidationErrors('files.'.$kk->id);

    school('a');
    expect(Registration::query()->count())->toBe(0)
        ->and(StudentDocument::query()->count())->toBe(0)
        ->and(StudentDocumentVersion::query()->count())->toBe(0)
        ->and(Storage::disk(PrefixStorageTask::DISK)->allFiles('documents'))->toBe($before);
});

it('refuses a file for a document type the registration does not need', function (): void {
    $class = kirimSchool();
    unggahOnlyOwnTypes();
    $none = unggahType(['code' => 'u_tidak', 'due_self' => DocumentDue::None, 'due_assisted' => DocumentDue::None]);

    unggahPost([
        'answers' => unggahAnswers($class),
        'statements' => ['data_benar'],
        'files' => [$none->id => BerkasFixtures::file('a.pdf', BerkasFixtures::pdf())],
    ])->assertJsonValidationErrors(['files.'.$none->id => 'Berkas ini tidak diminta untuk pendaftar ini. Hapus filenya, lalu simpan lagi.']);

    school('a');
    expect(Registration::query()->count())->toBe(0);
});

it('refuses files from staff who may not upload', function (): void {
    $class = kirimSchool();
    unggahOnlyOwnTypes();
    $kk = unggahType(['code' => 'u_kk']);
    school('a');
    $creator = StaffAccounts::make([], ['pendaftar.view', 'pendaftar.create']);

    $this->actingAs($creator, 'web')->withHeader('Accept', 'application/json')->post('http://a.test/admin/pendaftar/tambah', [
        'answers' => unggahAnswers($class),
        'statements' => ['data_benar'],
        'files' => [$kk->id => BerkasFixtures::file('kk.pdf', BerkasFixtures::pdf())],
    ])->assertForbidden();

    school('a');
    expect(Registration::query()->count())->toBe(0);
});
