<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\Models\AuditLog;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Jenis berkas" (`/pengaturan/jenis-dokumen`, `pengaturan.pendaftaran`, D-224): list, add, change, order,
 * (de)activate and delete document types through SaveDocumentType, SetListItemActive and DeleteListItem.
 */
function nomorDokumenEmptyTypes(): void
{
    DocumentType::withTrashed()->forceDelete();
}

/** @return array<string, mixed> */
function nomorDokumenInput(array $overrides = []): array
{
    return [
        'name' => ['id' => 'Surat Keterangan', 'en' => 'Statement letter', 'ar' => ''],
        'description' => ['id' => 'Dari sekolah asal.', 'en' => '', 'ar' => ''],
        'template_label' => ['id' => '', 'en' => '', 'ar' => ''],
        'kind' => 'upload',
        'due_self' => 'registration',
        'due_assisted' => 'reregistration',
        'is_required' => true,
        'may_follow' => true,
        'max_size_kb' => '1024',
        'extensions' => ['pdf', 'jpg'],
        'in_form' => true,
        'show_on_card' => false,
        'template_enabled' => false,
        'is_active' => true,
        ...$overrides,
    ];
}

it('lists the document types in order with their addresses and options', function (): void {
    school('a');
    nomorDokumenEmptyTypes();
    $second = DocumentType::factory()->create(['name' => 'Kartu Keluarga', 'sort_order' => 2]);
    $first = DocumentType::factory()->paper()->create(['name' => 'Rapor', 'sort_order' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/jenis-dokumen')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/JenisDokumen')
            ->where('title', 'Jenis berkas')
            ->has('breadcrumbs', 2)
            ->has('types', 2)
            ->where('types.0.id', $first->id)
            ->where('types.0.kind', 'paper')
            ->where('types.1.name', 'Kartu Keluarga')
            ->where('types.1.extensions', ['jpg', 'jpeg', 'png', 'pdf'])
            ->where('types.1.urls.update', '/pengaturan/jenis-dokumen/'.$second->id)
            ->where('types.1.urls.templateDownload', null)
            ->where('options.extensions', DocumentType::ALLOWED_EXTENSIONS)
            ->has('options.kinds', 2)
            ->has('options.dues', 3)
            ->where('urls.store', '/pengaturan/jenis-dokumen')
            ->where('urls.reorder', '/pengaturan/jenis-dokumen/urutan'));
});

it('shows an empty list when there are no document types', function (): void {
    school('a');
    nomorDokumenEmptyTypes();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/jenis-dokumen')
        ->assertInertia(fn (Assert $page): Assert => $page->component('Pengaturan/JenisDokumen')->has('types', 0));
});

it('lets only people with pengaturan.pendaftaran in', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['name' => 'Tetap']);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $base = 'http://a.test/pengaturan/jenis-dokumen';

    $this->actingAs($panitia, 'web')->get($base)->assertForbidden();
    $this->actingAs($panitia, 'web')->post($base, nomorDokumenInput())->assertForbidden();
    $this->actingAs($panitia, 'web')->put($base.'/urutan', ['ids' => [$type->id]])->assertForbidden();
    $this->actingAs($panitia, 'web')->put($base.'/'.$type->id, nomorDokumenInput())->assertForbidden();
    $this->actingAs($panitia, 'web')->put($base.'/'.$type->id.'/aktif', ['active' => false])->assertForbidden();
    $this->actingAs($panitia, 'web')->delete($base.'/'.$type->id)->assertForbidden();

    school('a');
    expect($type->fresh()?->name)->toBe('Tetap')
        ->and($type->fresh()?->is_active)->toBeTrue();

    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $this->actingAs($owner, 'web')->get($base)->assertOk();
});

it('sends a guest to the sign-in page', function (): void {
    school('a');
    $type = DocumentType::factory()->create();
    $base = 'http://a.test/pengaturan/jenis-dokumen';

    $this->get($base)->assertRedirect('http://a.test/masuk');
    $this->post($base, nomorDokumenInput())->assertRedirect('http://a.test/masuk');
    $this->put($base.'/urutan', ['ids' => [$type->id]])->assertRedirect('http://a.test/masuk');
    $this->put($base.'/'.$type->id, nomorDokumenInput())->assertRedirect('http://a.test/masuk');
    $this->put($base.'/'.$type->id.'/aktif', ['active' => false])->assertRedirect('http://a.test/masuk');
    $this->delete($base.'/'.$type->id)->assertRedirect('http://a.test/masuk');
});

it('adds a document type with a code made from its name, last in the list, audited', function (): void {
    school('a');
    nomorDokumenEmptyTypes();
    DocumentType::factory()->create(['code' => 'surat-keterangan', 'sort_order' => 4]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->post('http://a.test/pengaturan/jenis-dokumen', nomorDokumenInput())
        ->assertRedirect('/pengaturan/jenis-dokumen')
        ->assertSessionHasNoErrors();

    school('a');
    $type = DocumentType::query()->where('code', 'surat-keterangan-2')->firstOrFail();

    expect($type->name)->toBe('Surat Keterangan')
        ->and($type->name_en)->toBe('Statement letter')
        ->and($type->name_ar)->toBeNull()
        ->and($type->description)->toBe('Dari sekolah asal.')
        ->and($type->extensionList())->toBe(['pdf', 'jpg'])
        ->and($type->max_size_kb)->toBe(1024)
        ->and($type->due_assisted->value)->toBe('reregistration')
        ->and($type->may_follow)->toBeTrue()
        ->and($type->sort_order)->toBe(5)
        ->and(AuditLog::query()->where('auditable_type', $type->getMorphClass())->where('auditable_id', (string) $type->id)->exists())->toBeTrue();
});

it('changes a document type and keeps its code and example file', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['code' => 'akta', 'template_path' => 'templates/akta-contoh.pdf', 'template_name' => 'contoh.pdf']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/jenis-dokumen/'.$type->id, nomorDokumenInput([
        'name' => ['id' => 'Akta Kelahiran', 'en' => '', 'ar' => 'شهادة الميلاد'],
        'kind' => 'paper',
        'in_form' => true,
        'template_enabled' => true,
        'template_label' => ['id' => 'Lihat contoh', 'en' => '', 'ar' => ''],
    ]))->assertRedirect('/pengaturan/jenis-dokumen')->assertSessionHasNoErrors();

    school('a');
    $fresh = $type->fresh();

    expect($fresh?->code)->toBe('akta')
        ->and($fresh?->name)->toBe('Akta Kelahiran')
        ->and($fresh?->name_ar)->toBe('شهادة الميلاد')
        ->and($fresh?->in_form)->toBeFalse()
        ->and($fresh?->template_path)->toBe('templates/akta-contoh.pdf')
        ->and($fresh?->template_enabled)->toBeTrue()
        ->and($fresh?->template_label)->toBe('Lihat contoh')
        ->and(AuditLog::query()->where('auditable_id', (string) $type->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('sends errors back under the form names', function (array $overrides, string $field): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson('http://a.test/pengaturan/jenis-dokumen', nomorDokumenInput($overrides))
        ->assertJsonValidationErrors($field);

    school('a');
    expect(DocumentType::query()->where('name', 'Surat Keterangan')->exists())->toBeFalse();
})->with([
    'no name' => [['name' => ['id' => '', 'en' => '', 'ar' => '']], 'name.id'],
    'long english name' => [['name' => ['id' => 'Surat', 'en' => str_repeat('a', 101), 'ar' => '']], 'name.en'],
    'unknown file type' => [['extensions' => ['pdf', 'exe']], 'extensions'],
    'no file type' => [['extensions' => []], 'extensions'],
    'too small' => [['max_size_kb' => '10'], 'max_size_kb'],
    'too big' => [['max_size_kb' => '999999'], 'max_size_kb'],
    'unknown kind' => [['kind' => 'email'], 'kind'],
    'example without file' => [['template_enabled' => true], 'template_enabled'],
]);

it('allows only one document on the card', function (): void {
    school('a');
    DocumentType::factory()->create(['name' => 'Pas Foto', 'show_on_card' => true]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson('http://a.test/pengaturan/jenis-dokumen', nomorDokumenInput(['show_on_card' => true]))
        ->assertJsonValidationErrors('show_on_card');
});

it('saves a new order with one audit row per moved type', function (): void {
    school('a');
    nomorDokumenEmptyTypes();
    $one = DocumentType::factory()->create(['sort_order' => 1]);
    $two = DocumentType::factory()->create(['sort_order' => 2]);
    $three = DocumentType::factory()->create(['sort_order' => 3]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/jenis-dokumen/urutan', ['ids' => [$three->id, $one->id, $two->id]])
        ->assertRedirect('/pengaturan/jenis-dokumen')
        ->assertSessionHasNoErrors();

    school('a');
    expect(DocumentType::query()->ordered()->pluck('id')->all())->toBe([$three->id, $one->id, $two->id])
        ->and(AuditLog::query()->where('event', 'updated')->where('auditable_type', $one->getMorphClass())->count())->toBe(3);
});

it('refuses an order that misses or invents a type', function (array $ids): void {
    school('a');
    nomorDokumenEmptyTypes();
    $one = DocumentType::factory()->create(['sort_order' => 1]);
    $two = DocumentType::factory()->create(['sort_order' => 2]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $ids = array_map(static fn (string $id): int => match ($id) {
        'one' => $one->id,
        'two' => $two->id,
        default => 999999,
    }, $ids);

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/jenis-dokumen/urutan', ['ids' => $ids])
        ->assertJsonValidationErrors('ids');

    school('a');
    expect(DocumentType::query()->ordered()->pluck('id')->all())->toBe([$one->id, $two->id]);
})->with([
    'missing' => [['two']],
    'unknown' => [['two', 'other']],
    'twice' => [['two', 'two']],
]);

it('activates and deactivates a document type, audited', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['name' => 'Ijazah']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/aktif', ['active' => false])
        ->assertRedirect('/pengaturan/jenis-dokumen');

    school('a');
    expect($type->fresh()?->is_active)->toBeFalse();

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/jenis-dokumen/'.$type->id.'/aktif', ['active' => true]);

    school('a');
    expect($type->fresh()?->is_active)->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $type->id)->where('event', 'updated')->count())->toBe(2);
});

it('deletes a document type, audited', function (): void {
    school('a');
    $type = DocumentType::factory()->create(['name' => 'Sertifikat']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/jenis-dokumen/'.$type->id)
        ->assertRedirect('/pengaturan/jenis-dokumen');

    school('a');
    expect(DocumentType::query()->find($type->id))->toBeNull()
        ->and(AuditLog::query()->where('auditable_id', (string) $type->id)->where('event', 'deleted')->exists())->toBeTrue();
});

it('answers 404 for a document type that does not exist', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/jenis-dokumen/999999/aktif', ['active' => true])->assertNotFound();
    $this->actingAs($admin, 'web')->delete('http://a.test/pengaturan/jenis-dokumen/999999')->assertNotFound();
});
