<?php

declare(strict_types=1);

use App\Pdf\Archive\PdfArchive;
use App\Pdf\Archive\PdfArchiver;
use App\Pdf\Engine;
use App\Pdf\Exceptions\PdfEngineFailed;
use App\Pdf\Samples\SampleDocument;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\Models\IsolationProbe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Pdf\Support\FakePdfDriver;

beforeEach(function (): void {
    config([
        'pdf.default_engine' => 'gotenberg',
        'pdf.engines' => [],
        'pdf.fallback' => ['gotenberg', 'mpdf'],
        'pdf.allowed_engines' => ['gotenberg', 'mpdf', 'browser'],
    ]);
});

it('stores the PDF on the school disk and records its SHA-256 in the school database', function (): void {
    $school = school('a');
    FakePdfDriver::bind();

    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'), ['type' => 'applicant', 'id' => '01JTESTSUBJECT'], 'user:7');
    $disk = Storage::disk('school');
    $stored = $disk->get($archive->path);

    expect($archive->getConnectionName())->toBe('tenant')
        ->and($archive->engine)->toBe(Engine::Gotenberg)
        ->and($archive->document_type)->toBe('proof')
        ->and($archive->subject_type)->toBe('applicant')
        ->and($archive->subject_id)->toBe('01JTESTSUBJECT')
        ->and($archive->created_by)->toBe('user:7')
        ->and($stored)->toBe(FakePdfDriver::pdf('gotenberg'))
        ->and($archive->size)->toBe(strlen((string) $stored))
        ->and($archive->sha256)->toBe(hash('sha256', (string) $stored))
        ->and($archive->path)->toMatch('#^pdf-arsip/proof/\d{4}/\d{2}/[A-Za-z0-9]{40}\.pdf$#')
        ->and($disk->path($archive->path))->toContain($school->id)
        ->and(resolve(PdfArchiver::class)->verify($archive))->toBeTrue();

    $row = DB::connection('tenant')->table('pdf_archive')->sole();
    expect($row->sha256)->toBe($archive->sha256)
        ->and($row->engine)->toBe('gotenberg');
});

it('takes the subject from a saved model', function (): void {
    school('a');
    FakePdfDriver::bind();
    $probe = IsolationProbe::query()->create(['label' => 'subjek']);

    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'card'), $probe);

    expect($archive->subject_type)->toBe($probe->getMorphClass())
        ->and($archive->subject_id)->toBe((string) $probe->getKey())
        ->and($archive->created_by)->toBe(resolve(AuditActorResolver::class)->current()->key());
});

it('names the current audit actor when no creator is given', function (): void {
    school('a');
    FakePdfDriver::bind();

    $archive = resolve(AuditActorResolver::class)->actingAs(
        AuditActor::user(12, 'Bu Sari'),
        fn (): PdfArchive => resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'card')),
    );

    expect($archive->created_by)->toBe('user:12');
});

it('keeps no personal data in the path', function (): void {
    school('a');
    FakePdfDriver::bind();

    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make('Sekolah Uji', 'proof'));

    expect($archive->path)
        ->not->toContain('Aisyah')
        ->not->toContain('REG-2027-0042')
        ->not->toContain('Sekolah')
        ->not->toContain('contoh-dokumen');
});

it('detects a tampered or missing file', function (): void {
    school('a');
    FakePdfDriver::bind();
    $archiver = resolve(PdfArchiver::class);
    $archive = $archiver->archive(SampleDocument::make(type: 'proof'));

    Storage::disk('school')->put($archive->path, FakePdfDriver::pdf('tampered'));
    expect($archiver->verify($archive))->toBeFalse();

    Storage::disk('school')->delete($archive->path);
    expect($archiver->verify($archive))->toBeFalse();
});

it('never uses the browser engine, even when the school chose it', function (): void {
    school('a');
    resolve(SchoolSettings::class)->set('pdf.engine.proof', 'browser');
    $fakes = FakePdfDriver::bind();

    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));

    expect($archive->engine)->toBe(Engine::Gotenberg)
        ->and($fakes['browser']->calls)->toBe(0);
});

it('records the fallback engine that rendered the proof', function (): void {
    Log::spy();
    school('a');
    FakePdfDriver::bind(failing: [Engine::Gotenberg]);

    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));

    expect($archive->engine)->toBe(Engine::Mpdf)
        ->and(resolve(PdfArchiver::class)->verify($archive))->toBeTrue();
});

it('stores nothing when no server engine can render', function (): void {
    Log::spy();
    $school = school('a');
    $plan = Plan::query()->create(['code' => 'uji', 'name' => 'Paket Uji', 'price' => 0, 'period' => PlanPeriod::AcademicYear]);
    $plan->setLimit(PlanLimitKey::PdfEngines, ['gotenberg', 'browser']);
    $school->forceFill(['plan_id' => $plan->id])->save();
    FakePdfDriver::bind(failing: [Engine::Gotenberg]);

    expect(fn () => resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof')))
        ->toThrow(PdfEngineFailed::class);

    expect(PdfArchive::query()->count())->toBe(0)
        ->and(Storage::disk('school')->allFiles())->toBe([]);
});

it('deletes the stored file when the row cannot be written', function (): void {
    school('a');
    FakePdfDriver::bind();
    $tooLong = str_repeat('x', 65);

    expect(fn () => resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'), createdBy: $tooLong))
        ->toThrow(Throwable::class);

    expect(PdfArchive::query()->count())->toBe(0)
        ->and(Storage::disk('school')->allFiles())->toBe([]);
});

it('rejects a document type that is not a plain code', function (string $type): void {
    school('a');
    $fakes = FakePdfDriver::bind();

    expect(fn () => resolve(PdfArchiver::class)->archive(SampleDocument::make(type: $type)))
        ->toThrow(InvalidArgumentException::class);

    expect($fakes['gotenberg']->calls)->toBe(0);
})->with(['../proof', 'Bukti Daftar', '']);

it('keeps archive rows immutable', function (): void {
    school('a');
    FakePdfDriver::bind();
    $archive = resolve(PdfArchiver::class)->archive(SampleDocument::make(type: 'proof'));
    $sha256 = $archive->sha256;

    expect(fn () => $archive->update(['sha256' => str_repeat('0', 64)]))->toThrow(LogicException::class)
        ->and(PdfArchive::query()->sole()->sha256)->toBe($sha256);
});
