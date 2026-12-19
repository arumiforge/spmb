<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Applicant\Session\ApplicantSession;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pendaftaran\Models\Student;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Pendaftaran\Applicant\StatusFixtures;
use Tests\Support\Applicants;

/**
 * The applicant's status page, corrections and uploads (GET /cek-status/data and /cek-status/ubah with /en/… and
 * /ar/…, PUT /cek-status/ubah, POST /cek-status/berkas/{documentType}): an applicant's access belongs to one school
 * and one registration. Another school's host never honours it, even for a registration with the same id, and the
 * page, the corrections and the files stay with the school (Octane: alternating hosts in one process).
 */
beforeEach(function (): void {
    foreach (['a', 'b'] as $key) {
        schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    }
});

/**
 * One registration per school; both get id 1 in their own database.
 *
 * @return array{a: array{School, Registration}, b: array{School, Registration}}
 */
function cekStatusSchools(): array
{
    $schools = [];

    foreach (['a' => 'Murid Sekolah Satu', 'b' => 'Murid Sekolah Dua'] as $key => $name) {
        $school = school($key);
        $schools[$key] = [$school, Applicants::registration(['full_name' => $name, 'address' => 'Alamat '.$key])];
        StatusFixtures::uploadType(['name' => 'Akta '.$key]);
        School::forgetCurrent();
    }

    return $schools;
}

/**
 * @return list<array{string, string, array<string, mixed>}>
 */
function cekStatusRequests(): array
{
    return [
        ['GET', '/cek-status/data', []],
        ['GET', '/en/cek-status/data', []],
        ['GET', '/ar/cek-status/data', []],
        ['GET', '/cek-status/ubah', []],
        ['GET', '/en/cek-status/ubah', []],
        ['GET', '/ar/cek-status/ubah', []],
        ['PUT', '/cek-status/ubah', ['address' => 'Alamat palsu', 'locale' => 'id']],
        ['POST', '/cek-status/berkas/1', ['file' => BerkasFixtures::file('akta.pdf', BerkasFixtures::pdf()), 'locale' => 'id']],
    ];
}

/**
 * @param  array<string, mixed>  $data
 */
function cekStatusSend(string $method, string $url, array $data = []): TestResponse
{
    $test = test();
    $response = match ($method) {
        'GET' => $test->get($url),
        'PUT' => $test->put($url, $data),
        default => $test->post($url, $data),
    };
    School::forgetCurrent();

    return $response;
}

it('never honours a school\'s applicant access on another school\'s host', function (): void {
    $schools = cekStatusSchools();
    [$schoolA, $registrationA] = $schools['a'];
    $b = $schools['b'][0];
    expect($registrationA->id)->toBe($schools['b'][1]->id);

    foreach (cekStatusRequests() as [$method, $path, $data]) {
        StatusFixtures::raw([
            ApplicantSession::REGISTRATION_KEY => (string) $registrationA->id,
            ApplicantSession::SCHOOL_KEY => StatusFixtures::schoolKey($schoolA),
            ApplicantSession::SEEN_KEY => now()->getTimestamp(),
        ]);

        $prefix = preg_match('#^/(en|ar)/#', $path, $match) === 1 ? '/'.$match[1] : '';
        $response = cekStatusSend($method, 'http://b.test'.$path, $data)->assertRedirect('http://b.test'.$prefix.'/cek-status');
        expect((string) $response->getContent())->not->toContain('Murid Sekolah')
            ->and(School::current())->toBeNull();
    }

    expect($b->execute(static fn (): array => [
        Student::query()->value('address'),
        StudentDocument::query()->count(),
        RegistrationHistory::query()->where('area', 'correction')->count(),
    ]))->toBe(['Alamat b', 0, 0]);
});

it('keeps each school\'s page, corrections and files with its own applicant when hosts alternate', function (): void {
    $schools = cekStatusSchools();
    $sessions = [];
    foreach ($schools as $key => [$school, $registration]) {
        $sessions[StatusFixtures::schoolKey($school)] = $registration->id;
    }
    StatusFixtures::perSchool($sessions);

    foreach (['a', 'b', 'a', 'b'] as $key) {
        $other = $key === 'a' ? 'Murid Sekolah Dua' : 'Murid Sekolah Satu';

        foreach (['/cek-status/data', '/en/cek-status/data', '/ar/cek-status/data'] as $path) {
            $response = cekStatusSend('GET', 'http://'.$key.'.test'.$path)->assertOk()
                ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                    ->component('Pendaftaran/CekStatus/Data')
                    ->where('registration.name', $key === 'a' ? 'Murid Sekolah Satu' : 'Murid Sekolah Dua')
                    ->etc());
            expect((string) $response->getContent())->not->toContain($other)
                ->and((string) $response->getContent())->not->toContain('Akta '.($key === 'a' ? 'b' : 'a'));
        }

        cekStatusSend('GET', 'http://'.$key.'.test/cek-status/ubah')->assertOk();
    }

    cekStatusSend('PUT', 'http://a.test/cek-status/ubah', ['address' => 'Alamat baru a', 'contact_phone' => '081234567890', 'contact_phone_owner' => 'mother', 'locale' => 'id'])->assertRedirect('http://a.test/cek-status/data');
    cekStatusSend('POST', 'http://b.test/cek-status/berkas/1', ['file' => BerkasFixtures::file('akta.pdf', BerkasFixtures::pdf()), 'locale' => 'id'])
        ->assertRedirect('http://b.test/cek-status/data');

    $state = static fn (School $school): array => $school->execute(static function (): array {
        $document = StudentDocument::query()->with('currentVersion')->first();

        return [
            Student::query()->value('address'),
            $document === null ? null : Storage::disk(PrefixStorageTask::DISK)->exists((string) $document->currentVersion?->file_path),
        ];
    });

    expect($state($schools['a'][0]))->toBe(['Alamat baru a', null])
        ->and($state($schools['b'][0]))->toBe(['Alamat b', true]);
});

it('never opens staff pages with an applicant\'s access', function (): void {
    $schools = cekStatusSchools();
    [$school, $registration] = $schools['a'];
    StatusFixtures::perSchool([StatusFixtures::schoolKey($school) => $registration->id]);

    cekStatusSend('GET', 'http://a.test/dasbor')->assertRedirect();
    cekStatusSend('GET', 'http://a.test/pengaturan/nomor-pendaftaran')->assertRedirect();
});
