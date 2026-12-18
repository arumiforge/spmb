<?php

declare(strict_types=1);

namespace App\Central\Support;

use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\SchoolRoles;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Models\User;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Support access grants of the current school (D-209). A school user with `sistem.keamanan` switches support access
 * on (an end time at most `platform.support.max_grant_days` ahead and a role, default Admin Sekolah) or off; the
 * plan must allow `plan.support_access`. The grant lives in central `support_grants` (its changes go to the central
 * audit log) and is mirrored in the school settings `support.access.enabled/until` (whose changes go to the school's
 * audit log). Ending a grant closes its open support sessions. A grant past its end time counts as ended.
 */
final readonly class SupportAccess
{
    public const SchoolRole DEFAULT_ROLE = SchoolRole::AdminSekolah;

    public function __construct(
        private SchoolRoles $roles,
        private PlanLimits $plans,
        private PlatformSettings $platformSettings,
    ) {}

    /**
     * The roles a grant may give support: none holding `wawancara.*` (income never leaves the interview, D-126) or
     * `sistem.keamanan` (support never manages its own access).
     *
     * @return list<SchoolRole>
     */
    public function allowedRoles(): array
    {
        return array_values(array_filter(
            SchoolRole::cases(),
            fn (SchoolRole $role): bool => array_all($this->roles->permissions($role), $this->allowedPermission(...)),
        ));
    }

    private function allowedPermission(string $permission): bool
    {
        return ! str_starts_with($permission, 'wawancara.') && $permission !== 'sistem.keamanan';
    }

    public function isAllowedRole(SchoolRole $role): bool
    {
        return in_array($role, $this->allowedRoles(), true);
    }

    public function planAllows(?School $school = null): bool
    {
        return $this->plans->allows(PlanLimitKey::SupportAccess, null, $school ?? $this->school());
    }

    public function maxGrantDays(): int
    {
        $days = $this->platformSettings->get('platform.support.max_grant_days', 7);

        return is_numeric($days) ? max(1, (int) $days) : 7;
    }

    /**
     * The latest end time a grant may have when started now.
     */
    public function latestUntil(): Carbon
    {
        return Date::now()->addDays($this->maxGrantDays());
    }

    /**
     * The school's active grant (not ended, end time not reached), if any.
     */
    public function activeGrant(?School $school = null): ?SupportGrant
    {
        return SupportGrant::query()
            ->where('school_id', ($school ?? $this->school())->id)
            ->active()
            ->latest('id')
            ->first();
    }

    /**
     * Switches support access on until `$until` with `$role`. An active grant is replaced.
     *
     * @throws LogicException when the plan, the role or the end time does not allow it (callers validate first)
     */
    public function start(User $by, Carbon $until, SchoolRole $role = self::DEFAULT_ROLE): SupportGrant
    {
        $school = $this->school();

        if ($by->isSupportUser()) {
            throw new LogicException('Support users cannot manage support access.');
        }

        if (! $this->planAllows($school)) {
            throw new LogicException('The school plan does not include support access.');
        }

        if (! $this->isAllowedRole($role)) {
            throw new LogicException(sprintf('Role %s cannot be given to support.', $role->value));
        }

        $now = Date::now();

        if ($until->lessThanOrEqualTo($now) || $until->greaterThan($this->latestUntil()->addMinute())) {
            throw new LogicException('The end time of a support grant is out of range.');
        }

        $grant = DB::connection('central')->transaction(function () use ($school, $by, $until, $role, $now): SupportGrant {
            $this->endActive($school, $by->name);

            return SupportGrant::query()->create([
                'school_id' => $school->id,
                'granted_by_user_id' => $by->id,
                'granted_by_name' => $by->name,
                'role' => $role,
                'starts_at' => $now,
                'until' => $until,
            ]);
        });

        $this->mirror($grant);

        return $grant;
    }

    /**
     * Switches support access off: ends the active grant and its open sessions.
     */
    public function end(User $by): void
    {
        if ($by->isSupportUser()) {
            throw new LogicException('Support users cannot manage support access.');
        }

        DB::connection('central')->transaction(fn () => $this->endActive($this->school(), $by->name));

        $this->mirror(null);
    }

    /**
     * Puts the mirror settings right when the grant reached its end time (no event marks that moment).
     */
    public function syncSettings(): void
    {
        $grant = $this->activeGrant();
        $settings = resolve(SchoolSettings::class);

        $enabled = $settings->get('support.access.enabled') === true;

        if ($enabled !== ($grant instanceof SupportGrant)) {
            $this->mirror($grant);
        }
    }

    /**
     * Ends one support session of the current school (the school pressed "Akhiri").
     */
    public function endSession(SupportSession $session, SupportSessionEndReason $reason): void
    {
        if ($session->ended_at !== null) {
            return;
        }

        $session->forceFill([
            'ended_at' => Date::now(),
            'end_reason' => $reason,
            'handover_token_hash' => null,
        ])->save();
    }

    private function endActive(School $school, string $by): void
    {
        $now = Date::now();

        $grants = SupportGrant::query()
            ->where('school_id', $school->id)
            ->whereNull('ended_at')
            ->where('until', '>', $now)
            ->lockForUpdate()
            ->get();

        foreach ($grants as $grant) {
            $grant->forceFill(['ended_at' => $now, 'ended_by' => $by])->save();

            foreach ($grant->sessions()->whereNull('ended_at')->get() as $session) {
                $this->endSession($session, SupportSessionEndReason::GrantEnded);
            }
        }
    }

    private function mirror(?SupportGrant $grant): void
    {
        $settings = resolve(SchoolSettings::class);

        $settings->set('support.access.enabled', $grant instanceof SupportGrant);

        if ($grant instanceof SupportGrant) {
            $settings->set('support.access.until', $grant->until);
        } elseif ($settings->get('support.access.until') !== null) {
            $settings->forget('support.access.until');
        }
    }

    private function school(): School
    {
        $school = School::current();

        if (! $school instanceof School) {
            throw new LogicException('Support access is managed inside a school; make one current first.');
        }

        return $school;
    }
}
