<?php

declare(strict_types=1);

use App\Auth\AuthContext;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Central\Support\Http\EnsureSupportSession;
use App\Central\Support\Http\SupportRedirects;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportAccess;
use App\Central\Support\SupportHandover;
use App\Central\Support\SupportSessionEndReason;
use App\Central\Support\SupportSessionMarker;
use App\Models\User;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\AuthProbeRoutes;
use Tests\Support\SupportFixtures;

/**
 * Support access never crosses schools and gives a Platform Admin nothing without an active grant (D-209, rewrite
 * plan §9.3). Sessions use the Valkey driver (per school, like production); the session cookie is replayed on purpose.
 */
beforeEach(function (): void {
    config(['session.driver' => 'redis']);
    AuthProbeRoutes::register();

    Route::middleware('web')->group(static function (): void {
        Route::post('/_test/support/logout', static function (): JsonResponse {
            Auth::guard()->logout();

            return response()->json(['ok' => true]);
        });
        Route::post('/_test/support/rename', static function (): JsonResponse {
            $user = Auth::user();
            abort_unless($user instanceof User, 401);
            $user->forceFill(['name' => $user->name.' *'])->save();

            return response()->json(['ok' => true]);
        });
    });
    Route::getRoutes()->refreshNameLookups();
});

function supportWhoami(string $host): TestResponse
{
    resolve('auth')->forgetGuards();

    return test()->get('http://'.$host.AuthProbeRoutes::WHOAMI);
}

/**
 * A signed hand-over URL for `$token` on `$host`, signed with the app key (as the platform would).
 */
function signedHandoverUrl(string $host, string $token, int $seconds = 60): string
{
    URL::forceRootUrl('http://'.$host);

    try {
        return URL::temporarySignedRoute(SupportHandover::ROUTE, now()->addSeconds($seconds), ['token' => $token]);
    } finally {
        URL::forceRootUrl(null);
    }
}

it('hands a Platform Admin over into the school with an active grant, as the hidden support user', function (): void {
    $grant = SupportFixtures::grant('a', SchoolRole::Panitia);
    $platformAdmin = SupportFixtures::platformAdmin('Rina Platform');

    $url = SupportFixtures::handoverUrl($grant, $platformAdmin);

    expect($url)->toStartWith('http://a.test/dukungan/masuk/')->toContain('signature=')
        ->and(SupportSession::query()->first()?->handover_token_hash)->toHaveLength(64);

    SupportFixtures::enter($url)->assertRedirect(SupportRedirects::afterSignIn());

    $session = SupportSession::query()->firstOrFail();
    $user = school('a')->execute(static fn (): User => User::query()->where('support_platform_user_id', $platformAdmin->id)->firstOrFail());
    School::forgetCurrent();

    expect($session->isOpen())->toBeTrue()
        ->and($session->handover_token_hash)->toBeNull()
        ->and($user->name)->toBe('Tim Dukungan (Rina Platform)')
        ->and(school('a')->execute(static fn (): array => $user->getRoleNames()->all()))->toBe(['panitia'])
        ->and(school('a')->execute(static fn (): int => User::query()->staff()->count()))->toBe(1)
        ->and(CentralAuditLog::query()->where('auditable_id', $session->id)->where('school_id', school('a')->id)->count())->toBe(2);
    School::forgetCurrent();

    supportWhoami('a.test')->assertOk()->assertJsonPath('id', $user->id)->assertJsonPath('guard', AuthContext::SCHOOL_GUARD);
});

it('attributes changes of a support user to the Platform Admin and the support session', function (): void {
    $grant = SupportFixtures::grant('a');
    $platformAdmin = SupportFixtures::platformAdmin('Rina Platform');
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, $platformAdmin))->assertRedirect(SupportRedirects::afterSignIn());
    $session = SupportSession::query()->firstOrFail();

    resolve('auth')->forgetGuards();
    test()->post('http://a.test/_test/support/rename')->assertOk();

    $log = school('a')->execute(static fn (): ?AuditLog => AuditLog::query()->where('auditable_type', (new User)->getMorphClass())->where('event', 'updated')->latest('id')->first());

    expect($log)->not->toBeNull()
        ->and($log?->actor_type)->toBe(AuditActorType::PlatformUser)
        ->and($log?->actor_id)->toBe((string) $platformAdmin->id)
        ->and($log?->support_session_id)->toBe($session->id);
});

it('signs the support user out on the next request once the school ends the grant', function (): void {
    $grant = SupportFixtures::grant('a');
    $superAdmin = User::query()->where('name', 'Bu Kepala A')->firstOrFail();
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin()))->assertRedirect(SupportRedirects::afterSignIn());

    school('a')->execute(static fn () => resolve(SupportAccess::class)->end($superAdmin));
    School::forgetCurrent();

    supportWhoami('a.test')->assertRedirect();
    supportWhoami('a.test')->assertOk()->assertJsonPath('id', null);

    expect(SupportSession::query()->firstOrFail()->end_reason)->toBe(SupportSessionEndReason::GrantEnded);
});

it('signs the support user out once the grant reaches its end time', function (): void {
    $grant = SupportFixtures::grant('a', hours: 1);
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin()))->assertRedirect(SupportRedirects::afterSignIn());

    $this->travel(61)->minutes();

    supportWhoami('a.test')->assertRedirect();
    supportWhoami('a.test')->assertJsonPath('id', null);

    expect(SupportSession::query()->firstOrFail()->end_reason)->toBe(SupportSessionEndReason::GrantEnded);
});

it('signs the support user out when the school ends that session, and on sign-out ends it as signed out', function (): void {
    $grant = SupportFixtures::grant('a');
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin()))->assertRedirect(SupportRedirects::afterSignIn());
    $session = SupportSession::query()->firstOrFail();

    resolve('auth')->forgetGuards();
    test()->post('http://a.test/_test/support/logout')->assertOk();

    expect($session->refresh()->end_reason)->toBe(SupportSessionEndReason::SignedOut);

    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin('Budi Platform')))->assertRedirect(SupportRedirects::afterSignIn());
    $second = SupportSession::query()->whereNull('ended_at')->firstOrFail();
    $second->forceFill(['ended_at' => now(), 'end_reason' => SupportSessionEndReason::EndedBySchool])->save();

    supportWhoami('a.test')->assertRedirect();
    supportWhoami('a.test')->assertJsonPath('id', null);
});

it('gives a Platform Admin nothing without an active grant', function (): void {
    $grant = SupportFixtures::grant('a', hours: 1);
    $platformAdmin = SupportFixtures::platformAdmin();
    School::forgetCurrent();
    $this->travel(2)->hours();

    test()->actingAs($platformAdmin, 'platform')->post('http://localhost/akses-dukungan/'.$grant->id.'/masuk')
        ->assertRedirect('/akses-dukungan');

    expect(SupportSession::query()->count())->toBe(0);

    // A platform session is no school session: every school route sees a guest.
    resolve('auth')->forgetGuards();
    test()->actingAs($platformAdmin, 'platform')->getJson('http://a.test/pengguna/keamanan/akses-dukungan')->assertUnauthorized();
    supportWhoami('a.test')->assertJsonPath('id', null)->assertJsonPath('web', false);
});

it('does not accept a hand-over token of school A on school B', function (): void {
    $grant = SupportFixtures::grant('a');
    SupportFixtures::grant('b');
    $platformAdmin = SupportFixtures::platformAdmin();
    $url = SupportFixtures::handoverUrl($grant, $platformAdmin);
    $token = Str::of($url)->after('/dukungan/masuk/')->before('?')->toString();

    // The same signed URL on another host: the signature covers the host.
    SupportFixtures::enter(str_replace('a.test', 'b.test', $url))->assertForbidden();

    // A correctly signed URL for B with A's token: the token is bound to school A.
    SupportFixtures::enter(signedHandoverUrl('b.test', $token))->assertRedirect(SupportRedirects::signedOut());
    supportWhoami('b.test')->assertJsonPath('id', null);

    expect(SupportSession::query()->firstOrFail()->started_at)->toBeNull();

    // The token still works once, on A.
    SupportFixtures::enter($url)->assertRedirect(SupportRedirects::afterSignIn());
});

it('refuses a used, expired or tampered hand-over token', function (): void {
    $grant = SupportFixtures::grant('a');
    $url = SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin());

    SupportFixtures::enter($url)->assertRedirect(SupportRedirects::afterSignIn());
    test()->flushSession();
    test()->withCookie((string) config('session.cookie'), '');
    SupportFixtures::enter($url)->assertRedirect(SupportRedirects::signedOut());
    supportWhoami('a.test')->assertJsonPath('id', null);

    // Expired: still correctly signed, but the hand-over time is over.
    $token = Str::random(64);
    SupportSession::factory()->pendingHandover($token)->create([
        'support_grant_id' => $grant->id,
        'handover_expires_at' => now()->subSecond(),
    ]);
    SupportFixtures::enter(signedHandoverUrl('a.test', $token))->assertRedirect(SupportRedirects::signedOut());
    supportWhoami('a.test')->assertJsonPath('id', null);

    // Tampered: another token in a signed URL.
    $fresh = SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin('Lain'));
    $tampered = preg_replace('#/dukungan/masuk/[A-Za-z0-9]{64}#', '/dukungan/masuk/'.Str::random(64), $fresh);
    SupportFixtures::enter((string) $tampered)->assertForbidden();

    // No signature at all.
    SupportFixtures::enter(Str::before($fresh, '?'))->assertForbidden();
});

it('does not accept a support session of school A on school B', function (): void {
    $grant = SupportFixtures::grant('a');
    SupportFixtures::grant('b');
    $platformAdmin = SupportFixtures::platformAdmin();
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, $platformAdmin))->assertRedirect(SupportRedirects::afterSignIn());
    $sessionA = SupportSession::query()->firstOrFail();

    // The cookie of A on B: B's own session store knows nothing of it.
    supportWhoami('b.test')->assertJsonPath('id', null)->assertJsonPath('web', false);

    // Even a B session marked with A's support session id is signed out.
    school('b');
    $supportUserB = User::factory()->support($platformAdmin->id)->create();
    $request = Request::create('http://b.test/dasbor');
    $store = resolve('session')->driver();
    $request->setLaravelSession($store);
    app()->instance('request', $request);
    SupportSessionMarker::mark($store, $sessionA->id);
    Auth::guard(AuthContext::SCHOOL_GUARD)->setUser($supportUserB);

    $response = resolve(EnsureSupportSession::class)->handle($request, static fn (): Response => response('inside'));

    expect($response)->toBeInstanceOf(RedirectResponse::class)
        ->and(Auth::guard(AuthContext::SCHOOL_GUARD)->check())->toBeFalse()
        ->and($sessionA->refresh()->isOpen())->toBeTrue();
});

it('lists no school or children data on the platform page', function (): void {
    SupportFixtures::grant('a');
    School::forgetCurrent();

    $response = test()->actingAs(SupportFixtures::platformAdmin(), 'platform')->get('http://localhost/akses-dukungan')->assertOk();

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->has('grants.0', fn (Assert $grant): Assert => $grant->hasAll(['id', 'schoolName', 'until', 'role', 'roleLabel']))
        ->etc());

    expect(array_keys($response->viewData('page')['props']['grants'][0]))->toBe(['id', 'schoolName', 'until', 'role', 'roleLabel']);
});

it('does not end a support session of another school from the school page', function (): void {
    $grantB = SupportFixtures::grant('b');
    $sessionB = SupportSession::factory()->create(['support_grant_id' => $grantB->id]);
    $superAdminA = SupportFixtures::superAdmin('a');
    School::forgetCurrent();

    test()->actingAs($superAdminA)->delete('http://a.test/pengguna/keamanan/akses-dukungan/sesi/'.$sessionB->id)->assertNotFound();

    expect($sessionB->refresh()->isOpen())->toBeTrue();

    test()->actingAs($superAdminA)->get('http://a.test/pengguna/keamanan/akses-dukungan')
        ->assertInertia(fn (Assert $page): Assert => $page->has('sessions', 0)->where('grant', null)->etc());
});

it('keeps the support pages of a school away from the central host and the platform page away from schools', function (): void {
    $superAdmin = SupportFixtures::superAdmin('a');
    School::forgetCurrent();

    test()->actingAs($superAdmin, 'web')->get('http://localhost/pengguna/keamanan/akses-dukungan')->assertNotFound();
    resolve('auth')->forgetGuards();
    test()->actingAs(SupportFixtures::platformAdmin(), 'platform')->get('http://a.test/akses-dukungan')->assertNotFound();

    expect(SupportGrant::query()->count())->toBe(0);
});
