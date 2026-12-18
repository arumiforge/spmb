<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\Hash;
use Tests\Support\StaffAccounts;

it('deactivates and reactivates an account, with an audit row each time', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Gita']);
    $token = $target->remember_token;

    $off = $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$target->id.'/nonaktifkan')
        ->assertRedirect('/pengguna/'.$target->id.'/ubah');

    expect(StaffAccounts::flash($off)['success'] ?? null)->toStartWith('Akun Gita sudah dinonaktifkan.');
    school('a');
    $target->refresh();
    expect($target->isActive())->toBeFalse()
        ->and($target->remember_token)->not->toBe($token);

    $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$target->id.'/aktifkan')->assertRedirect();

    school('a');
    expect($target->fresh()?->isActive())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $target->id)->whereNotNull('new_values->deactivated_at')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $target->id)->whereNotNull('old_values->deactivated_at')->exists())->toBeTrue();
});

it('refuses to reactivate an account when the plan has no room', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, attributes: ['deactivated_at' => now()]);
    StaffAccounts::limit(1);

    $response = $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$target->id.'/aktifkan')->assertRedirect();

    expect(StaffAccounts::flash($response)['error'] ?? null)->toBe('Jumlah akun petugas sudah mencapai batas paket sekolah Anda.');
    school('a');
    expect($target->fresh()?->isActive())->toBeFalse();
});

it('makes a new temporary password, shown once, that must be changed', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Hadi']);

    $response = $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$target->id.'/kata-sandi')->assertRedirect();
    $flash = StaffAccounts::flash($response);

    school('a');
    $target->refresh();
    expect($flash['temporaryPassword']['name'] ?? null)->toBe('Hadi')
        ->and(Hash::check((string) ($flash['temporaryPassword']['password'] ?? ''), $target->password))->toBeTrue()
        ->and($target->password_change_required)->toBeTrue()
        ->and(AuditLog::query()->where('auditable_id', (string) $target->id)->where('new_values->password_change_required', true)->exists())->toBeTrue();
});

it('switches off another person\'s two-step verification', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $target = User::factory()->twoFactor()->create();
    $target->assignRole(SchoolRole::Panitia->value);

    $this->actingAs($admin, 'web')->delete('http://a.test/pengguna/'.$target->id.'/verifikasi-dua-langkah')->assertRedirect();

    school('a');
    $target->refresh();
    expect($target->two_factor_secret)->toBeNull()
        ->and($target->two_factor_recovery_codes)->toBeNull()
        ->and($target->two_factor_confirmed_at)->toBeNull()
        ->and(AuditLog::query()->where('auditable_id', (string) $target->id)->whereNotNull('old_values->two_factor_confirmed_at')->exists())->toBeTrue();
});

it('refuses account actions without the permission', function (string $method, string $path, string $permission): void {
    school('a');
    $viewer = StaffAccounts::make(SchoolRole::Pimpinan, permissions: ['pengguna.view', ...($permission === 'pengguna.delete' ? ['pengguna.edit'] : ['pengguna.delete'])]);
    $target = User::factory()->twoFactor()->create();

    $this->actingAs($viewer, 'web')->call($method, 'http://a.test/pengguna/'.$target->id.$path)->assertForbidden();

    school('a');
    expect($target->fresh()?->isActive())->toBeTrue()
        ->and($target->fresh()?->two_factor_secret)->not->toBeNull();
})->with([
    'deactivate' => ['POST', '/nonaktifkan', 'pengguna.delete'],
    'reset password' => ['POST', '/kata-sandi', 'pengguna.edit'],
    'two-step verification' => ['DELETE', '/verifikasi-dua-langkah', 'pengguna.edit'],
]);

it('does not let a person deactivate themselves or reset their own sign-in here', function (string $method, string $path): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $this->actingAs($admin, 'web')->call($method, 'http://a.test/pengguna/'.$admin->id.$path)->assertForbidden();
})->with([
    'deactivate' => ['POST', '/nonaktifkan'],
    'reset password' => ['POST', '/kata-sandi'],
    'two-step verification' => ['DELETE', '/verifikasi-dua-langkah'],
]);

it('keeps a Super Admin account out of reach without pengguna.kelola-admin', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    StaffAccounts::make(SchoolRole::SuperAdmin);
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$owner->id.'/nonaktifkan')->assertForbidden();
    $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$owner->id.'/kata-sandi')->assertForbidden();
    $this->actingAs($admin, 'web')->put('http://a.test/pengguna/'.$owner->id, ['name' => 'X', 'username' => 'xyz'])->assertForbidden();

    school('a');
    expect($owner->fresh()?->isActive())->toBeTrue();
});

it('never deactivates the last active Super Admin', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);
    $other = StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['deactivated_at' => now()]);
    $manager = StaffAccounts::make(SchoolRole::AdminSekolah, permissions: ['pengguna.kelola-admin']);

    $this->actingAs($manager, 'web')->post('http://a.test/pengguna/'.$owner->id.'/nonaktifkan')->assertForbidden();

    $this->actingAs($manager, 'web')
        ->putJson('http://a.test/pengguna/'.$owner->id, ['name' => $owner->name, 'username' => 'pemilik', 'roles' => [SchoolRole::AdminSekolah->value]])
        ->assertOnlyJsonValidationErrors(['roles' => __('Pengguna.policy.lastSuperAdmin')]);

    $this->actingAs($manager, 'web')->post('http://a.test/pengguna/'.$other->id.'/aktifkan')->assertRedirect();
    $this->actingAs($manager, 'web')->post('http://a.test/pengguna/'.$owner->id.'/nonaktifkan')->assertRedirect();

    school('a');
    expect($owner->fresh()?->isActive())->toBeFalse();
});

it('does not find a support user or an unknown id', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $support = User::factory()->support(7)->create();

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna/'.$support->id.'/ubah')->assertNotFound();
    $this->actingAs($admin, 'web')->post('http://a.test/pengguna/'.$support->id.'/nonaktifkan')->assertNotFound();
    $this->actingAs($admin, 'web')->get('http://a.test/pengguna/999999/ubah')->assertNotFound();
});
