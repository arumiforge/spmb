<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Berkas\Models\StudentDocumentVersion;
use App\Modules\Berkas\Staff\RegistrationDocumentsData;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Berkas\BerkasFixtures;
use Tests\Feature\Berkas\Staff\StaffBerkasFixtures as Fx;
use Tests\Support\StaffAccounts;

/**
 * The staff Berkas routes (R13) never cross schools: the queue lists only the host's registrations, a registration,
 * document type or file version of school B is not found on school A's host, and a file kept by staff sits under its
 * own school's root (D-165).
 */

/**
 * School A with one registration and school B with two (so B's second ids do not exist in A), each with an upload
 * type, a paper type and an uploaded document; plus a checking staff member of school A.
 *
 * @return array{staff: User, a: array{registration: Registration, upload: DocumentType, paper: DocumentType, version: int}, b: array{registration: Registration, upload: DocumentType, paper: DocumentType, version: int}}
 */
function berkasStaffSchools(): array
{
    $schools = [];

    foreach (['a' => 1, 'b' => 2] as $key => $count) {
        school($key);
        $upload = Fx::uploadType();
        $paper = Fx::paperType();
        $upload2 = $count > 1 ? Fx::uploadType() : $upload;
        $paper2 = $count > 1 ? Fx::paperType() : $paper;

        for ($i = 1; $i <= $count; $i++) {
            $registration = Fx::registration(registration: ['registration_number' => strtoupper($key).'-'.$i]);
            $document = Fx::uploaded($registration, $upload);
        }

        $schools[$key] = [
            'registration' => $registration,
            'upload' => $upload2,
            'paper' => $paper2,
            'version' => (int) $document->current_version_id,
        ];
    }

    school('a');
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    return ['staff' => $staff, ...$schools];
}

it('lists only the registrations of the host\'s school in the queue', function (): void {
    $s = berkasStaffSchools();

    $response = $this->actingAs($s['staff'], 'web')->get('http://a.test/admin/berkas')->assertOk();

    /** @var list<array{number: string}> $rows */
    $rows = $response->viewData('page')['props']['registrations']['data'];
    expect(array_column($rows, 'number'))->toBe(['A-1']);

    $this->actingAs($s['staff'], 'web')->get('http://a.test/admin/berkas?buka='.$s['b']['registration']->id)
        ->assertOk()->assertInertia(fn ($page) => $page->where('opened', null));
});

it('does not find school B\'s registration, type or file on school A\'s host', function (string $method, string $path): void {
    $s = berkasStaffSchools();
    $a = $s['a'];
    $b = $s['b'];

    // Each path mixes in one id that exists only in school B.
    $path = strtr($path, [
        '{rb}' => (string) $b['registration']->id,
        '{ra}' => (string) $a['registration']->id,
        '{ub}' => (string) $b['upload']->id,
        '{pb}' => (string) $b['paper']->id,
        '{ua}' => (string) $a['upload']->id,
    ]);

    $this->actingAs($s['staff'], 'web')->call($method, 'http://a.test'.$path, [
        'verdict' => 'diterima',
        'file' => BerkasFixtures::file('a.pdf', BerkasFixtures::pdf()),
    ])->assertNotFound();

    school('a');
    expect(StudentDocument::query()->count())->toBe(1);
})->with([
    'receipt of B\'s registration' => ['GET', '/admin/berkas/{rb}/tanda-terima'],
    'check on B\'s registration' => ['POST', '/admin/berkas/{rb}/jenis/{ua}/periksa'],
    'check with B\'s type' => ['POST', '/admin/berkas/{ra}/jenis/{ub}/periksa'],
    'receive with B\'s type' => ['POST', '/admin/berkas/{ra}/jenis/{pb}/terima'],
    'replace on B\'s registration' => ['POST', '/admin/berkas/{rb}/jenis/{ua}/ganti'],
    'replace with B\'s type' => ['POST', '/admin/berkas/{ra}/jenis/{ub}/ganti'],
]);

it('does not show school B\'s file version on school A\'s host', function (): void {
    $s = berkasStaffSchools();

    school('b');
    $url = RegistrationDocumentsData::previewUrl(StudentDocumentVersion::query()->findOrFail($s['b']['version']));
    School::forgetCurrent();

    $this->actingAs($s['staff'], 'web')->get('http://a.test'.$url)->assertNotFound();
});

it('keeps a file replaced by staff under the host\'s school root', function (): void {
    $s = berkasStaffSchools();
    $a = $s['a'];

    $this->actingAs($s['staff'], 'web')->withHeader('Accept', 'application/json')
        ->post('http://a.test/admin/berkas/'.$a['registration']->id.'/jenis/'.$a['upload']->id.'/ganti', [
            'file' => BerkasFixtures::file('kk.pdf', BerkasFixtures::pdf(2)),
        ])->assertRedirect();

    $schoolA = school('a');
    $path = StudentDocumentVersion::query()->orderByDesc('id')->firstOrFail()->file_path;
    $rootA = Storage::disk(PrefixStorageTask::DISK)->path($path);

    school('b');
    expect($rootA)->toStartWith(PrefixStorageTask::schoolRoot($schoolA->id).'/')
        ->and(Storage::disk(PrefixStorageTask::DISK)->exists($path))->toBeFalse()
        ->and(StudentDocumentVersion::query()->count())->toBe(2);
});
