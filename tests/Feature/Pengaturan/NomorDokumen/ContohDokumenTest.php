<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\StaffAccounts;

/**
 * Example files of document types (`/pengaturan/jenis-dokumen/{id}/contoh`, `pengaturan.pendaftaran`): stored on
 * the school's own disk as `templates/<code>-<random>.<ext>`, checked by name and content, never SVG; a replaced
 * file is deleted, and only staff with the permission can download it.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('templates');
    }
});

/** A real file on disk, so its content (not its name) decides the type, as for a browser upload. */
function nomorDokumenUpload(string $name, string $content): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'contoh');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function nomorDokumenPdf(string $name = 'contoh surat.pdf'): UploadedFile
{
    return nomorDokumenUpload($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
}

it('stores an example file on the school disk and shows it to applicants, audited', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['code' => 'surat-pernyataan', 'name' => 'Surat Pernyataan']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh', ['file' => nomorDokumenPdf()])
        ->assertRedirect('/pengaturan/jenis-dokumen')
        ->assertSessionHasNoErrors();

    school('a');
    $fresh = $type->fresh();

    expect($fresh?->template_path)->toMatch('#\Atemplates/surat-pernyataan-[a-z0-9]{16}\.pdf\z#')
        ->and($fresh?->template_name)->toBe('contoh surat.pdf')
        ->and($fresh?->template_enabled)->toBeTrue()
        ->and(Storage::disk('school')->exists((string) $fresh?->template_path))->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $type->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('accepts an image example', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['code' => 'pas-foto']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh', ['file' => UploadedFile::fake()->image('foto.jpeg', 20, 20)])
        ->assertSessionHasNoErrors();

    school('a');
    expect($type->fresh()?->template_path)->toEndWith('.jpg');
});

it('refuses a file that is not a safe example', function (Closure $file): void {
    school('a');
    $type = DocumentType::factory()->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh', ['file' => $file()], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('file');

    school('a');
    expect($type->fresh()?->template_path)->toBeNull()
        ->and(Storage::disk('school')->allFiles('templates'))->toBe([]);
})->with([
    'nothing' => fn (): ?UploadedFile => null,
    'svg' => fn (): UploadedFile => nomorDokumenUpload('contoh.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
    'svg named png' => fn (): UploadedFile => nomorDokumenUpload('contoh.png', '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" width="1" height="1"/>'),
    'text named pdf' => fn (): UploadedFile => nomorDokumenUpload('contoh.pdf', 'just some plain text, not a document'),
    'program' => fn (): UploadedFile => nomorDokumenUpload('contoh.exe', "MZ\x90\x00\x03\x00\x00\x00"),
    'too large' => fn (): UploadedFile => UploadedFile::fake()->create('contoh.pdf', 10241, 'application/pdf'),
]);

it('explains a wrong file in plain words', function (): void {
    school('a');
    $type = DocumentType::factory()->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')
        ->post('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh', ['file' => nomorDokumenUpload('contoh.pdf', 'plain text')], ['Accept' => 'application/json'])
        ->assertJsonPath('errors.file.0', fn (string $message): bool => str_starts_with($message, 'File contoh harus berupa PDF'));
});

it('deletes the old file when an example is replaced, and keeps whether it is shown', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['code' => 'akta']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $url = 'http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh';

    $this->actingAs($admin, 'web')->post($url, ['file' => nomorDokumenPdf()]);
    school('a');
    $first = (string) $type->fresh()?->template_path;
    $type->fresh()?->forceFill(['template_enabled' => false])->save();

    $this->actingAs($admin, 'web')->post($url, ['file' => nomorDokumenPdf('baru.pdf')])->assertSessionHasNoErrors();

    school('a');
    $fresh = $type->fresh();

    expect($fresh?->template_path)->not->toBe($first)
        ->and($fresh?->template_name)->toBe('baru.pdf')
        ->and($fresh?->template_enabled)->toBeFalse()
        ->and(Storage::disk('school')->exists($first))->toBeFalse()
        ->and(Storage::disk('school')->exists((string) $fresh?->template_path))->toBeTrue();
});

it('keeps a replaced file that another document type still uses', function (): void {
    school('a');
    Storage::disk('school')->put('templates/bersama.pdf', '%PDF-1.4');
    $type = DocumentType::factory()->create(['template_path' => 'templates/bersama.pdf']);
    DocumentType::factory()->create(['template_path' => 'templates/bersama.pdf']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->post('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh', ['file' => nomorDokumenPdf()]);

    school('a');
    expect(Storage::disk('school')->exists('templates/bersama.pdf'))->toBeTrue();
});

it('removes an example file, hides it and deletes it from the disk, audited', function (): void {
    school('a');
    Storage::disk('school')->put('templates/akta-lama.pdf', '%PDF-1.4');
    $type = DocumentType::factory()->create(['template_path' => 'templates/akta-lama.pdf', 'template_name' => 'akta.pdf', 'template_enabled' => true]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh')
        ->assertRedirect('/pengaturan/jenis-dokumen');

    school('a');
    $fresh = $type->fresh();

    expect($fresh?->template_path)->toBeNull()
        ->and($fresh?->template_name)->toBeNull()
        ->and($fresh?->template_enabled)->toBeFalse()
        ->and(Storage::disk('school')->exists('templates/akta-lama.pdf'))->toBeFalse()
        ->and(AuditLog::query()->where('auditable_id', (string) $type->id)->where('event', 'updated')->exists())->toBeTrue();

    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh')->assertNotFound();
});

it('lets staff with the permission download the example under its own name', function (): void {
    school('a');
    Storage::disk('school')->put('templates/akta-unduh.pdf', '%PDF-1.4 contoh');
    $type = DocumentType::factory()->create(['template_path' => 'templates/akta-unduh.pdf', 'template_name' => 'Contoh Akta.pdf']);
    $url = 'http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh';

    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $response = $this->actingAs($admin, 'web')->get($url)->assertOk();
    expect((string) $response->headers->get('content-disposition'))->toContain('Contoh Akta.pdf')
        ->and($response->streamedContent())->toBe('%PDF-1.4 contoh');

    school('a');
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $this->actingAs($panitia, 'web')->get($url)->assertForbidden();
});

it('answers 404 when there is no example to download', function (): void {
    school('a');
    $none = DocumentType::factory()->create();
    $missing = DocumentType::factory()->create(['template_path' => 'templates/hilang.pdf']);
    $outside = DocumentType::factory()->create(['template_path' => '../rahasia.pdf']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    foreach ([$none, $missing, $outside] as $type) {
        $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh')->assertNotFound();
    }
});

it('keeps example files away from people without the permission and guests', function (): void {
    school('a');
    $type = DocumentType::factory()->create();
    $url = 'http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/contoh';
    $panitia = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($panitia, 'web')->post($url, ['file' => nomorDokumenPdf()])->assertForbidden();
    $this->actingAs($panitia, 'web')->delete($url)->assertForbidden();

    $this->app['auth']->forgetGuards();
    $this->post($url, ['file' => nomorDokumenPdf()])->assertRedirect('http://a.test/masuk');
    $this->delete($url)->assertRedirect('http://a.test/masuk');
    $this->get($url)->assertRedirect('http://a.test/masuk');

    school('a');
    expect($type->fresh()?->template_path)->toBeNull()
        ->and(Storage::disk('school')->allFiles('templates'))->toBe([]);
});
