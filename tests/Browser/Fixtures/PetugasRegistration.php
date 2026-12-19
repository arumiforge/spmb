<?php

declare(strict_types=1);

namespace Tests\Browser\Fixtures;

use App\Central\Models\School;
use App\Console\Commands\Testing\BrowserFixture;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Staff\DocumentProgressCalculator;
use App\Modules\Berkas\Uploads\UploadService;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Enums\ContactPhoneOwner;
use App\Modules\Pendaftaran\Enums\Gender;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Feature\Berkas\BerkasFixtures;

/**
 * TESTING ONLY: a new registration in the school (`--school`) for the staff specs, made the way a sent form leaves
 * it: in the open wave (DaftarOpen opens one when needed) and the first offered class, with a number in the school's
 * format, a status history row and a file for the first upload document that applies (sent, waiting to be checked).
 * Paper documents stay unrecorded. All people and files are fictional; NIK and NISN are random and never returned.
 * Data (optional): `name` — the child's full name (a unique one by default).
 *
 * Returns the id, number and name, and the code and name of the first paper and the first upload document that
 * apply (picked from the school's own document types, so no preset is assumed).
 */
final class PetugasRegistration implements BrowserFixture
{
    public function __invoke(array $data): array
    {
        if (! School::current() instanceof School) {
            throw new RuntimeException('petugas-registration runs inside a school (--school).');
        }

        (new DaftarOpen)([]);
        $wave = resolve(RegistrationAvailability::class)->check()->wave
            ?? throw new RuntimeException('No open wave after daftar-open.');
        $class = resolve(ClassChoice::class)->classes()[0] ?? throw new RuntimeException('The school offers no class.');
        $name = is_string($data['name'] ?? null) && $data['name'] !== '' ? $data['name'] : 'Anak Petugas '.Str::ucfirst(Str::lower(Str::random(6)));

        $registration = DB::connection('tenant')->transaction(function () use ($wave, $class, $name): Registration {
            $student = Student::query()->create([
                'full_name' => $name,
                'gender' => Gender::Female,
                'birth_place' => 'Kota Contoh',
                'birth_date' => '2014-05-17',
                'nik' => '33'.$this->digits(14),
                'nisn' => '01'.$this->digits(8),
                'kk_number' => '33'.$this->digits(14),
            ]);

            foreach ([GuardianRelation::Father, GuardianRelation::Mother] as $relation) {
                Guardian::query()->create([
                    'student_id' => $student->id,
                    'relation' => $relation,
                    'name' => $relation === GuardianRelation::Father ? 'Bapak Contoh' : 'Ibu Contoh',
                    'is_alive' => true,
                    'phone' => '0812'.$this->digits(8),
                ]);
            }

            return $this->register($student, $wave, $class);
        });

        $types = resolve(DocumentProgressCalculator::class)->applicableTypes($registration);
        $paper = $types->first(static fn (DocumentType $type): bool => $type->kind === DocumentKind::Paper);
        $upload = $types->first(static fn (DocumentType $type): bool => $type->kind === DocumentKind::Upload);

        if (! $paper instanceof DocumentType || ! $upload instanceof DocumentType) {
            throw new RuntimeException('The school needs a paper and an upload document type for the staff specs.');
        }

        $this->upload($registration, $upload);
        resolve(DocumentProgressCalculator::class)->refresh($registration, null);

        return [
            'id' => $registration->id,
            'number' => $registration->registration_number,
            'name' => $name,
            'paper' => ['code' => $paper->code, 'name' => $paper->name],
            'upload' => ['code' => $upload->code, 'name' => $upload->name],
        ];
    }

    private function register(Student $student, RegistrationWave $wave, ClassType $class): Registration
    {
        $allocation = resolve(RegistrationNumberStrategy::class)->allocate($wave, $class);

        $registration = Registration::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $wave->academic_year_id,
            'registration_number' => $allocation->number,
            'wave_id' => $wave->id,
            'initial_wave_number' => $allocation->waveNumber,
            'class_type_id' => $class->id,
            'initial_class_code' => $allocation->classCode,
            'origin_school_name' => 'SD Contoh',
            'graduation_year' => (int) now()->format('Y'),
            'contact_phone' => '0813'.$this->digits(8),
            'contact_phone_owner' => ContactPhoneOwner::Mother,
            'registered_at' => now(),
        ]);

        RegistrationHistory::query()->create([
            'registration_id' => $registration->id,
            'area' => 'status',
            'from_value' => null,
            'to_value' => RegistrationStatus::Registered->value,
        ]);

        return $registration;
    }

    private function upload(Registration $registration, DocumentType $type): void
    {
        $extensions = $type->extensionList();
        [$extension, $mime, $contents] = match (true) {
            in_array('png', $extensions, true) => ['png', 'image/png', BerkasFixtures::png(300, 400)],
            in_array('pdf', $extensions, true) => ['pdf', 'application/pdf', BerkasFixtures::pdf(2)],
            default => ['jpg', 'image/jpeg', BerkasFixtures::jpeg(300, 400, 80)],
        };
        $path = 'documents/'.$registration->id.'/'.Str::random(32).'.'.$extension;
        resolve(UploadService::class)->disk()->put($path, $contents);

        $document = StudentDocument::query()->create([
            'registration_id' => $registration->id,
            'student_id' => $registration->student_id,
            'document_type_id' => $type->id,
            'status' => StudentDocumentStatus::Diunggah,
        ]);

        $version = StudentDocumentVersion::query()->create([
            'student_document_id' => $document->id,
            'file_path' => $path,
            'original_name' => $type->code.'.'.$extension,
            'mime' => $mime,
            'size_bytes' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'uploaded_by' => null,
        ]);

        $document->forceFill(['current_version_id' => $version->id])->save();
    }

    private function digits(int $length): string
    {
        $digits = '';

        for ($i = 0; $i < $length; $i++) {
            $digits .= (string) random_int(0, 9);
        }

        return $digits;
    }
}
