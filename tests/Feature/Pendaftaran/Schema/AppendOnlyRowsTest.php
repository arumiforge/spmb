<?php

declare(strict_types=1);

use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Models\ConsentRecord;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\Applicants;

beforeEach(function (): void {
    school('a');
    $registration = Applicants::registration();

    RegistrationHistory::query()->create([
        'registration_id' => $registration->id, 'area' => 'wave', 'from_value' => '1', 'to_value' => '2',
    ]);
    ConsentRecord::query()->create([
        'registration_id' => $registration->id, 'statement_code' => 'aturan', 'text' => 'Saya setuju.',
        'version' => 1, 'answer' => true, 'answered_at' => now(),
    ]);
    $document = StudentDocument::query()->create([
        'registration_id' => $registration->id,
        'student_id' => $registration->student_id,
        'document_type_id' => DocumentType::factory()->create()->id,
    ]);
    StudentDocumentVersion::query()->create([
        'student_document_id' => $document->id, 'file_path' => 'berkas/contoh.pdf', 'original_name' => 'contoh.pdf',
        'mime' => 'application/pdf', 'size_bytes' => 1024, 'sha256' => str_repeat('a', 64),
    ]);
});

it('refuses to change or delete a written row', function (string $model): void {
    /** @var class-string<Model> $model */
    $row = $model::query()->firstOrFail();

    expect(fn () => $row->forceFill(['created_at' => now()->subDay()])->save())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $row->delete())->toThrow(AppendOnlyViolation::class);
})->with([RegistrationHistory::class, ConsentRecord::class, StudentDocumentVersion::class]);

it('refuses mass updates and deletes', function (string $model): void {
    /** @var class-string<Model> $model */
    expect(fn () => $model::query()->update(['created_at' => now()]))->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $model::query()->where('id', '>', 0)->delete())->toThrow(AppendOnlyViolation::class)
        ->and($model::query()->count())->toBe(1);
})->with([RegistrationHistory::class, ConsentRecord::class, StudentDocumentVersion::class]);
