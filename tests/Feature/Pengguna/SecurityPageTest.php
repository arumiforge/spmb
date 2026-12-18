<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengguna\Support\TwoFactorRoles;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Settings\Contracts\SchoolSettings;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

it('shows the roles that must use two-step verification, Super Admin always on', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')->get('http://a.test/pengguna/keamanan')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengguna/Keamanan')
            ->where('required', [SchoolRole::SuperAdmin->value])
            ->where('roles.0.value', SchoolRole::SuperAdmin->value)
            ->where('roles.0.locked', true)
            ->where('roles.1.locked', false)
            ->has('roles', count(SchoolRole::cases())));
});

it('saves the chosen roles as role keys, keeps Super Admin and audits the change', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $response = $this->actingAs($owner, 'web')->put('http://a.test/pengguna/keamanan', [
        'required' => [SchoolRole::Bendahara->value, SchoolRole::AdminSekolah->value],
    ])->assertRedirect('/pengguna/keamanan');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(__('Pengguna.security.saved'));

    school('a');
    expect(resolve(SchoolSettings::class)->get(TwoFactorRoles::SETTING))
        ->toBe([SchoolRole::SuperAdmin->value, SchoolRole::AdminSekolah->value, SchoolRole::Bendahara->value])
        ->and(resolve(TwoFactorRoles::class)->required())
        ->toBe([SchoolRole::SuperAdmin, SchoolRole::AdminSekolah, SchoolRole::Bendahara])
        ->and(AuditLog::query()->where('event', 'setting_changed')->exists())->toBeTrue();

    $this->actingAs($owner, 'web')->put('http://a.test/pengguna/keamanan', ['required' => []])->assertRedirect();

    school('a');
    expect(resolve(TwoFactorRoles::class)->required())->toBe([SchoolRole::SuperAdmin]);
});

it('reads the catalogue default written as a role label', function (): void {
    school('a');
    resolve(SchoolSettings::class)->set(TwoFactorRoles::SETTING, ['Super Admin', 'bendahara', 'peran-lama']);

    expect(resolve(TwoFactorRoles::class)->required())->toBe([SchoolRole::SuperAdmin, SchoolRole::Bendahara]);
});

it('refuses an unknown role', function (): void {
    school('a');
    $owner = StaffAccounts::make(SchoolRole::SuperAdmin);

    $this->actingAs($owner, 'web')
        ->putJson('http://a.test/pengguna/keamanan', ['required' => ['kepala-dunia']])
        ->assertJsonValidationErrors(['required.0']);
});

it('refuses the security page without sistem.keamanan', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna/keamanan')->assertForbidden();
    $this->actingAs($admin, 'web')->put('http://a.test/pengguna/keamanan', ['required' => []])->assertForbidden();
});
