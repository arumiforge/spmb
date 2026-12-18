<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveDocumentType;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\DocumentTypeData;
use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Validation\ValidationException;

/**
 * Document types (R8 data layer, D-118, D-224): extensions, sizes, the single card document, paper documents,
 * templates, switching off and audit rows.
 */
beforeEach(function (): void {
    school('a');
});

/** @return array<string, mixed> */
function documentForm(array $overrides = []): array
{
    return [
        'code' => 'akta-lahir',
        'name' => 'Akta Kelahiran',
        'max_size_kb' => 2048,
        'extensions' => ['pdf', 'jpg'],
        'kind' => 'upload',
        'in_form' => true,
        'due_self' => 'registration',
        'due_assisted' => 'reregistration',
        ...$overrides,
    ];
}

/** @return array<string, list<string>> */
function documentErrors(array $data, ?DocumentType $current = null): array
{
    try {
        resolve(SaveDocumentType::class)->handle($data, $current);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('creates an upload document and normalises the extensions', function (): void {
    $type = resolve(SaveDocumentType::class)->handle(documentForm(['extensions' => ' PDF, jpg ,pdf,png ']));

    expect($type->extensions)->toBe('pdf,jpg,png')
        ->and($type->extensionList())->toBe(['pdf', 'jpg', 'png'])
        ->and($type->kind)->toBe(DocumentKind::Upload)
        ->and($type->due_assisted)->toBe(DocumentDue::Reregistration)
        ->and($type->is_required)->toBeTrue()
        ->and(DocumentTypeData::fromModel($type)->extensions)->toBe(['pdf', 'jpg', 'png']);
});

it('refuses bad document input with friendly messages', function (array $override, string $field, string $message): void {
    expect(documentErrors(documentForm($override))[$field][0] ?? null)->toBe($message);
})->with([
    'code with spaces' => [['code' => 'Akta Lahir'], 'code', 'Kode berisi 2 sampai 30 huruf kecil, angka atau tanda minus, misalnya akta-lahir.'],
    'size too small' => [['max_size_kb' => 50], 'max_size_kb', 'Ukuran file terbesar harus di antara 100 KB dan 50 MB.'],
    'size too big' => [['max_size_kb' => 60000], 'max_size_kb', 'Ukuran file terbesar harus di antara 100 KB dan 50 MB.'],
    'no extension' => [['extensions' => []], 'extensions', 'Pilih minimal satu jenis file.'],
    'unknown extension' => [['extensions' => ['pdf', 'exe']], 'extensions.1', 'Jenis file ini tidak bisa dipakai. Pilih dari daftar yang ada.'],
    'unknown kind' => [['kind' => 'email'], 'kind', 'Pilihan cara menyerahkan tidak dikenali.'],
    'template path outside' => [['template_path' => '../secret.pdf'], 'template_path', 'Letak file contoh tidak dikenali. Unggah ulang filenya.'],
    'template shown without file' => [['template_enabled' => true], 'template_enabled', 'Unggah file contohnya dulu sebelum menampilkannya.'],
]);

it('lets only one document show on the card', function (): void {
    resolve(SaveDocumentType::class)->handle(documentForm(['code' => 'pas-foto', 'name' => 'Pas Foto', 'show_on_card' => true]));

    expect(documentErrors(documentForm(['show_on_card' => true]))['show_on_card'][0] ?? null)
        ->toBe('Hanya satu jenis berkas yang bisa tampil di kartu. Sekarang yang tampil: Pas Foto.')
        ->and(documentErrors(documentForm(['show_on_card' => false])))->toBe([]);
});

it('never asks for a paper document in the form or shows it on the card', function (): void {
    $type = resolve(SaveDocumentType::class)->handle(documentForm(['kind' => 'paper', 'in_form' => true, 'show_on_card' => true]));

    expect($type->kind)->toBe(DocumentKind::Paper)
        ->and($type->in_form)->toBeFalse()
        ->and($type->show_on_card)->toBeFalse();
});

it('keeps a template file and shows it when enabled', function (): void {
    $type = resolve(SaveDocumentType::class)->handle(documentForm([
        'template_path' => 'templates/surat-pernyataan.pdf',
        'template_name' => 'Surat Pernyataan.pdf',
        'template_enabled' => true,
        'template_label' => 'Unduh contoh surat',
    ]));

    expect($type->template_path)->toBe('templates/surat-pernyataan.pdf')
        ->and($type->template_enabled)->toBeTrue()
        ->and($type->translated('template_label', 'en'))->toBe('Unduh contoh surat');

    $type = resolve(SaveDocumentType::class)->handle(documentForm(['name' => 'Akta']), $type);

    expect($type->template_path)->toBe('templates/surat-pernyataan.pdf');
});

it('switches a document off and on, and deletes it softly with audit rows', function (): void {
    $type = DocumentType::factory()->create();

    resolve(SetListItemActive::class)->handle($type, false);
    expect($type->refresh()->is_active)->toBeFalse();

    resolve(SetListItemActive::class)->handle($type, true);
    resolve(DeleteListItem::class)->handle($type);

    $events = AuditLog::query()
        ->where('auditable_type', $type->getMorphClass())
        ->where('auditable_id', (string) $type->id)
        ->orderBy('id')
        ->pluck('event')
        ->all();

    expect($events)->toBe([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Updated, AuditEvent::Deleted])
        ->and($type->refresh()->trashed())->toBeTrue()
        ->and(resolve(SaveDocumentType::class)->handle(documentForm(['code' => $type->code]))->exists)->toBeTrue();
});
