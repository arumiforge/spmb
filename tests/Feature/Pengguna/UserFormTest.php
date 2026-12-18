<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newStaffAccount(array $overrides = []): array
{
    return [
        'name' => 'Fajar Panitia',
        'username' => 'Fajar.P ',
        'email' => '',
        'roles' => [SchoolRole::Panitia->value],
        ...$overrides,
    ];
}

it('shows the create form with the roles the person may give', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna/tambah')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengguna/Form')
            ->where('account', null)
            ->where('canSetInterview', true)
            ->where('roleOptions', fn ($options): bool => collect($options)->doesntContain('value', SchoolRole::SuperAdmin->value)));

    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->get('http://a.test/pengguna/tambah')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('roleOptions', fn ($options): bool => collect($options)->contains('value', SchoolRole::SuperAdmin->value)));
});

it('creates an account with a temporary password shown once and a forced change', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->post('http://a.test/pengguna', newStaffAccount(['interview' => 'view']));

    school('a');
    $user = User::query()->where('username', 'fajar.p')->sole();
    $response->assertRedirect('/pengguna/'.$user->id.'/ubah');

    $flash = StaffAccounts::flash($response);
    $password = $flash['temporaryPassword']['password'] ?? null;

    expect($user->email)->toBeNull()
        ->and($user->password_change_required)->toBeTrue()
        ->and($user->hasRole(SchoolRole::Panitia->value))->toBeTrue()
        ->and($user->hasDirectPermission('wawancara.view'))->toBeTrue()
        ->and($user->hasDirectPermission('wawancara.edit'))->toBeFalse()
        ->and($flash['temporaryPassword']['name'] ?? null)->toBe('Fajar Panitia')
        ->and($flash['success'] ?? null)->toBe('Akun Fajar Panitia sudah dibuat.')
        ->and($password)->toBeString()
        ->and(Hash::check((string) $password, $user->password))->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $user->id)->where('event', 'created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $user->id)->where('event', 'updated')->sole()->new_values)
        ->toMatchArray(['roles' => [SchoolRole::Panitia->value], 'interview_access' => 'view']);
});

it('validates the account fields in friendly Indonesian', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['username' => 'ani', 'email' => 'ani@contoh.id']);

    $this->actingAs($admin, 'web')
        ->postJson('http://a.test/pengguna', newStaffAccount(['username' => 'Ani', 'email' => 'ANI@contoh.id', 'roles' => []]))
        ->assertOnlyJsonValidationErrors([
            'username' => 'Nama pengguna ini sudah dipakai. Coba nama lain.',
            'email' => 'Email ini sudah dipakai akun lain.',
            'roles' => 'Pilih minimal satu peran.',
        ]);

    $this->actingAs($admin, 'web')
        ->postJson('http://a.test/pengguna', ['name' => '', 'username' => 'a b', 'email' => 'bukan-email', 'roles' => ['kepala-dunia']])
        ->assertOnlyJsonValidationErrors([
            'name' => 'Isi nama lengkap.',
            'username' => 'Nama pengguna 3 sampai 32 karakter: huruf kecil, angka, titik, garis bawah atau tanda hubung.',
            'email' => 'Periksa lagi penulisan email.',
            'roles.0' => 'Pilih minimal satu peran.',
        ]);

    school('a');
    expect(User::query()->count())->toBe(1);
});

it('refuses a new account when the plan limit is reached, counting active staff only', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    User::factory()->deactivated()->create();
    StaffAccounts::limit(2);

    $this->actingAs($admin, 'web')->post('http://a.test/pengguna', newStaffAccount())->assertRedirect();

    $refused = $this->actingAs($admin, 'web')->from('http://a.test/pengguna/tambah')
        ->post('http://a.test/pengguna', newStaffAccount(['username' => 'gita']))
        ->assertRedirect('http://a.test/pengguna/tambah');

    school('a');
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBe('Jumlah akun petugas sudah mencapai batas paket sekolah Anda.')
        ->and(User::query()->count())->toBe(3);
});

it('refuses create without pengguna.create', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Pimpinan, permissions: ['pengguna.view']);

    $this->actingAs($user, 'web')->get('http://a.test/pengguna/tambah')->assertForbidden();
    $this->actingAs($user, 'web')->post('http://a.test/pengguna', newStaffAccount())->assertForbidden();
});

it('gives the Super Admin role only with pengguna.kelola-admin', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($admin, 'web')
        ->postJson('http://a.test/pengguna', newStaffAccount(['roles' => [SchoolRole::SuperAdmin->value]]))
        ->assertOnlyJsonValidationErrors(['roles' => __('Pengguna.policy.superAdminRole')]);

    $this->actingAs($owner, 'web')
        ->post('http://a.test/pengguna', newStaffAccount(['roles' => [SchoolRole::SuperAdmin->value]]))
        ->assertRedirect();

    school('a');

    expect(User::query()->where('username', 'fajar.p')->sole()->hasRole(SchoolRole::SuperAdmin->value))->toBeTrue();
});

it('sets interview access only with pengguna.edit', function (): void {
    school('a');
    $creator = StaffAccounts::make(SchoolRole::Pimpinan, permissions: ['pengguna.view', 'pengguna.create']);

    $this->actingAs($creator, 'web')->post('http://a.test/pengguna', newStaffAccount(['interview' => 'edit']))->assertRedirect();
    school('a');

    expect(User::query()->where('username', 'fajar.p')->sole()->getDirectPermissions())->toBeEmpty();
});

it('shows the edit form with what the person may do', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, permissions: ['wawancara.view', 'wawancara.edit']);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna/'.$target->id.'/ubah')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengguna/Form')
            ->where('account.id', $target->id)
            ->where('account.roles', [SchoolRole::Panitia->value])
            ->where('account.interview', 'edit')
            ->where('account.abilities.deactivate.allowed', true)
            ->where('account.abilities.disableTwoFactor.allowed', false));
});

it('updates the account, its roles and interview access and audits each change', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, permissions: ['wawancara.view'], attributes: ['username' => 'lama']);

    $this->actingAs($admin, 'web')->put('http://a.test/pengguna/'.$target->id, [
        'name' => 'Nama Baru',
        'username' => 'baru',
        'email' => 'baru@contoh.id',
        'roles' => [SchoolRole::Panitia->value, SchoolRole::PetugasTes->value],
        'interview' => 'none',
    ])->assertRedirect('/pengguna/'.$target->id.'/ubah');

    school('a');
    $target->refresh();

    expect($target->name)->toBe('Nama Baru')
        ->and($target->username)->toBe('baru')
        ->and($target->getRoleNames()->sort()->values()->all())->toBe([SchoolRole::Panitia->value, SchoolRole::PetugasTes->value])
        ->and($target->getDirectPermissions())->toBeEmpty();

    $access = AuditLog::query()->where('auditable_id', (string) $target->id)
        ->whereNotNull('new_values->roles')->latest('id')->firstOrFail();

    expect($access->old_values)->toMatchArray(['roles' => [SchoolRole::Panitia->value], 'interview_access' => 'view'])
        ->and($access->new_values)->toMatchArray(['interview_access' => 'none'])
        ->and(AuditLog::query()->where('auditable_id', (string) $target->id)->where('new_values->name', 'Nama Baru')->exists())->toBeTrue();
});

it('keeps an older account without a username when it has an email', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, attributes: ['email' => 'lama@contoh.id']);

    $this->actingAs($admin, 'web')
        ->putJson('http://a.test/pengguna/'.$target->id, ['name' => 'Lama', 'username' => '', 'email' => ''])
        ->assertOnlyJsonValidationErrors(['username' => __('Pengguna.validation.usernameOrEmail')]);

    $this->actingAs($admin, 'web')
        ->put('http://a.test/pengguna/'.$target->id, ['name' => 'Lama', 'username' => '', 'email' => 'lama@contoh.id'])
        ->assertRedirect('/pengguna/'.$target->id.'/ubah');
});

it('refuses edits without pengguna.edit', function (): void {
    school('a');
    $viewer = StaffAccounts::make(SchoolRole::Pimpinan, permissions: ['pengguna.view']);
    $target = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($viewer, 'web')->get('http://a.test/pengguna/'.$target->id.'/ubah')->assertOk();
    $this->actingAs($viewer, 'web')->put('http://a.test/pengguna/'.$target->id, ['name' => 'X', 'username' => 'xyz'])->assertForbidden();
});

it('does not let a person change their own roles or interview access', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['username' => 'ani']);

    $url = 'http://a.test/pengguna/'.$admin->id;

    $this->actingAs($admin, 'web')
        ->putJson($url, ['name' => 'Ani', 'username' => 'ani', 'roles' => [SchoolRole::AdminSekolah->value, SchoolRole::Bendahara->value]])
        ->assertOnlyJsonValidationErrors(['roles' => __('Pengguna.policy.ownRoles')]);

    $this->actingAs($admin, 'web')
        ->putJson($url, ['name' => 'Ani', 'username' => 'ani', 'interview' => 'edit'])
        ->assertOnlyJsonValidationErrors(['interview' => __('Pengguna.policy.ownInterview')]);

    $this->actingAs($admin, 'web')
        ->put($url, ['name' => 'Ani Baru', 'username' => 'ani', 'roles' => [SchoolRole::AdminSekolah->value]])
        ->assertRedirect('/pengguna/'.$admin->id.'/ubah');

    school('a');
    expect($admin->fresh()?->name)->toBe('Ani Baru');
});
