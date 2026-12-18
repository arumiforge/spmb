<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveClassStatement;
use App\Modules\Pengaturan\Actions\SaveClassType;
use App\Modules\Pengaturan\Actions\SetListItemActive;
use App\Modules\Pengaturan\Data\ClassStatementData;
use App\Modules\Pengaturan\Data\ClassTypeData;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Validation\ValidationException;

/**
 * Class types and class statements (R8 data layer, D-115, D-116, D-224): rules, translations, statement versions,
 * delete refusals, switching off and audit rows.
 */
beforeEach(function (): void {
    school('a');
});

/**
 * @param  callable(): mixed  $action
 * @return array<string, list<string>>
 */
function pengaturanErrors(callable $action): array
{
    try {
        $action();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('creates a class with translations and falls back to Indonesian', function (): void {
    $class = resolve(SaveClassType::class)->handle([
        'code' => 3,
        'name' => ' Kelas Contoh ',
        'name_en' => 'Sample class',
        'name_ar' => '',
        'description' => 'Keterangan singkat.',
    ]);

    expect($class->name)->toBe('Kelas Contoh')
        ->and($class->name_ar)->toBeNull()
        ->and($class->translated('name', 'en'))->toBe('Sample class')
        ->and($class->translated('name', 'ar'))->toBe('Kelas Contoh')
        ->and($class->translated('name', 'id'))->toBe('Kelas Contoh')
        ->and($class->is_active)->toBeTrue()
        ->and(ClassTypeData::fromModel($class)->nameEn)->toBe('Sample class');
});

it('refuses a bad class code', function (mixed $code, string $message): void {
    $errors = pengaturanErrors(fn () => resolve(SaveClassType::class)->handle(['code' => $code, 'name' => 'Kelas']));

    expect($errors['code'][0] ?? null)->toBe($message);
})->with([
    'two digits' => [10, 'Kode kelas berupa satu angka, 0 sampai 9.'],
    'negative' => [-1, 'Kode kelas berupa satu angka, 0 sampai 9.'],
    'text' => ['A', 'Kode kelas berupa satu angka, 0 sampai 9.'],
    'missing' => [null, 'Isi kode dulu.'],
]);

it('refuses a class code in use and allows it again after the class is deleted', function (): void {
    $class = ClassType::factory()->create(['code' => 4]);

    expect(pengaturanErrors(fn () => resolve(SaveClassType::class)->handle(['code' => 4, 'name' => 'Lain']))['code'][0] ?? null)
        ->toBe('Kode ini sudah dipakai. Pakai yang lain.');

    resolve(DeleteListItem::class)->handle($class);

    expect(resolve(SaveClassType::class)->handle(['code' => 4, 'name' => 'Lain'])->exists)->toBeTrue()
        ->and(ClassType::withTrashed()->count())->toBe(2);
});

it('bumps the statement version only when the text changes', function (): void {
    $class = ClassType::factory()->create();
    $save = resolve(SaveClassStatement::class);
    $statement = $save->handle(['class_type_id' => $class->id, 'code' => 'aturan_asrama', 'text' => 'Saya bersedia tinggal di asrama.']);

    expect($statement->version)->toBe(1);

    $statement = $save->handle(['class_type_id' => $class->id, 'code' => 'aturan_asrama', 'text' => 'Saya bersedia tinggal di asrama.', 'is_required' => false], $statement);
    expect($statement->version)->toBe(1)->and($statement->is_required)->toBeFalse();

    $statement = $save->handle(['class_type_id' => $class->id, 'code' => 'aturan_asrama', 'text' => 'Saya bersedia tinggal di asrama selama tiga tahun.'], $statement);
    expect($statement->version)->toBe(2)
        ->and(ClassStatementData::fromModel($statement)->version)->toBe(2);
});

it('keeps statement codes unique per class, including statements for every class', function (): void {
    $class = ClassType::factory()->create();
    $save = resolve(SaveClassStatement::class);
    $save->handle(['class_type_id' => null, 'code' => 'umum', 'text' => 'Pernyataan umum.']);
    $save->handle(['class_type_id' => $class->id, 'code' => 'umum', 'text' => 'Pernyataan kelas.']);

    $again = fn (?int $classId): array => pengaturanErrors(fn () => $save->handle(['class_type_id' => $classId, 'code' => 'umum', 'text' => 'Lagi.']));

    expect($again(null)['code'][0] ?? null)->toBe('Kode ini sudah dipakai pernyataan lain di kelas yang sama.')
        ->and($again($class->id)['code'][0] ?? null)->toBe('Kode ini sudah dipakai pernyataan lain di kelas yang sama.')
        ->and(pengaturanErrors(fn () => $save->handle(['code' => 'Bukan Kode', 'text' => 'x']))['code'][0] ?? null)
        ->toBe('Kode hanya boleh berisi huruf kecil, angka, garis bawah (_) dan tanda minus (-).');
});

it('refuses a statement for a deleted class', function (): void {
    $class = ClassType::factory()->create();
    $class->delete();

    $errors = pengaturanErrors(fn () => resolve(SaveClassStatement::class)->handle(['class_type_id' => $class->id, 'code' => 'a', 'text' => 'x']));

    expect($errors['class_type_id'][0] ?? null)->toBe('Kelas yang dipilih tidak ditemukan.');
});

it('refuses to delete a class that still has statements but lets staff switch it off', function (): void {
    $class = ClassType::factory()->create();
    ClassStatement::factory()->forClass($class)->create();

    expect(pengaturanErrors(fn () => resolve(DeleteListItem::class)->handle($class))['row'][0] ?? null)
        ->toBe('Kelas ini sudah dipakai, jadi tidak bisa dihapus. Nonaktifkan saja.')
        ->and(ClassType::query()->whereKey($class->id)->exists())->toBeTrue();

    resolve(SetListItemActive::class)->handle($class, false);

    expect($class->refresh()->is_active)->toBeFalse()
        ->and(ClassType::query()->active()->count())->toBe(0);
});

it('writes audit rows for statements on create, update and delete', function (): void {
    $statement = resolve(SaveClassStatement::class)->handle(['code' => 'umum', 'text' => 'Pernyataan umum.']);
    resolve(SaveClassStatement::class)->handle(['code' => 'umum', 'text' => 'Pernyataan baru.'], $statement);
    resolve(DeleteListItem::class)->handle($statement);

    $events = AuditLog::query()
        ->where('auditable_type', $statement->getMorphClass())
        ->where('auditable_id', (string) $statement->id)
        ->orderBy('id')
        ->pluck('event')
        ->all();

    expect($events)->toBe([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Deleted])
        ->and($statement->refresh()->trashed())->toBeTrue();
});
