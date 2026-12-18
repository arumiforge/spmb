<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Central\Schools\Provisioning\RunStatus;
use App\Central\Schools\Provisioning\Steps\DomainsStep;
use App\Central\Schools\Provisioning\SuperAdminInvitation;
use App\Enums\SchoolStatus;
use App\Models\User;
use App\Platform\Audit\Models\CentralAuditLog;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * Provisioning a school from the wizard (queue `sync` in tests): every step runs, the school becomes active, the
 * Super Admin is invited without the password, the starting admin sees the password once, and a failed step can
 * be retried. Each test drops the new school's database afterwards.
 */
beforeEach(function (): void {
    $this->withoutVite();
    Mail::fake();
    $this->actor = PlatformUser::factory()->twoFactor()->create(['name' => 'Ani Platform']);
    $this->databases = resolve(SchoolDatabaseManager::class);
    $this->database = $this->databases->databaseNameFor('contoh-sekolah');
    $this->databases->drop($this->database);
});

afterEach(function (): void {
    School::forgetCurrent();
    $this->databases->drop($this->database);
});

/**
 * @return array<string, mixed>
 */
function provisioningInput(): array
{
    return [
        'name' => 'Contoh Sekolah',
        'slug' => 'contoh-sekolah',
        'preset' => 'umum',
        'domain' => 'Sekolah-Baru.test',
        'extra_domains' => 'www.sekolah-baru.test',
        'admin_name' => 'Admin Contoh',
        'admin_email' => 'Admin@Sekolah-Baru.test',
        'plan_id' => null,
    ];
}

it('provisions a school end to end and invites the Super Admin without the password', function (): void {
    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah', provisioningInput())
        ->assertRedirect('/sekolah/contoh-sekolah');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Sekolah Contoh Sekolah sedang disiapkan. Pantau prosesnya di bawah.');

    $school = School::query()->where('slug', 'contoh-sekolah')->firstOrFail();
    $run = ProvisioningRun::query()->where('school_id', $school->id)->sole();

    expect($school->status)->toBe(SchoolStatus::Active)
        ->and($school->database_name)->toBe($this->database)
        ->and($this->databases->exists($this->database))->toBeTrue()
        ->and($school->domains()->orderBy('host')->pluck('is_primary', 'host')->all())
        ->toBe(['sekolah-baru.test' => true, 'www.sekolah-baru.test' => false])
        ->and($run->status)->toBe(RunStatus::Done)
        ->and($run->started_by)->toBe($this->actor->id)
        ->and($run->steps->pluck('status')->map->value->unique()->all())->toBe(['done'])
        ->and($run->steps->pluck('key')->all())->toBe(['database', 'migrate', 'roles', 'plan', 'preset', 'domains', 'dns', 'super_admin'])
        ->and($run->invited_at)->not->toBeNull()
        ->and($school->subscription?->status)->toBe(SubscriptionStatus::Trial)
        ->and($run->getRawOriginal('temporary_password'))->not->toBeNull()
        ->and($run->getRawOriginal('temporary_password'))->not->toBe($run->temporary_password)
        ->and(CentralAuditLog::query()->where('auditable_id', $school->id)->where('event', 'created')->exists())->toBeTrue();

    $password = (string) $run->temporary_password;
    expect($run->steps->pluck('message')->implode(' '))->not->toContain($password)
        ->and(json_encode($run->toArray()))->not->toContain($password);

    Mail::assertSent(SuperAdminInvitation::class, function (SuperAdminInvitation $mail) use ($password): bool {
        $html = $mail->render();

        return $mail->hasTo('admin@sekolah-baru.test')
            && str_contains($html, '://sekolah-baru.test/masuk')
            && ! str_contains($html, $password);
    });

    $school->execute(function () use ($password): void {
        $admin = User::query()->where('email', 'admin@sekolah-baru.test')->sole();

        expect($admin->hasRole(SchoolRole::SuperAdmin->value))->toBeTrue()
            ->and($admin->password_change_required)->toBeTrue()
            ->and(Hash::check($password, $admin->password))->toBeTrue();
    });

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/contoh-sekolah')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Sekolah/Show')
            ->where('school.status', 'active')
            ->where('run.status', 'done')
            ->where('run.open', false)
            ->where('run.canRevealPassword', true)
            ->where('run.canRetry', false)
            ->has('run.steps', 8)
            ->where('checklist.0.state', 'done')
            ->where('checklist.1.state', 'done')
            ->where('checklist.2.state', 'pending')
            ->where('checklist.2.detail', 'dnsPending')
            ->where('checklist.3.state', 'done')
            ->where('checklist.3.detailArgs.0', 'admin@sekolah-baru.test')
            ->where('abilities.suspend', true)
            ->missing('run.temporaryPassword'));
});

it('reveals the temporary password once, and only to the admin who started the run', function (): void {
    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah', provisioningInput());
    $run = ProvisioningRun::query()->sole();
    $password = (string) $run->temporary_password;

    $other = PlatformUser::factory()->twoFactor()->create();
    $refused = $this->actingAs($other, 'platform')->post('http://localhost/sekolah/contoh-sekolah/provisioning/kata-sandi')
        ->assertRedirect('/sekolah/contoh-sekolah');
    expect(StaffAccounts::flash($refused))->not->toHaveKey('temporaryPassword')
        ->and($run->fresh()?->getRawOriginal('temporary_password'))->not->toBeNull();

    $shown = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/contoh-sekolah/provisioning/kata-sandi')
        ->assertRedirect('/sekolah/contoh-sekolah');
    expect(StaffAccounts::flash($shown)['temporaryPassword'] ?? null)->toBe(['name' => 'Admin Contoh', 'password' => $password])
        ->and($run->fresh()?->getRawOriginal('temporary_password'))->toBeNull()
        ->and($run->fresh()?->password_revealed_at)->not->toBeNull();

    // The browser follows the redirect, which takes the one-time flash.
    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/contoh-sekolah')
        ->assertInertia(fn (Assert $page): Assert => $page->where('run.canRevealPassword', false));

    $again = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/contoh-sekolah/provisioning/kata-sandi');
    expect(StaffAccounts::flash($again))->not->toHaveKey('temporaryPassword')
        ->and(StaffAccounts::flash($again)['error'] ?? null)->toBe('Kata sandi sementara sudah pernah ditampilkan, jadi tidak bisa dilihat lagi.');

});

it('stops at a failed step with a plain message and retries from that step', function (): void {
    $real = app()->build(DomainsStep::class);
    $failing = new class($real) implements ProvisioningStep
    {
        public int $calls = 0;

        public function __construct(private readonly DomainsStep $real) {}

        public function key(): string
        {
            return $this->real->key();
        }

        public function label(): string
        {
            return $this->real->label();
        }

        public function run(School $school, ProvisioningRun $run): string
        {
            if (++$this->calls === 1) {
                throw new ProvisioningFailed('DNS provider did not answer.');
            }

            return $this->real->run($school, $run);
        }
    };
    app()->instance(DomainsStep::class, $failing);

    $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah', provisioningInput())
        ->assertRedirect('/sekolah/contoh-sekolah');

    $school = School::query()->where('slug', 'contoh-sekolah')->firstOrFail();
    $run = ProvisioningRun::query()->sole();
    $steps = $run->steps->keyBy('key');

    expect($school->status)->toBe(SchoolStatus::Provisioning)
        ->and($run->status)->toBe(RunStatus::Failed)
        ->and($run->current_step)->toBe('domains')
        ->and($steps['preset']->status->value)->toBe('done')
        ->and($steps['domains']->status->value)->toBe('failed')
        ->and($steps['domains']->error)->toBe('DNS provider did not answer.')
        ->and($steps['super_admin']->status->value)->toBe('pending');
    Mail::assertNothingSent();

    $this->actingAs($this->actor, 'platform')->get('http://localhost/sekolah/contoh-sekolah')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('run.canRetry', true)
            ->where('run.open', false)
            ->where('checklist.0.state', 'done')
            ->where('abilities.suspend', false));

    $response = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/contoh-sekolah/provisioning/ulangi')
        ->assertRedirect('/sekolah/contoh-sekolah');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe('Penyiapan Contoh Sekolah diulang dari langkah yang gagal.')
        ->and($failing->calls)->toBe(2)
        ->and($school->fresh()?->status)->toBe(SchoolStatus::Active)
        ->and($run->fresh()?->status)->toBe(RunStatus::Done)
        ->and($run->fresh()?->steps->pluck('error')->filter()->all())->toBe([]);
    Mail::assertSent(SuperAdminInvitation::class, 1);

    $refused = $this->actingAs($this->actor, 'platform')->post('http://localhost/sekolah/contoh-sekolah/provisioning/ulangi');
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBe('Penyiapan hanya bisa diulang kalau ada langkah yang gagal.');
});

it('provisions from the console with the same steps and prints the password once', function (): void {
    $this->artisan('spmb:school:create', [
        'slug' => 'contoh-sekolah',
        'name' => 'Contoh Sekolah',
        '--domain' => ['sekolah-baru.test'],
        '--admin-email' => 'admin@sekolah-baru.test',
        '--admin-name' => 'Admin Contoh',
    ])
        ->expectsOutputToContain('super_admin: Super Admin account created')
        ->expectsOutputToContain('School [contoh-sekolah] created')
        ->expectsOutputToContain('Super Admin admin@sekolah-baru.test: temporary password')
        ->assertSuccessful();

    $run = ProvisioningRun::query()->sole();

    expect($run->status)->toBe(RunStatus::Done)
        ->and($run->started_by)->toBeNull()
        ->and($run->getRawOriginal('temporary_password'))->toBeNull()
        ->and($run->password_revealed_at)->not->toBeNull();
    Mail::assertSent(SuperAdminInvitation::class, 1);
});
