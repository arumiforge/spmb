<?php

declare(strict_types=1);

use App\Auth\AuthContext;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportSessionEndReason;
use App\Central\Support\SupportSessionMarker;
use App\Models\User;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use Database\Factories\UserFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Fortify;

it('builds school users with every factory state', function (): void {
    school('a');

    $twoFactor = User::factory()->twoFactor()->create();
    $deactivated = User::factory()->deactivated()->create();
    $mustChange = User::factory()->mustChangePassword()->create();
    $plain = User::factory()->create(['username' => 'operator.satu']);

    expect($twoFactor->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($twoFactor->recoveryCodes())->toBe(UserFactory::recoveryCodes())
        ->and(Fortify::currentEncrypter()->decrypt((string) $twoFactor->two_factor_secret))->toBe('JBSWY3DPEHPK3PXP')
        ->and($deactivated->isActive())->toBeFalse()
        ->and($mustChange->password_change_required)->toBeTrue()
        ->and($plain->isActive())->toBeTrue()
        ->and($plain->isSupportUser())->toBeFalse()
        ->and($plain->toArray())->not->toHaveKeys(['password', 'two_factor_secret', 'two_factor_recovery_codes'])
        ->and(User::query()->active()->pluck('id')->all())->not->toContain($deactivated->id);
});

it('keeps the hidden support users out of the staff list', function (): void {
    school('a');
    $staff = User::factory()->create();
    $support = User::factory()->support(7)->create();

    expect($support->isSupportUser())->toBeTrue()
        ->and(User::query()->staff()->pluck('id')->all())->toBe([$staff->id]);
});

it('builds platform admins, support grants and support sessions', function (): void {
    $school = school('a');
    $admin = PlatformUser::factory()->create();
    $grant = SupportGrant::factory()->create();
    $session = SupportSession::factory()->for($grant, 'grant')->pendingHandover('token-rahasia')->create(['platform_user_id' => $admin->id]);

    expect($grant->school_id)->toBe($school->id)
        ->and($grant->role)->toBe(SchoolRole::AdminSekolah)
        ->and($grant->isActive())->toBeTrue()
        ->and(SupportGrant::factory()->expired()->create()->isActive())->toBeFalse()
        ->and($session->school_id)->toBe($school->id)
        ->and($session->handover_token_hash)->toBe(SupportSession::hashToken('token-rahasia'))
        ->and($session->toArray())->not->toHaveKey('handover_token_hash');

    $session->update(['ended_at' => now(), 'end_reason' => SupportSessionEndReason::SignedOut]);

    expect(SupportSession::query()->open()->count())->toBe(0);
});

it('audits a school user as the actor of their changes', function (): void {
    school('a');
    $user = User::factory()->create(['name' => 'Operator A']);
    Auth::guard(AuthContext::SCHOOL_GUARD)->setUser($user);

    $actor = resolve(AuditActorResolver::class)->current();

    expect($actor->type)->toBe(AuditActorType::User)
        ->and($actor->id)->toBe($user->id)
        ->and($actor->name)->toBe('Operator A')
        ->and($actor->supportSessionId)->toBeNull();
});

it('audits a platform admin as a platform user', function (): void {
    $admin = PlatformUser::factory()->create(['name' => 'Admin Platform']);
    AuthContext::usePlatform();
    Auth::guard(AuthContext::PLATFORM_GUARD)->setUser($admin);

    $actor = resolve(AuditActorResolver::class)->current();

    expect($actor->type)->toBe(AuditActorType::PlatformUser)
        ->and($actor->id)->toBe($admin->id)
        ->and($actor->name)->toBe('Admin Platform');

    AuthContext::reset();
});

it('audits the support user as its platform admin with the support session id', function (): void {
    school('a');
    $support = User::factory()->support(42)->create(['name' => 'Tim Dukungan']);

    $request = Request::create('http://a.test/');
    $request->setLaravelSession(resolve('session.store'));
    app()->instance('request', $request);
    SupportSessionMarker::mark($request->session(), '01960000-0000-7000-8000-000000000001');

    Auth::guard(AuthContext::SCHOOL_GUARD)->setUser($support);
    $target = User::factory()->create();
    $target->update(['name' => 'Nama Baru']);

    $log = AuditLog::query()->where('auditable_id', (string) $target->id)->latest('id')->firstOrFail();

    expect($log->actor_type)->toBe(AuditActorType::PlatformUser)
        ->and($log->actor_id)->toBe('42')
        ->and($log->actor_name)->toBe('Tim Dukungan')
        ->and($log->support_session_id)->toBe('01960000-0000-7000-8000-000000000001');

    SupportSessionMarker::forget($request->session());

    expect($support->auditActor()->supportSessionId)->toBeNull();
});

it('never writes passwords or two-step secrets into the audit log', function (): void {
    school('a');
    $user = User::factory()->create();
    $user->update(['password' => 'kata-sandi-baru-123', 'two_factor_secret' => 'rahasia']);

    $log = AuditLog::query()->where('auditable_id', (string) $user->id)->latest('id')->firstOrFail();

    expect(json_encode($log->new_values))->not->toContain('kata-sandi-baru-123')->not->toContain('rahasia');
});
