<?php

declare(strict_types=1);

namespace App\Central\Support;

use App\Auth\Roles\Role;
use App\Auth\Roles\RoleSynchronizer;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Models\User;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use LogicException;

/**
 * The hand-over of a Platform Admin into a school (D-209).
 *
 * issue() runs on the central host: it creates a `support_sessions` row with a random one-time token (only its
 * SHA-256 is stored), bound to the Platform Admin, the school and the grant, valid `platform.support.handover_seconds`,
 * and returns a temporary signed URL on the school's primary domain. consume() runs on the school host: it claims the
 * token with one UPDATE (not yet started, not ended, not expired, this school), re-checks the grant and returns the
 * session; supportUser() finds or creates the hidden support user of that Platform Admin in the school.
 */
final readonly class SupportHandover
{
    public const string ROUTE = 'dukungan.masuk';

    public function __construct(
        private PlatformSettings $platformSettings,
        private AuditLogger $audit,
        private RoleSynchronizer $roles,
    ) {}

    public function handoverSeconds(): int
    {
        $seconds = $this->platformSettings->get('platform.support.handover_seconds', 60);

        return is_numeric($seconds) ? max(10, (int) $seconds) : 60;
    }

    /**
     * Creates the pending support session and returns the signed hand-over URL on the school's primary domain.
     *
     * @throws LogicException when the grant is not active or the school has no primary domain
     */
    public function issue(SupportGrant $grant, PlatformUser $admin, Request $request): string
    {
        if (! $grant->isActive()) {
            throw new LogicException('Support access of this school is not active.');
        }

        $school = $grant->school;
        $host = $this->primaryHost($school);
        $token = Str::random(64);
        $expires = Date::now()->addSeconds($this->handoverSeconds());

        $session = SupportSession::withoutEvents(fn (): SupportSession => SupportSession::query()->create([
            'support_grant_id' => $grant->id,
            'school_id' => $school->id,
            'platform_user_id' => $admin->id,
            'handover_token_hash' => SupportSession::hashToken($token),
            'handover_expires_at' => $expires,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
        ]));

        $this->audit->central(
            AuditEvent::Created,
            $session->getMorphClass(),
            $session->id,
            null,
            [
                'support_grant_id' => $grant->id,
                'school_id' => $school->id,
                'platform_user_id' => $admin->id,
                'handover_expires_at' => $expires->toIso8601String(),
            ],
            $school->id,
            AuditActor::platformUser($admin->id, $admin->name, $session->id),
        );

        return $this->signedUrl($request, $host, $token, $expires);
    }

    /**
     * Claims a hand-over token for the current school: one UPDATE that only matches a token that is not used, not
     * expired, not ended and belongs to this school. Returns the started session when its grant is still active.
     */
    public function consume(string $token, Request $request): ?SupportSession
    {
        $school = School::current();

        if (! $school instanceof School || ! preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return null;
        }

        $now = Date::now();

        /** @var list<object{id: string}> $rows */
        $rows = DB::connection('central')->select(
            'update support_sessions set started_at = ?, last_seen_at = ?, handover_token_hash = null, ip = ?, '
            .'user_agent = ?, updated_at = ? where handover_token_hash = ? and school_id = ? and started_at is null '
            .'and ended_at is null and handover_expires_at > ? returning id',
            [
                $now, $now, $request->ip(), Str::limit((string) $request->userAgent(), 500, ''), $now,
                SupportSession::hashToken($token), $school->id, $now,
            ],
        );

        if ($rows === []) {
            return null;
        }

        $session = SupportSession::query()->with(['grant', 'platformUser'])->findOrFail($rows[0]->id);
        $grant = $session->grant;
        $admin = $session->platformUser;

        $this->audit->central(
            AuditEvent::Updated,
            $session->getMorphClass(),
            $session->id,
            ['started_at' => null],
            ['started_at' => $now->toIso8601String()],
            $school->id,
            AuditActor::platformUser($admin->id, $admin->name, $session->id),
        );

        if ($grant->school_id !== $school->id || ! $grant->isActive() || ! $admin->isActive()) {
            $session->forceFill(['ended_at' => $now, 'end_reason' => SupportSessionEndReason::GrantEnded])->save();

            return null;
        }

        return $session;
    }

    /**
     * The hidden support user of the session's Platform Admin in the current school, with the grant's role as its
     * only role. No usable password, not counted as staff (User::staff()).
     */
    public function supportUser(SupportSession $session): User
    {
        $admin = $session->platformUser;
        $role = $session->grant->role;

        $user = User::query()->where('support_platform_user_id', $admin->id)->first() ?? new User;
        $user->forceFill([
            'name' => sprintf('Tim Dukungan (%s)', $admin->name),
            'support_platform_user_id' => $admin->id,
            'email' => sprintf('support-%d@support.invalid', $admin->id),
            'password_change_required' => false,
            'deactivated_at' => null,
        ]);

        if (! $user->exists) {
            $user->forceFill(['password' => Str::random(64)]);
        }

        $user->save();

        if (! Role::query()->where('name', $role->value)->where('guard_name', RoleSynchronizer::GUARD)->exists()) {
            $this->roles->sync();
        }

        $user->syncRoles([$role->value]);

        return $user;
    }

    private function primaryHost(School $school): string
    {
        $domain = $school->domains()->orderByDesc('is_primary')->orderBy('id')->first();

        if ($domain === null) {
            throw new LogicException('The school has no domain.');
        }

        return $domain->host;
    }

    /**
     * A temporary signed URL of the school route on `$host`, keeping the scheme and port of the central request.
     */
    private function signedUrl(Request $request, string $host, string $token, Carbon $expires): string
    {
        $port = $request->getPort();
        $defaultPort = $request->getScheme() === 'https' ? 443 : 80;
        $root = $request->getScheme().'://'.$host.($port !== null && (int) $port !== $defaultPort ? ':'.$port : '');

        $generator = URL::getFacadeRoot();
        $generator->forceRootUrl($root);

        try {
            return URL::temporarySignedRoute(self::ROUTE, $expires, ['token' => $token]);
        } finally {
            $generator->forceRootUrl(null);
        }
    }
}
