<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Admins\AdminPolicy;
use App\Central\Admins\PlatformAdmins;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * Platform Admin management (`/admin-platform` on the central hosts): list, add, change, deactivate and reactivate,
 * new temporary password and switching off another admin's two-step verification. Every change leaves a central
 * audit row; an admin never acts on their own security here and the last active admin always stays.
 */
beforeEach(function (): void {
    $this->withoutVite();
    $this->actor = PlatformUser::factory()->twoFactor()->create(['name' => 'Ani Platform', 'email' => 'ani@contoh.id']);
});

/**
 * @return list<CentralAuditLog>
 */
function adminAudit(PlatformUser $admin, string $event = 'updated'): array
{
    return CentralAuditLog::query()
        ->where('auditable_type', $admin->getMorphClass())
        ->where('auditable_id', (string) $admin->id)
        ->where('event', $event)
        ->orderBy('id')
        ->get()
        ->all();
}

it('lists admins with status, two-step verification, passkeys and last sign-in', function (): void {
    PlatformUser::factory()->create(['name' => 'Budi Platform', 'email' => 'budi@contoh.id']);
    PlatformUser::factory()->deactivated()->create(['name' => 'Citra Platform', 'email' => 'citra@contoh.id']);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/AdminPlatform/Index')
            ->where('title', 'Admin platform')
            ->has('admins.data', 3)
            ->where('admins.data.0.name', 'Ani Platform')
            ->where('admins.data.0.isSelf', true)
            ->where('admins.data.0.twoFactor', true)
            ->where('admins.data.0.passkeys', 0)
            ->where('admins.data.1.twoFactor', false)
            ->where('admins.data.2.active', false)
            ->missing('admins.data.0.password')
            ->missing('admins.data.0.two_factor_secret'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform?filter[status]=nonaktif')
        ->assertInertia(fn (Assert $page): Assert => $page->has('admins.data', 1)->where('admins.data.0.name', 'Citra Platform'));

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform?q=BUDI')
        ->assertInertia(fn (Assert $page): Assert => $page->has('admins.data', 1)->where('admins.data.0.email', 'budi@contoh.id'));
});

it('shows the platform menu to a Platform Admin', function (): void {
    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('menu', 1)
            ->where('menu.0.items', fn ($items): bool => collect($items)->pluck('url')->map(
                static fn (string $url): string => (string) parse_url($url, PHP_URL_PATH) ?: '/',
            )->all() === ['/', '/sekolah', '/paket', '/langganan', '/pembayaran', '/kondisi-server', '/horizon', '/pengaturan-platform', '/koneksi-ai', '/admin-platform', '/akses-dukungan', '/referensi'])
            ->where('menu.0.items.9.active', true)
            ->where('menu.0.items.0.active', false));
});

it('adds an admin with a one-time temporary password who must change it and set up two-step verification', function (): void {
    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform/tambah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Platform/AdminPlatform/Form')->where('account', null));

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/admin-platform', [
        'name' => '  Dewi Platform ',
        'email' => 'Dewi@Contoh.ID',
    ]);

    $admin = PlatformUser::query()->where('email', 'dewi@contoh.id')->sole();
    $response->assertRedirect('/admin-platform/'.$admin->id.'/ubah');

    $flash = StaffAccounts::flash($response);
    /** @var array{name: string, password: string} $temporary */
    $temporary = $flash['temporaryPassword'];

    expect($admin->name)->toBe('Dewi Platform')
        ->and($admin->password_change_required)->toBeTrue()
        ->and($admin->two_factor_secret)->toBeNull()
        ->and($admin->isActive())->toBeTrue()
        ->and($temporary['name'])->toBe('Dewi Platform')
        ->and(Hash::check($temporary['password'], (string) $admin->password))->toBeTrue()
        ->and($flash['success'] ?? null)->toBe('Akun admin Dewi Platform sudah dibuat.');

    $audit = adminAudit($admin, 'created');
    expect($audit)->toHaveCount(1)
        ->and($audit[0]->actor_type)->toBe(AuditActorType::PlatformUser)
        ->and((string) $audit[0]->actor_id)->toBe((string) $this->actor->id)
        ->and(json_encode($audit[0]->new_values))->not->toContain($temporary['password']);

    // First sign-in: the new admin must change the password first.
    $this->actingAs($admin, 'platform')->get('http://localhost/admin-platform')->assertRedirect();
});

it('refuses a duplicate or malformed email', function (): void {
    PlatformUser::factory()->create(['email' => 'budi@contoh.id']);

    $this->actingAs($this->actor, 'platform')
        ->from('http://localhost/admin-platform/tambah')
        ->post('http://localhost/admin-platform', ['name' => 'Budi Dua', 'email' => 'BUDI@contoh.id'])
        ->assertSessionHasErrors(['email' => 'Email ini sudah dipakai admin lain.']);

    $this->actingAs($this->actor, 'platform')
        ->post('http://localhost/admin-platform', ['name' => '', 'email' => 'bukan-email'])
        ->assertSessionHasErrors(['name' => 'Isi nama lengkap.', 'email' => 'Periksa lagi penulisan email.']);

    expect(PlatformUser::query()->count())->toBe(2);
});

it('changes name and email of an admin, with an audit row', function (): void {
    $budi = PlatformUser::factory()->twoFactor()->create(['name' => 'Budi', 'email' => 'budi@contoh.id']);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform/'.$budi->id.'/ubah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('account.id', $budi->id)
            ->where('account.abilities.deactivate.allowed', true)
            ->where('account.abilities.activate.allowed', false)
            ->where('account.abilities.resetPassword.allowed', true)
            ->where('account.abilities.disableTwoFactor.allowed', true));

    $this->actingAs($this->actor, 'platform')->put('http://localhost/admin-platform/'.$budi->id, [
        'name' => 'Budi Santoso',
        'email' => 'budi@contoh.id',
    ])->assertRedirect('/admin-platform/'.$budi->id.'/ubah');

    expect($budi->fresh()?->name)->toBe('Budi Santoso')
        ->and(adminAudit($budi))->toHaveCount(1)
        ->and(adminAudit($budi)[0]->new_values)->toMatchArray(['name' => 'Budi Santoso']);
});

it('deactivates and reactivates another admin, ending their sessions, with audit rows', function (): void {
    $budi = PlatformUser::factory()->twoFactor()->create(['name' => 'Budi']);
    $token = $budi->remember_token;

    $off = $this->actingAs($this->actor, 'platform')->post('http://localhost/admin-platform/'.$budi->id.'/nonaktifkan')
        ->assertRedirect('/admin-platform/'.$budi->id.'/ubah');

    expect(StaffAccounts::flash($off)['success'] ?? null)->toStartWith('Akun Budi sudah dinonaktifkan.');
    $budi->refresh();
    expect($budi->isActive())->toBeFalse()
        ->and($budi->remember_token)->not->toBe($token);

    // Budi's open session ends at the next request.
    $this->actingAs($budi, 'platform')->get('http://localhost/admin-platform')->assertRedirect();
    expect(auth('platform')->check())->toBeFalse();

    $this->actingAs($this->actor, 'platform')->post('http://localhost/admin-platform/'.$budi->id.'/aktifkan')
        ->assertRedirect('/admin-platform/'.$budi->id.'/ubah');

    expect($budi->fresh()?->isActive())->toBeTrue()
        ->and(collect(adminAudit($budi))->filter(fn (CentralAuditLog $log): bool => array_key_exists('deactivated_at', (array) $log->new_values)))->toHaveCount(2);
});

it('makes a new temporary password for another admin', function (): void {
    $budi = PlatformUser::factory()->twoFactor()->create(['name' => 'Budi']);
    $token = $budi->remember_token;

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/admin-platform/'.$budi->id.'/kata-sandi')
        ->assertRedirect('/admin-platform/'.$budi->id.'/ubah');

    /** @var array{name: string, password: string} $temporary */
    $temporary = StaffAccounts::flash($response)['temporaryPassword'];
    $budi->refresh();

    expect(Hash::check($temporary['password'], (string) $budi->password))->toBeTrue()
        ->and($budi->password_change_required)->toBeTrue()
        ->and($budi->remember_token)->not->toBe($token)
        ->and(adminAudit($budi))->toHaveCount(1)
        ->and(json_encode(adminAudit($budi)[0]->new_values))->not->toContain($temporary['password']);
});

it('switches off two-step verification of another admin, who must set it up again', function (): void {
    $budi = PlatformUser::factory()->twoFactor()->create(['name' => 'Budi']);

    $this->actingAs($this->actor, 'platform')->delete('http://localhost/admin-platform/'.$budi->id.'/verifikasi-dua-langkah')
        ->assertRedirect('/admin-platform/'.$budi->id.'/ubah');

    $budi->refresh();
    expect($budi->two_factor_secret)->toBeNull()
        ->and($budi->two_factor_confirmed_at)->toBeNull()
        ->and(adminAudit($budi))->toHaveCount(1);

    $this->actingAs($budi, 'platform')->get('http://localhost/admin-platform')->assertRedirect('/atur-verifikasi');
});

it('refuses every action an admin may not take, without changing anything', function (): void {
    $inactive = PlatformUser::factory()->twoFactor()->deactivated()->create();
    $noTwoFactor = PlatformUser::factory()->create();
    $self = $this->actor->id;

    $refusals = [
        ['post', $self.'/nonaktifkan'],
        ['post', $self.'/kata-sandi'],
        ['delete', $self.'/verifikasi-dua-langkah'],
        ['post', $self.'/aktifkan'],
        ['post', $inactive->id.'/nonaktifkan'],
        ['delete', $noTwoFactor->id.'/verifikasi-dua-langkah'],
    ];

    foreach ($refusals as [$method, $path]) {
        $this->actingAs($this->actor, 'platform')->{$method}('http://localhost/admin-platform/'.$path)->assertForbidden();
    }

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform/'.$self.'/ubah')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('account.abilities.deactivate.reason', 'Anda tidak bisa menonaktifkan akun Anda sendiri.')
            ->where('account.abilities.resetPassword.allowed', false)
            ->where('account.abilities.disableTwoFactor.allowed', false));

    expect($this->actor->fresh()?->isActive())->toBeTrue()
        ->and($this->actor->fresh()?->two_factor_secret)->not->toBeNull()
        ->and(CentralAuditLog::query()->where('event', 'updated')->count())->toBe(0);

    $this->actingAs($this->actor, 'platform')->get('http://localhost/admin-platform/999999/ubah')->assertNotFound();
});

it('never deactivates the last active admin', function (): void {
    $budi = PlatformUser::factory()->twoFactor()->create();

    // Policy: an admin who is the only active one.
    $budi->forceFill(['deactivated_at' => now()])->save();
    expect(AdminPolicy::isLastActive($this->actor))->toBeTrue()
        ->and(Gate::forUser($budi->fresh())->allows('deactivate', $this->actor))->toBeFalse();

    // Action: even when two requests race, the last active admin stays.
    $budi->forceFill(['deactivated_at' => null])->save();
    $admins = resolve(PlatformAdmins::class);
    expect($admins->deactivate($budi, $this->actor))->toBeTrue()
        ->and($admins->deactivate($this->actor, $budi->fresh() ?? $budi))->toBeFalse()
        ->and($this->actor->fresh()?->isActive())->toBeTrue()
        ->and(PlatformUser::query()->active()->count())->toBe(1);
});

it('is served only on central hosts and only to Platform Admins', function (): void {
    $this->getJson('http://localhost/admin-platform')->assertUnauthorized();

    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();
    $this->actingAs($staff, 'web')->getJson('http://localhost/admin-platform')->assertUnauthorized();
    $this->actingAs($staff, 'web')->getJson('http://a.test/admin-platform')->assertNotFound();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($this->actor, 'platform')->get('http://'.$key.'.test/admin-platform')->assertNotFound();
        $this->actingAs($this->actor, 'platform')->post('http://'.$key.'.test/admin-platform', ['name' => 'X', 'email' => 'x@contoh.id'])->assertNotFound();
    }

    expect(PlatformUser::query()->count())->toBe(1);
});
