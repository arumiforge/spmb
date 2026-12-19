<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * "Kelas" (`/pengaturan/kelas`, `pengaturan.pendaftaran`): class types and their statements, added, changed, ordered,
 * switched off and deleted through the audited actions; rows in use are refused in friendly words.
 */
const CLASSES_URL = 'http://a.test/pengaturan/kelas';
const STATEMENTS_URL = 'http://a.test/pengaturan/kelas/pernyataan';

/**
 * @return array<string, mixed>
 */
function classPageForm(array $overrides = []): array
{
    return [
        'code' => 4,
        'name' => ['id' => 'Unggulan', 'en' => 'Excellence', 'ar' => 'متميز'],
        'description' => ['id' => 'Kelas dengan program tambahan.', 'en' => null, 'ar' => null],
        'is_active' => true,
        ...$overrides,
    ];
}

/**
 * @return array<string, mixed>
 */
function statementPageForm(array $overrides = []): array
{
    return [
        'class_type_id' => null,
        'code' => 'setuju-aturan',
        'text' => ['id' => 'Saya setuju mengikuti aturan sekolah.', 'en' => 'I agree to follow the school rules.', 'ar' => null],
        'is_required' => true,
        'is_active' => true,
        ...$overrides,
    ];
}

it('lists the classes in order with their statement counts and the statements', function (): void {
    school('a');
    $second = ClassType::factory()->create(['code' => 2, 'name' => 'Tahfidz', 'sort_order' => 2]);
    ClassType::factory()->create(['code' => 1, 'name' => 'Reguler', 'sort_order' => 1]);
    ClassStatement::factory()->forClass($second)->create(['code' => 'hafalan', 'sort_order' => 1]);
    ClassStatement::factory()->create(['class_type_id' => null, 'code' => 'umum', 'sort_order' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get(CLASSES_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Pengaturan/Kelas')
            ->where('title', 'Kelas dan pernyataan')
            ->has('classes', 2)
            ->where('classes.0.name', 'Reguler')
            ->where('classes.0.statementsCount', 0)
            ->where('classes.1.name', 'Tahfidz')
            ->where('classes.1.statementsCount', 1)
            ->has('statements', 2)
            ->where('statements', fn ($rows): bool => collect($rows)->pluck('code')->sort()->values()->all() === ['hafalan', 'umum']));
});

it('lets only staff with the registration setting permission in', function (string $method, string $path): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1]);
    $statement = ClassStatement::factory()->forClass($class)->create();
    $url = 'http://a.test/'.strtr($path, ['{class}' => (string) $class->id, '{statement}' => (string) $statement->id]);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->call($method, $url)->assertRedirect('http://a.test/masuk');
    $this->actingAs($panitia, 'web')->call($method, $url)->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->actingAs($owner, 'web')->call($method, $url)->assertStatus($method === 'GET' ? 200 : 302);
})->with([
    'list' => ['GET', 'pengaturan/kelas'],
    'add class' => ['POST', 'pengaturan/kelas'],
    'change class' => ['PUT', 'pengaturan/kelas/{class}'],
    'switch class' => ['PUT', 'pengaturan/kelas/{class}/aktif'],
    'order classes' => ['PUT', 'pengaturan/kelas/urutan'],
    'delete class' => ['DELETE', 'pengaturan/kelas/{class}'],
    'add statement' => ['POST', 'pengaturan/kelas/pernyataan'],
    'change statement' => ['PUT', 'pengaturan/kelas/pernyataan/{statement}'],
    'switch statement' => ['PUT', 'pengaturan/kelas/pernyataan/{statement}/aktif'],
    'order statements' => ['PUT', 'pengaturan/kelas/pernyataan/urutan'],
    'delete statement' => ['DELETE', 'pengaturan/kelas/pernyataan/{statement}'],
]);

it('adds a class with its translations at the end of the list, audited', function (): void {
    school('a');
    ClassType::factory()->create(['code' => 1, 'sort_order' => 5]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post(CLASSES_URL, classPageForm())->assertRedirect('/pengaturan/kelas');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Kelas sudah ditambahkan.');
    school('a');
    $class = ClassType::query()->where('code', 4)->sole();
    expect($class->name)->toBe('Unggulan')
        ->and($class->name_en)->toBe('Excellence')
        ->and($class->name_ar)->toBe('متميز')
        ->and($class->sort_order)->toBe(6)
        ->and(AuditLog::query()->where('auditable_type', $class->getMorphClass())->where('auditable_id', (string) $class->id)->where('event', AuditEvent::Created)->count())->toBe(1);
});

it('shows the class rule messages on the fields', function (): void {
    school('a');
    ClassType::factory()->create(['code' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson(CLASSES_URL, classPageForm(['code' => 1]))
        ->assertJsonValidationErrors('code');
    $this->actingAs($admin, 'web')->postJson(CLASSES_URL, classPageForm(['name' => ['id' => '', 'en' => 'Only English', 'ar' => null]]))
        ->assertJsonValidationErrors('name.id')
        ->assertJsonMissingValidationErrors('name');

    school('a');
    expect(ClassType::query()->count())->toBe(1);
});

it('changes, switches off and deletes a class', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1, 'name' => 'Reguler']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->put(CLASSES_URL.'/'.$class->id, classPageForm(['code' => 1, 'name' => ['id' => 'Reguler Pagi', 'en' => null, 'ar' => null]]))
        ->assertRedirect('/pengaturan/kelas');
    $response = $this->actingAs($admin, 'web')->put(CLASSES_URL.'/'.$class->id.'/aktif', ['active' => false]);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Kelas sudah dinonaktifkan.');

    school('a');
    $class->refresh();
    expect($class->name)->toBe('Reguler Pagi')
        ->and($class->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('auditable_type', $class->getMorphClass())->where('event', AuditEvent::Updated)->count())->toBe(2);

    $response = $this->actingAs($admin, 'web')->delete(CLASSES_URL.'/'.$class->id)->assertRedirect('/pengaturan/kelas');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Kelas sudah dihapus.');
    school('a');
    expect(ClassType::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('auditable_type', $class->getMorphClass())->where('event', AuditEvent::Deleted)->count())->toBe(1);
});

it('saves an optional class quota, audited, and clears it again (D-255)', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1, 'name' => 'Reguler']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $form = classPageForm(['code' => 1, 'name' => ['id' => 'Reguler', 'en' => null, 'ar' => null]]);

    $this->actingAs($admin, 'web')->postJson(CLASSES_URL, classPageForm(['quota' => 0]))
        ->assertJsonValidationErrors(['quota' => 'Kuota kelas harus angka bulat, paling sedikit 1. Kosongkan kalau tanpa batas.']);
    $this->actingAs($admin, 'web')->put(CLASSES_URL.'/'.$class->id, [...$form, 'quota' => '30'])->assertRedirect('/pengaturan/kelas');

    school('a');
    expect($class->refresh()->quota)->toBe(30)
        ->and(AuditLog::query()->where('auditable_type', $class->getMorphClass())->where('auditable_id', (string) $class->id)->where('event', AuditEvent::Updated)->sole()->new_values)
        ->toMatchArray(['quota' => 30]);

    $this->actingAs($admin, 'web')->get(CLASSES_URL)
        ->assertInertia(fn (Assert $page): Assert => $page->where('classes.0.quota', 30));

    $this->actingAs($admin, 'web')->put(CLASSES_URL.'/'.$class->id, [...$form, 'quota' => ''])->assertRedirect('/pengaturan/kelas');
    school('a');
    expect($class->refresh()->quota)->toBeNull();
});

it('refuses to delete a class that still has statements', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1]);
    ClassStatement::factory()->forClass($class)->create();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->delete(CLASSES_URL.'/'.$class->id)->assertRedirect('/pengaturan/kelas');

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Kelas ini sudah dipakai, jadi tidak bisa dihapus. Nonaktifkan saja.');
    school('a');
    expect(ClassType::query()->count())->toBe(1);
});

it('saves a new class order and refuses a stale one', function (): void {
    school('a');
    $first = ClassType::factory()->create(['code' => 1, 'sort_order' => 1]);
    $second = ClassType::factory()->create(['code' => 2, 'sort_order' => 2]);
    $third = ClassType::factory()->create(['code' => 3, 'sort_order' => 3]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put(CLASSES_URL.'/urutan', ['ids' => [$third->id, $first->id, $second->id]])
        ->assertRedirect('/pengaturan/kelas');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Urutan sudah disimpan.');

    school('a');
    expect(ClassType::query()->ordered()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id])
        ->and(AuditLog::query()->where('auditable_type', $first->getMorphClass())->where('event', AuditEvent::Updated)->count())->toBe(3);

    $response = $this->actingAs($admin, 'web')->put(CLASSES_URL.'/urutan', ['ids' => [$first->id, $second->id, 999999]]);
    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Daftarnya baru saja berubah. Muat ulang halaman, lalu atur urutannya lagi.');
    school('a');
    expect(ClassType::query()->ordered()->pluck('id')->all())->toBe([$third->id, $first->id, $second->id]);
});

it('adds, changes, hides and deletes a statement, raising the version when the text changes', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post(STATEMENTS_URL, statementPageForm(['class_type_id' => $class->id]))
        ->assertRedirect('/pengaturan/kelas');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Pernyataan sudah ditambahkan.');

    school('a');
    $statement = ClassStatement::query()->sole();
    expect($statement->class_type_id)->toBe($class->id)
        ->and($statement->text_en)->toBe('I agree to follow the school rules.')
        ->and($statement->version)->toBe(1)
        ->and($statement->sort_order)->toBe(1);

    $this->actingAs($admin, 'web')->put(STATEMENTS_URL.'/'.$statement->id, statementPageForm([
        'class_type_id' => $class->id,
        'text' => ['id' => 'Saya setuju mengikuti seluruh aturan sekolah.', 'en' => null, 'ar' => null],
        'is_required' => false,
    ]))->assertRedirect('/pengaturan/kelas');
    $this->actingAs($admin, 'web')->put(STATEMENTS_URL.'/'.$statement->id, statementPageForm([
        'class_type_id' => $class->id,
        'text' => ['id' => 'Saya setuju mengikuti seluruh aturan sekolah.', 'en' => null, 'ar' => null],
        'is_required' => true,
    ]))->assertRedirect('/pengaturan/kelas');
    $response = $this->actingAs($admin, 'web')->put(STATEMENTS_URL.'/'.$statement->id.'/aktif', ['active' => false]);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Pernyataan sudah disembunyikan.');

    school('a');
    $statement->refresh();
    expect($statement->version)->toBe(2)
        ->and($statement->is_required)->toBeTrue()
        ->and($statement->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('auditable_type', $statement->getMorphClass())->where('auditable_id', (string) $statement->id)->count())->toBe(4);

    $this->actingAs($admin, 'web')->delete(STATEMENTS_URL.'/'.$statement->id)->assertRedirect('/pengaturan/kelas');
    school('a');
    expect(ClassStatement::query()->count())->toBe(0);
});

it('keeps statement codes unique within one class', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1]);
    ClassStatement::factory()->create(['class_type_id' => null, 'code' => 'setuju-aturan']);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->postJson(STATEMENTS_URL, statementPageForm())
        ->assertJsonValidationErrors(['code' => 'Kode ini sudah dipakai pernyataan lain di kelas yang sama.']);
    $this->actingAs($admin, 'web')->postJson(STATEMENTS_URL, statementPageForm(['code' => 'Bukan Kode']))
        ->assertJsonValidationErrors('code');
    $this->actingAs($admin, 'web')->postJson(STATEMENTS_URL, statementPageForm(['code' => 'baru', 'text' => ['id' => '', 'en' => null, 'ar' => null]]))
        ->assertJsonValidationErrors('text.id');
    $this->actingAs($admin, 'web')->post(STATEMENTS_URL, statementPageForm(['class_type_id' => $class->id]))
        ->assertRedirect('/pengaturan/kelas');

    school('a');
    expect(ClassStatement::query()->count())->toBe(2);
});

it('orders the statements of one group only', function (): void {
    school('a');
    $class = ClassType::factory()->create(['code' => 1]);
    $first = ClassStatement::factory()->forClass($class)->create(['sort_order' => 1]);
    $second = ClassStatement::factory()->forClass($class)->create(['sort_order' => 2]);
    $general = ClassStatement::factory()->create(['class_type_id' => null, 'sort_order' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put(STATEMENTS_URL.'/urutan', ['class_type_id' => $class->id, 'ids' => [$second->id, $first->id]]);
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Urutan sudah disimpan.');

    $response = $this->actingAs($admin, 'web')->put(STATEMENTS_URL.'/urutan', ['class_type_id' => null, 'ids' => [$general->id, $first->id]]);
    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Daftarnya baru saja berubah. Muat ulang halaman, lalu atur urutannya lagi.');

    school('a');
    expect($second->refresh()->sort_order)->toBe(1)
        ->and($first->refresh()->sort_order)->toBe(2)
        ->and($general->refresh()->sort_order)->toBe(1);
});
