<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\Gender;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Modules\Tes\Sheet\AttendanceSheet;
use App\Pdf\Drivers\BrowserDriver;
use App\Pdf\Drivers\MpdfDriver;
use App\Pdf\Engine;
use App\Pdf\PdfHtml;
use App\Platform\Audit\Models\AuditLog;
use Tests\Feature\Pdf\Support\BrowserHarness;
use Tests\Feature\Pdf\Support\FakePdfDriver;
use Tests\Feature\Pdf\Support\PdfText;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * The attendance sheet of one test session (R15a, D-153, D-268): PDF type `attendance`, participants in seat order, on
 * every engine the school may pick; never NIK, NISN or KK; printing changes nothing.
 */

const SHEET_NIK = '3319010101100001';
const SHEET_NISN = '0101234567';
const SHEET_KK = '3319010101100099';

/** @param list<array<string, mixed>> $students */
function sheetSession(array $students, string $room = 'Ruang Melati'): TestSession
{
    $first = Applicants::registration($students[0] ?? []);
    $session = TestSession::factory()->forYearOf($first->wave)->on('2027-03-10', '08:00', '10:00')
        ->for(TestRoom::factory()->create(['name' => $room]), 'room')->create(['wave_id' => null, 'label' => null, 'quota' => 100]);

    foreach ($students as $index => $student) {
        $registration = $index === 0 ? $first : Applicants::registration($student, [], $first->wave, $first->classType);
        resolve(SeatService::class)->place($registration, $session, null);
    }

    return $session;
}

/** @return list<array<string, mixed>> */
function sheetStudents(int $count): array
{
    return array_map(static fn (int $i): array => [
        'full_name' => $i % 7 === 0
            ? 'Muhammad Abdurrahman Nurul Firdausi Al Ghifari Kusumaningrat '.$i
            : 'Peserta Contoh '.$i,
        'gender' => $i % 2 === 0 ? Gender::Male : Gender::Female,
        'nik' => SHEET_NIK, 'nisn' => SHEET_NISN, 'kk_number' => SHEET_KK,
    ], range(1, $count));
}

function sheetHtml(TestSession $session): string
{
    return resolve(PdfHtml::class)->render(resolve(AttendanceSheet::class)->build($session->refresh()));
}

beforeEach(function (): void {
    school('a');
    schoolSetting('a', 'school.identity.name', 'Sekolah Uji Daftar');
    schoolSetting('a', 'school.identity.address', 'Jalan Contoh 1, Kota Contoh');
});

it('numbers the participants with the seat number of the screen', function (): void {
    $session = sheetSession(sheetStudents(3));
    TestAssignment::query()->orderBy('seat_number')->firstOrFail()->update(['seat_number' => 9]);

    $rows = array_merge(...resolve(AttendanceSheet::class)->build($session)->data['pages']);

    expect(array_column($rows, 'position'))->toBe(range(1, count($rows)))
        ->and(array_column($rows, 'seat'))->toBe(TestAssignment::query()->orderBy('seat_number')->pluck('seat_number')->all());
});

it('lists the participants in seat order with the session facts and the totals', function (): void {
    $session = sheetSession(sheetStudents(3));
    $seats = TestAssignment::query()->orderBy('seat_number')->get();
    // The last child gets the first chair.
    $seats[0]->update(['seat_number' => 9]);
    resolve(SeatService::class)->record($seats[1]->registration, AssignmentStatus::Present, StaffAccounts::make(SchoolRole::PetugasTes)->id);

    $document = resolve(AttendanceSheet::class)->build($session->refresh());
    $html = sheetHtml($session);

    expect($document->type)->toBe('attendance')
        ->and($document->filename)->toBe('daftar-hadir-2027-03-10-ruang-melati.pdf')
        ->and(array_column($document->data['pages'][0], 'name'))->toBe(['Peserta Contoh 2', 'Peserta Contoh 3', 'Peserta Contoh 1'])
        ->and(array_column($document->data['pages'][0], 'note'))->toBe(['Hadir', '', ''])
        ->and($html)->toContain('Sekolah Uji Daftar', 'Jalan Contoh 1, Kota Contoh', 'Rabu, 10 Maret 2027', '08.00–10.00')
        ->toContain('Ruang Melati', 'Semua gelombang', 'Jumlah peserta: 3 (laki-laki 1, perempuan 2)', 'Pengawas Ruang', 'Halaman 1 dari 1')
        ->toContain($seats[1]->registration->registration_number, $seats[1]->registration->classType->translated('name', 'id'))
        ->not->toContain(SHEET_NIK)
        ->not->toContain(SHEET_NISN)
        ->not->toContain(SHEET_KK);
});

it('leaves out cancelled and deleted registrations', function (): void {
    $session = sheetSession(sheetStudents(3));
    $seats = TestAssignment::query()->orderBy('seat_number')->get();
    $seats[0]->registration->forceFill(['status' => RegistrationStatus::Cancelled])->saveQuietly();
    $seats[1]->registration->deleteQuietly();

    expect(sheetHtml($session))->toContain('Peserta Contoh 3', 'Jumlah peserta: 1 ')
        ->not->toContain('Peserta Contoh 1')
        ->not->toContain('Peserta Contoh 2');
});

it('prints a session without participants', function (): void {
    $wave = Applicants::registration()->wave;
    $session = TestSession::factory()->forYearOf($wave)->create();

    expect(sheetHtml($session))->toContain('Belum ada peserta di sesi ini.', 'Jumlah peserta: 0 ', 'Halaman 1 dari 1');
});

it('gives the pages it announces on mPDF, each with the table header', function (int $count, int $pages): void {
    $document = resolve(AttendanceSheet::class)->build(sheetSession(sheetStudents($count)));
    $pdf = resolve(MpdfDriver::class)->render($document, resolve(PdfHtml::class)->render($document))->content;

    expect($document->data['pages'])->toHaveCount($pages)
        ->and(PdfText::pages($pdf))->toBe($pages);

    PdfText::requireOrSkip(PdfText::hasPdftotext(), 'pdftotext');
    $text = PdfText::flat($pdf);
    expect(substr_count($text, 'No. Pendaftaran'))->toBe($pages)
        ->and($text)->toContain('Halaman '.$pages.' dari '.$pages);
})->with([[1, 1], [30, 2], [48, 3]]);

it('gives the same pages in the browser engine', function (): void {
    PdfText::requireOrSkip(BrowserHarness::available(), 'Chrome and the PDF scripts');
    $document = resolve(AttendanceSheet::class)->build(sheetSession(sheetStudents(48)));
    $pdf = BrowserHarness::render(BrowserDriver::payload($document, resolve(PdfHtml::class)->render($document)));

    expect(PdfText::pages($pdf))->toBe(3);
});

it('downloads the sheet with the engine the school chose, private and without a trace', function (string $engine): void {
    FakePdfDriver::bind();
    schoolSetting('a', 'pdf.engine.attendance', $engine);
    $session = sheetSession(sheetStudents(2));
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $logs = AuditLog::query()->count();
    $seats = TestAssignment::query()->orderBy('id')->get()->toArray();
    School::forgetCurrent();

    $response = $this->actingAs($staff, 'web')->get("http://a.test/admin/tes/sesi/{$session->id}/daftar-hadir")->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->headers->get('X-Robots-Tag'))->toContain('noindex');

    if ($engine !== Engine::Browser->value) {
        expect($response->headers->get('Content-Type'))->toBe('application/pdf')
            ->and($response->headers->get('Content-Disposition'))->toBe('attachment; filename="daftar-hadir-2027-03-10-ruang-melati.pdf"');
    }

    school('a');
    expect(AuditLog::query()->count())->toBe($logs)
        ->and(TestAssignment::query()->orderBy('id')->get()->toArray())->toBe($seats);
})->with(['gotenberg', 'mpdf', 'browser']);

it('is only for staff who record attendance', function (?SchoolRole $role, int $status): void {
    FakePdfDriver::bind();
    $session = sheetSession(sheetStudents(1));
    $user = $role instanceof SchoolRole ? StaffAccounts::make($role) : null;
    School::forgetCurrent();

    if ($user instanceof User) {
        $this->actingAs($user, 'web');
    }

    $this->get("http://a.test/admin/tes/sesi/{$session->id}/daftar-hadir")->assertStatus($status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 200],
    'petugas tes' => [SchoolRole::PetugasTes, 200],
    'pimpinan' => [SchoolRole::Pimpinan, 403],
    'bendahara' => [SchoolRole::Bendahara, 403],
    'guest' => [null, 302],
]);

it('finds no sheet for an unknown session', function (): void {
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->get('http://a.test/admin/tes/sesi/999999/daftar-hadir')->assertNotFound();
});
