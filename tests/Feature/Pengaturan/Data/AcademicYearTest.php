<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Actions\DeleteListItem;
use App\Modules\Pengaturan\Actions\SaveAcademicYear;
use App\Modules\Pengaturan\Actions\SetCurrentAcademicYear;
use App\Modules\Pengaturan\Data\AcademicYearData;
use App\Modules\Pengaturan\Enums\AcademicYearStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

/**
 * Academic years (R8 data layer, D-224): code rules, one current year, delete refusals and audit rows.
 */
beforeEach(function (): void {
    school('a');
});

/** @return array<string, mixed> */
function yearForm(array $overrides = []): array
{
    return [
        'code' => '2031/2032',
        'name' => null,
        'starts_on' => '2031-07-01',
        'ends_on' => '2032-06-30',
        'status' => 'draft',
        ...$overrides,
    ];
}

/** @return array<string, list<string>> */
function yearErrors(array $data, ?AcademicYear $current = null): array
{
    try {
        resolve(SaveAcademicYear::class)->handle($data, $current);
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('creates a year with a default name', function (): void {
    $year = resolve(SaveAcademicYear::class)->handle(yearForm());

    expect($year->exists)->toBeTrue()
        ->and($year->name)->toBe('Tahun Ajaran 2031/2032')
        ->and($year->status)->toBe(AcademicYearStatus::Draft)
        ->and($year->is_current)->toBeFalse()
        ->and($year->startYear())->toBe(2031)
        ->and(AcademicYearData::fromModel($year)->startsOn)->toBe('2031-07-01');
});

it('refuses a badly written code with a friendly message', function (array $override, string $field, string $message): void {
    expect(yearErrors(yearForm($override))[$field][0] ?? null)->toBe($message);
})->with([
    'not a year pair' => [['code' => '2031-2032'], 'code', 'Tulis kode tahun ajaran seperti 2027/2028.'],
    'second year not next' => [['code' => '2031/2033'], 'code', 'Tahun kedua harus satu tahun setelah tahun pertama, misalnya 2027/2028.'],
    'missing code' => [['code' => ''], 'code', 'Isi kode dulu.'],
    'end before start' => [['ends_on' => '2031-06-30'], 'ends_on', 'Tanggal selesai harus setelah tanggal mulai.'],
    'bad date' => [['starts_on' => '01-07-2031'], 'starts_on', 'Tulis tanggal mulai dengan tanggal yang benar.'],
    'unknown status' => [['status' => 'open'], 'status', 'Pilihan status tidak dikenali.'],
]);

it('refuses a code that is already used but accepts the same row again', function (): void {
    $year = resolve(SaveAcademicYear::class)->handle(yearForm());

    expect(yearErrors(yearForm())['code'][0] ?? null)->toBe('Kode ini sudah dipakai. Pakai yang lain.')
        ->and(yearErrors(yearForm(['name' => 'Baru']), $year))->toBe([]);
});

it('keeps at most one current year', function (): void {
    $first = resolve(SaveAcademicYear::class)->handle(yearForm(['is_current' => true]));
    $second = resolve(SaveAcademicYear::class)->handle(yearForm(['code' => '2032/2033', 'starts_on' => null, 'ends_on' => null, 'is_current' => true]));

    expect($first->refresh()->is_current)->toBeFalse()
        ->and($second->refresh()->is_current)->toBeTrue()
        ->and(AcademicYear::current()?->id)->toBe($second->id);

    resolve(SetCurrentAcademicYear::class)->handle($first);

    expect(AcademicYear::query()->where('is_current', true)->pluck('id')->all())->toBe([$first->id]);
});

it('has a database guard against two current years', function (): void {
    AcademicYear::factory()->current()->create();

    expect(fn () => AcademicYear::factory()->current()->create())->toThrow(QueryException::class);
});

it('refuses to delete the current year or a year that has waves', function (): void {
    $current = AcademicYear::factory()->current()->create();
    $used = AcademicYear::factory()->create();
    RegistrationWave::factory()->for($used)->create();

    $errors = function (AcademicYear $year): ?string {
        try {
            resolve(DeleteListItem::class)->handle($year);
        } catch (ValidationException $exception) {
            return $exception->errors()['row'][0] ?? null;
        }

        return null;
    };

    expect($errors($current))->toBe('Tahun ajaran yang sedang berjalan tidak bisa dihapus. Pilih tahun berjalan yang lain dulu.')
        ->and($errors($used))->toBe('Tahun ajaran ini sudah dipakai, jadi tidak bisa dihapus. Arsipkan saja.')
        ->and(AcademicYear::query()->count())->toBe(2);
});

it('writes audit rows on create, update and delete', function (): void {
    $year = resolve(SaveAcademicYear::class)->handle(yearForm());
    resolve(SaveAcademicYear::class)->handle(yearForm(['status' => 'active']), $year);
    resolve(DeleteListItem::class)->handle($year);

    $events = AuditLog::query()
        ->where('auditable_type', $year->getMorphClass())
        ->where('auditable_id', (string) $year->id)
        ->orderBy('id')
        ->pluck('event')
        ->all();

    expect($events)->toBe([AuditEvent::Created, AuditEvent::Updated, AuditEvent::Deleted])
        ->and(AcademicYear::query()->find($year->id))->toBeNull();
});
