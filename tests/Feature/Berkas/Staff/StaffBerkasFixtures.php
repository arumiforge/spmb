<?php

declare(strict_types=1);

namespace Tests\Feature\Berkas\Staff;

use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Support\Applicants;

/**
 * Registrations with documents for the staff Berkas tests (current school). All people and files are fictional.
 */
final class StaffBerkasFixtures
{
    private static int $sequence = 0;

    /**
     * A registration of the current school, in the given wave (a new open wave of the current year by default) and
     * the first class type (a preset's own class types are reused, so factory codes never collide with them).
     *
     * @param  array<string, mixed>  $student
     * @param  array<string, mixed>  $registration
     */
    public static function registration(array $student = [], array $registration = [], ?RegistrationWave $wave = null): Registration
    {
        $number = ++self::$sequence;
        $wave ??= self::wave();

        return Applicants::registration([
            'nik' => '33000000'.str_pad((string) $number, 8, '0', STR_PAD_LEFT),
            'nisn' => '01'.str_pad((string) $number, 8, '0', STR_PAD_LEFT),
            ...$student,
        ], $registration, $wave, ClassType::query()->first() ?? ClassType::factory()->create());
    }

    /**
     * An open wave of the current academic year (the year is made once per school and reused).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function wave(array $attributes = []): RegistrationWave
    {
        $year = AcademicYear::query()->where('is_current', true)->first() ?? AcademicYear::factory()->current()->create();

        $number = (int) RegistrationWave::query()->where('academic_year_id', $year->id)->max('number') + 1;

        return RegistrationWave::factory()->for($year, 'academicYear')->create(['number' => $number, ...$attributes]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function uploadType(array $attributes = []): DocumentType
    {
        return DocumentType::factory()->create(['extensions' => 'jpg,jpeg,png,pdf', 'is_required' => true, ...$attributes]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function paperType(array $attributes = []): DocumentType
    {
        return DocumentType::factory()->create(['kind' => DocumentKind::Paper, 'is_required' => true, 'in_form' => false, ...$attributes]);
    }

    /**
     * A document of the registration with a stored PDF as its current version, sent by the family.
     */
    public static function uploaded(
        Registration $registration,
        DocumentType $type,
        StudentDocumentStatus $status = StudentDocumentStatus::Diunggah,
        ?string $contents = null,
    ): StudentDocument {
        $contents ??= BerkasFixtures::pdf(2);
        $path = 'documents/'.$registration->id.'/'.Str::random(32).'.pdf';
        Storage::disk(PrefixStorageTask::DISK)->put($path, $contents);

        $document = StudentDocument::query()->create([
            'registration_id' => $registration->id,
            'student_id' => $registration->student_id,
            'document_type_id' => $type->id,
            'status' => $status,
        ]);

        $version = StudentDocumentVersion::query()->create([
            'student_document_id' => $document->id,
            'file_path' => $path,
            'original_name' => 'berkas '.$type->code.'.pdf',
            'mime' => 'application/pdf',
            'size_bytes' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'uploaded_by' => null,
        ]);

        $document->forceFill(['current_version_id' => $version->id])->save();

        return $document->refresh();
    }

    public static function base(Registration $registration, DocumentType $type): string
    {
        return 'http://a.test/admin/berkas/'.$registration->id.'/jenis/'.$type->id;
    }
}
