<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\GuardianRelation;
use App\Modules\Pendaftaran\Models\Guardian;
use App\Modules\Pendaftaran\Staff\Export\ExportColumns;
use App\Modules\Pendaftaran\Staff\Export\RegistrationExportController;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Form/Support.php';

const EXPORT_URL = 'http://a.test/admin/pendaftar/ekspor';

/** Values that must never reach a file: identity numbers and interview-like answers (D-126, D-161). */
const EXPORT_SECRETS = ['3301234567890001', '3301234567890002', '3309876543210003', 'Rp 4.500.000', 'Petani', 'Lulusan SMA', 'Tanggungan 3'];

/**
 * One applicant with NIK, family card number, a guardian NIK and interview-like custom values, plus one other.
 */
function exportApplicants(): void
{
    $year = AcademicYear::current() ?? AcademicYear::factory()->current()->create();
    $wave = RegistrationWave::factory()->for($year, 'academicYear')
        ->number((int) RegistrationWave::query()->where('academic_year_id', $year->id)->max('number') + 1)->create();
    $class = ClassType::factory()->create(['code' => (int) ClassType::query()->max('code') + 1]);

    $secret = Applicants::registration(
        student: ['full_name' => 'Eka Rahma', 'nisn' => '0145555555', 'nik' => '3301234567890001', 'kk_number' => '3301234567890002'],
        registration: ['registration_number' => 'EKS-1', 'custom_fields' => [
            'penghasilan' => 'Rp 4.500.000', 'pekerjaan' => 'Petani', 'pendidikan' => 'Lulusan SMA', 'tanggungan' => 'Tanggungan 3',
        ]],
        wave: $wave,
        classType: $class,
    );
    Guardian::query()->where('student_id', $secret->student_id)->where('relation', GuardianRelation::Father)
        ->sole()->update(['nik' => '3309876543210003']);
    Applicants::registration(student: ['full_name' => 'Fajar'], registration: ['registration_number' => 'EKS-2'], wave: $wave, classType: $class);
}

/**
 * The rows of a downloaded file, read back with OpenSpout.
 *
 * @return list<list<mixed>>
 */
function exportRows(TestResponse $response, string $format): array
{
    $path = tempnam(sys_get_temp_dir(), 'ekspor');
    file_put_contents($path, $response->streamedContent());
    $reader = $format === 'csv' ? new CsvReader : new XlsxReader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }

    $reader->close();
    File::delete($path);

    return $rows;
}

it('downloads the filtered registrations as Excel without identity numbers or interview data', function (string $preset): void {
    formSchool('a', $preset);
    exportApplicants();

    $response = $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')->get(EXPORT_URL)->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('data-pendaftar-'.now('Asia/Jakarta')->format('Y-m-d').'.xlsx')
        ->and($response->headers->get('Content-Type'))->toContain('spreadsheetml');

    $rows = exportRows($response, 'xlsx');
    $text = json_encode($rows, JSON_UNESCAPED_UNICODE);
    $headers = array_map(strval(...), $rows[0]);

    expect($headers)->toBe(ExportColumns::headers())
        ->and($rows)->toHaveCount(3)
        ->and($text)->toContain('Eka Rahma')->toContain('0145555555')->toContain('EKS-2');

    foreach (EXPORT_SECRETS as $secret) {
        expect($text)->not->toContain($secret);
    }

    foreach (['NIK', 'KK', 'Kartu Keluarga', 'Penghasilan', 'Pekerjaan', 'Pendidikan', 'Tanggungan'] as $word) {
        expect(implode('|', $headers))->not->toContain($word);
    }
})->with(['umum', 'demo']);

it('downloads CSV with the same filters as the list', function (): void {
    formSchool('a', 'umum');
    exportApplicants();

    $response = $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')
        ->get(EXPORT_URL.'?format=csv&q=eka')
        ->assertOk();

    expect($response->headers->get('Content-Disposition'))->toEndWith('.csv');
    $rows = exportRows($response, 'csv');
    $text = json_encode($rows, JSON_UNESCAPED_UNICODE);

    expect($rows)->toHaveCount(2)
        ->and($rows[1])->toContain('EKS-1');

    foreach (EXPORT_SECRETS as $secret) {
        expect($text)->not->toContain($secret);
    }
});

it('writes the export to the audit log with the filters and row count, without the search text', function (): void {
    formSchool('a', 'umum');
    exportApplicants();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get(EXPORT_URL.'?q=Eka%20Rahma&filter[status]=registered')->assertOk()->streamedContent();

    school('a');
    $log = AuditLog::query()->where('auditable_type', RegistrationExportController::AUDITABLE_TYPE)->sole();
    $stored = json_encode($log->new_values, JSON_UNESCAPED_UNICODE);

    expect($log->event)->toBe(AuditEvent::Exported)
        ->and($log->new_values['baris'] ?? null)->toBe(1)
        ->and($log->new_values['format'] ?? null)->toBe('xlsx')
        ->and($log->new_values['filter']['status'] ?? null)->toBe('registered')
        ->and($log->new_values['filter']['pencarian'] ?? null)->toBeTrue()
        ->and($stored)->not->toContain('Eka')->not->toContain('0145555555');
});

it('lets only staff with pendaftar.export download', function (): void {
    school('a');
    $this->get(EXPORT_URL)->assertRedirect();

    school('a');
    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get(EXPORT_URL)->assertForbidden();

    school('a');
    expect(AuditLog::query()->where('auditable_type', RegistrationExportController::AUDITABLE_TYPE)->exists())->toBeFalse();
});
