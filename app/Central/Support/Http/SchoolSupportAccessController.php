<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\Models\SupportSession;
use App\Central\Support\SupportAccess;
use App\Central\Support\SupportSessionEndReason;
use App\Models\User;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * School page "Akses dukungan" (D-209, `/pengguna/keamanan/akses-dukungan`, `sistem.keamanan`): switch support
 * access on (end time and role) or off, see active and past support sessions and end one. Support users never
 * manage support access.
 */
final readonly class SchoolSupportAccessController
{
    /** Past sessions shown on the page. */
    public const int SESSION_LIMIT = 50;

    public function __construct(private SupportAccess $access) {}

    public function show(Request $request): Response
    {
        $this->denySupportUser($request);
        $this->access->syncSettings();

        $school = $this->school();
        $grant = $this->access->activeGrant($school);
        $timezone = $this->timezone();

        $sessions = SupportSession::query()
            ->with(['platformUser:id,name', 'grant'])
            ->where('school_id', $school->id)
            ->whereNotNull('started_at')
            ->latest('started_at')
            ->limit(self::SESSION_LIMIT)
            ->get()
            ->map(static fn (SupportSession $session): array => [
                'id' => $session->id,
                'platformUserName' => $session->platformUser->name,
                'startedAt' => $session->started_at?->toIso8601String(),
                'lastSeenAt' => $session->last_seen_at?->toIso8601String(),
                'endedAt' => $session->ended_at?->toIso8601String(),
                'endReason' => $session->end_reason?->value,
                'open' => $session->isOpen() && $session->grant->isActive(),
            ])
            ->all();

        return Inertia::render('Dukungan/AksesDukungan', [
            'title' => __('Dukungan.school.title'),
            'description' => __('Dukungan.school.description'),
            'breadcrumbs' => [
                ['label' => __('Dukungan.school.breadcrumbUsers')],
                ['label' => __('Dukungan.school.title')],
            ],
            'planAllows' => $this->access->planAllows($school),
            'grant' => $grant instanceof SupportGrant ? [
                'role' => $grant->role->value,
                'roleLabel' => $grant->role->label(),
                'startsAt' => $grant->starts_at->toIso8601String(),
                'until' => $grant->until->toIso8601String(),
                'grantedByName' => $grant->granted_by_name,
            ] : null,
            'roles' => array_map(static fn (SchoolRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'description' => $role->description(),
            ], $this->access->allowedRoles()),
            'defaultRole' => SupportAccess::DEFAULT_ROLE->value,
            'maxDays' => $this->access->maxGrantDays(),
            'defaultUntil' => Date::now()->addDay()->setTimezone($timezone)->format('Y-m-d\TH:i'),
            'latestUntil' => $this->access->latestUntil()->setTimezone($timezone)->format('Y-m-d\TH:i'),
            'timezone' => $timezone,
            'sessions' => $sessions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->denySupportUser($request);

        if (! $this->access->planAllows()) {
            throw ValidationException::withMessages(['until' => __('Dukungan.validation.plan')]);
        }

        $roles = array_map(static fn (SchoolRole $role): string => $role->value, $this->access->allowedRoles());

        /** @var array{until: string, role?: string|null} $input */
        $input = $request->validate([
            'until' => ['required', 'string'],
            'role' => ['nullable', 'string', Rule::in($roles)],
        ], [
            'until.required' => __('Dukungan.validation.untilRequired'),
            'role.in' => __('Dukungan.validation.role'),
        ]);

        $until = $this->parseUntil($input['until']);
        $role = SchoolRole::from($input['role'] ?? SupportAccess::DEFAULT_ROLE->value);

        $this->access->start($user, $until, $role);

        Inertia::flash('success', __('Dukungan.school.started'));

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->access->end($this->denySupportUser($request));

        Inertia::flash('success', __('Dukungan.school.ended'));

        return back();
    }

    public function endSession(Request $request, string $session): RedirectResponse
    {
        $this->denySupportUser($request);

        // Only a session of this school: another school's id is simply not found.
        $model = SupportSession::query()->where('school_id', $this->school()->id)->whereKey($session)->first();

        abort_unless($model instanceof SupportSession, 404);

        $this->access->endSession($model, SupportSessionEndReason::EndedBySchool);

        Inertia::flash('success', __('Dukungan.school.sessionEnded'));

        return back();
    }

    private function parseUntil(string $value): Carbon
    {
        try {
            $until = Date::instance(CarbonImmutable::parse($value, $this->timezone())->utc()->toDateTime());
        } catch (Throwable) {
            throw ValidationException::withMessages(['until' => __('Dukungan.validation.untilInvalid')]);
        }

        if ($until->lessThanOrEqualTo(Date::now())) {
            throw ValidationException::withMessages(['until' => __('Dukungan.validation.untilPast')]);
        }

        if ($until->greaterThan($this->access->latestUntil()->addMinute())) {
            throw ValidationException::withMessages([
                'until' => __('Dukungan.validation.untilTooLate', ['days' => $this->access->maxGrantDays()]),
            ]);
        }

        return $until;
    }

    private function denySupportUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && ! $user->isSupportUser(), 403);

        return $user;
    }

    private function timezone(): string
    {
        $timezone = config(SetLocaleAndTimezoneTask::DISPLAY_TIMEZONE_KEY);

        return is_string($timezone) && $timezone !== '' ? $timezone : SetLocaleAndTimezoneTask::DEFAULT_DISPLAY_TIMEZONE;
    }

    private function school(): School
    {
        $school = School::current();
        abort_unless($school instanceof School, 404);

        return $school;
    }
}
