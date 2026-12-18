<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

it('lists the staff with roles, status, two-step verification and last sign-in', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['name' => 'Ani Admin', 'username' => 'ani']);
    StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Budi Panitia', 'username' => 'budi', 'last_login_at' => now()]);
    User::factory()->twoFactor()->deactivated()->create(['name' => 'Citra Lama', 'username' => 'citra']);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pengguna/Index')
            ->where('users.meta.total', 3)
            ->where('users.data.0.name', 'Ani Admin')
            ->where('users.data.0.isSelf', true)
            ->where('users.data.1.name', 'Budi Panitia')
            ->where('users.data.1.roles', [SchoolRole::Panitia->label()])
            ->where('users.data.1.active', true)
            ->where('users.data.1.lastLoginAt', fn (?string $value): bool => $value !== null)
            ->where('users.data.2.name', 'Citra Lama')
            ->where('users.data.2.active', false)
            ->where('users.data.2.twoFactor', true)
            ->where('canCreate', true)
            ->where('canManageSecurity', false)
            ->has('roleOptions', count(SchoolRole::cases())));
});

it('never lists or counts a support user', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    User::factory()->support(7)->create(['name' => 'Tim Dukungan']);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna?q=dukungan')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('users.meta.total', 0));

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('users.meta.total', 1));
});

it('searches by name, username and email and filters by role and status', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['name' => 'Ani', 'username' => 'ani', 'email' => 'ani@sekolah.test']);
    StaffAccounts::make(SchoolRole::Bendahara, attributes: ['name' => 'Dewi', 'username' => 'kas.dewi', 'email' => 'dewi@contoh.id']);
    StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Eko', 'username' => 'eko', 'email' => 'eko@sekolah.test', 'deactivated_at' => now()]);

    $names = function (string $query) use ($admin): array {
        /** @var list<array{name: string}> $rows */
        $rows = $this->actingAs($admin, 'web')->get('http://a.test/pengguna'.$query)->assertOk()->inertiaProps('users.data');

        return array_column($rows, 'name');
    };

    expect($names('?q=KAS'))->toBe(['Dewi'])
        ->and($names('?q=contoh.id'))->toBe(['Dewi'])
        ->and($names('?filter[peran]=panitia'))->toBe(['Eko'])
        ->and($names('?filter[status]=nonaktif'))->toBe(['Eko'])
        ->and($names('?filter[status]=aktif'))->toBe(['Ani', 'Dewi'])
        ->and($names('?sort=-name'))->toBe(['Eko', 'Dewi', 'Ani']);
});

it('tells the page when the plan has no room for another staff account', function (): void {
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    StaffAccounts::limit(1);

    $this->actingAs($admin, 'web')->get('http://a.test/pengguna')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('limitReached', true));
});

it('refuses the list without pengguna.view', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($user, 'web')->get('http://a.test/pengguna')->assertForbidden();
});

it('refuses a guest', function (): void {
    school('a');

    $this->getJson('http://a.test/pengguna')->assertUnauthorized();
});
