<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The registration number page (`/pengaturan/nomor-pendaftaran` with its preview) and the document types with their
 * example files (`/pengaturan/jenis-dokumen/**`) only read and change the school of the host: a document type id of
 * another school is not found, and example files land on the host school's own `school` disk.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('templates');
    }
});

/** A real PDF on disk, so its content decides the type, as for a browser upload. */
function nomorDokumenIsolationPdf(): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'contoh');
    file_put_contents($path, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");

    return new UploadedFile($path, 'contoh.pdf', null, null, true);
}

it('keeps each school\'s registration number pattern to itself', function (): void {
    schoolSetting('b', 'registration.number.format', 'B-{YEAR}-{000}');
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($adminA, 'web')
        ->put('http://a.test/pengaturan/nomor-pendaftaran', ['strategy' => 'pattern', 'format' => 'A-{YY}-{0000}', 'scope' => 'all'])
        ->assertRedirect();
    $this->actingAs($adminA, 'web')
        ->getJson('http://a.test/pengaturan/nomor-pendaftaran/contoh?format='.urlencode('A-{0000}'))
        ->assertOk()
        ->assertJsonPath('valid', true);

    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/nomor-pendaftaran')
        ->assertOk()
        ->assertDontSee('A-{YY}-{0000}')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('values.format', 'B-{YEAR}-{000}')
            ->where('values.scope', 'academic_year'));

    school('b');
    expect(resolve(SchoolSettings::class)->get('registration.number.format'))->toBe('B-{YEAR}-{000}');

    school('a');
    expect(resolve(SchoolSettings::class)->get('registration.number.format'))->toBe('A-{YY}-{0000}')
        ->and(resolve(SchoolSettings::class)->get('registration.number.scope'))->toBe('all');
});

it('keeps each school\'s document types to itself', function (): void {
    school('a');
    $maxA = (int) DocumentType::withTrashed()->max('id');
    school('b');
    // An id that school A does not have, so a found row on A's host could only be B's.
    $id = max($maxA, (int) DocumentType::withTrashed()->max('id')) + 1000;
    $typeB = DocumentType::factory()->create(['id' => $id, 'code' => 'milik-b', 'name' => 'Berkas Milik B']);
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    school('a');
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);
    $countA = DocumentType::query()->count();

    $this->actingAs($adminA, 'web')->get('http://a.test/pengaturan/jenis-dokumen')
        ->assertOk()
        ->assertDontSee('Berkas Milik B');

    $base = 'http://a.test/pengaturan/jenis-dokumen/'.$typeB->id;
    $this->actingAs($adminA, 'web')->put($base, ['name' => ['id' => 'Diubah A']])->assertNotFound();
    $this->actingAs($adminA, 'web')->put($base.'/aktif', ['active' => false])->assertNotFound();
    $this->actingAs($adminA, 'web')->delete($base)->assertNotFound();
    $this->actingAs($adminA, 'web')->get($base.'/contoh')->assertNotFound();
    $this->actingAs($adminA, 'web')->post($base.'/contoh', ['file' => nomorDokumenIsolationPdf()])->assertNotFound();
    $this->actingAs($adminA, 'web')->delete($base.'/contoh')->assertNotFound();

    // Ordering on A's host with B's id is an old list for A: refused, nothing moves anywhere.
    $this->actingAs($adminA, 'web')
        ->putJson('http://a.test/pengaturan/jenis-dokumen/urutan', ['ids' => [$typeB->id]])
        ->assertJsonValidationErrors('ids');

    $this->actingAs($adminA, 'web')->post('http://a.test/pengaturan/jenis-dokumen', [
        'name' => ['id' => 'Berkas Milik A', 'en' => '', 'ar' => ''],
        'kind' => 'upload',
        'due_self' => 'registration',
        'due_assisted' => 'reregistration',
        'is_required' => true,
        'max_size_kb' => '1024',
        'extensions' => ['pdf'],
        'is_active' => true,
    ])->assertRedirect();

    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/jenis-dokumen')
        ->assertOk()
        ->assertDontSee('Berkas Milik A');

    school('b');
    $fresh = DocumentType::query()->find($typeB->id);
    expect($fresh?->name)->toBe('Berkas Milik B')
        ->and($fresh?->is_active)->toBeTrue()
        ->and(DocumentType::query()->where('name', 'Berkas Milik A')->exists())->toBeFalse();

    school('a');
    expect(DocumentType::query()->count())->toBe($countA + 1)
        ->and(DocumentType::query()->where('name', 'Berkas Milik A')->exists())->toBeTrue();
});

it('keeps example files on the school\'s own disk and serves them only on its own host', function (): void {
    school('b');
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    $maxB = (int) DocumentType::withTrashed()->max('id');
    school('a');
    $id = max($maxB, (int) DocumentType::withTrashed()->max('id')) + 1000;
    $typeA = DocumentType::factory()->create(['id' => $id, 'code' => 'surat-a']);
    $adminA = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($adminA, 'web')
        ->post('http://a.test/pengaturan/jenis-dokumen/'.$typeA->id.'/contoh', ['file' => nomorDokumenIsolationPdf()])
        ->assertRedirect();

    school('a');
    $path = (string) $typeA->fresh()?->template_path;
    expect($path)->toStartWith('templates/')
        ->and(Storage::disk('school')->exists($path))->toBeTrue();

    $this->actingAs($adminA, 'web')->get('http://a.test/pengaturan/jenis-dokumen/'.$typeA->id.'/contoh')->assertOk();
    $this->actingAs($adminB, 'web')->get('http://b.test/pengaturan/jenis-dokumen/'.$typeA->id.'/contoh')->assertNotFound();
    $this->actingAs($adminB, 'web')->delete('http://b.test/pengaturan/jenis-dokumen/'.$typeA->id.'/contoh')->assertNotFound();

    school('b');
    expect(Storage::disk('school')->exists($path))->toBeFalse()
        ->and(Storage::disk('school')->allFiles('templates'))->toBe([]);

    school('a');
    expect(Storage::disk('school')->exists($path))->toBeTrue()
        ->and($typeA->fresh()?->template_path)->toBe($path);
});
