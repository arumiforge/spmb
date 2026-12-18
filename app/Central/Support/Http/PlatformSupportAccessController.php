<?php

declare(strict_types=1);

namespace App\Central\Support\Http;

use App\Central\Models\PlatformUser;
use App\Central\Support\Models\SupportGrant;
use App\Central\Support\SupportHandover;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Platform page "Akses dukungan" (D-209, central host, guard `platform`): the schools whose support access is on,
 * with the end time and role, and "Masuk" to hand over into one. Only central data: no children's data.
 */
final readonly class PlatformSupportAccessController
{
    public function __construct(private SupportHandover $handover) {}

    public function index(): Response
    {
        $grants = SupportGrant::query()
            ->with('school:id,name')
            ->active()
            ->orderBy('until')
            ->get()
            ->map(static fn (SupportGrant $grant): array => [
                'id' => $grant->id,
                'schoolName' => $grant->school->name,
                'until' => $grant->until->toIso8601String(),
                'role' => $grant->role->value,
                'roleLabel' => $grant->role->label(),
            ])
            ->all();

        return Inertia::render('Platform/AksesDukungan', [
            'title' => __('Dukungan.platform.title'),
            'description' => __('Dukungan.platform.description'),
            'grants' => $grants,
            // The central host has no school time zone: the platform team reads times in the default one.
            'timezone' => SetLocaleAndTimezoneTask::DEFAULT_DISPLAY_TIMEZONE,
        ]);
    }

    /**
     * "Masuk": a one-time hand-over to the school's primary domain. A grant that ended meanwhile sends the admin
     * back to the list with a message.
     */
    public function enter(Request $request, int $grant): HttpResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof PlatformUser, 403);

        $model = SupportGrant::query()->with('school')->active()->whereKey($grant)->first();

        if (! $model instanceof SupportGrant) {
            Inertia::flash('error', __('Dukungan.platform.grantGone'));

            return redirect()->route('platform.dukungan');
        }

        // An external redirect: Inertia visits follow it with a full page load (409 + X-Inertia-Location).
        return Inertia::location($this->handover->issue($model, $admin, $request));
    }
}
