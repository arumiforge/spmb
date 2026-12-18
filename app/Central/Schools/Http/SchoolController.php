<?php

declare(strict_types=1);

namespace App\Central\Schools\Http;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Copy;
use App\Central\Schools\PresetOptions;
use App\Central\Schools\Provisioning\Provisioner;
use App\Central\Schools\Provisioning\ProvisionSchool;
use App\Central\Schools\SchoolPresenter;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Sekolah" (D-219): the list of schools, the provisioning wizard and the school page, on the central hosts only.
 */
final readonly class SchoolController
{
    public const string INDEX = '/sekolah';

    public function __construct(private SchoolPresenter $presenter) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', School::class);

        return Inertia::render('Platform/Sekolah/Index', [
            'schools' => $this->presenter->table($request),
            'statuses' => array_map(static fn (SchoolStatus $status): string => $status->value, SchoolStatus::cases()),
            'title' => Copy::get('title'),
            'description' => Copy::get('description'),
            'breadcrumbs' => [['label' => Copy::get('title')]],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', School::class);

        return Inertia::render('Platform/Sekolah/Create', [
            'presets' => PresetOptions::names(),
            'plans' => Plan::query()->where('active', true)->orderBy('price')->orderBy('name')->get(['id', 'name'])
                ->map(static fn (Plan $plan): array => ['id' => (string) $plan->id, 'name' => $plan->name])->all(),
            'title' => Copy::get('createTitle'),
            'description' => Copy::get('createDescription'),
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => self::INDEX],
                ['label' => Copy::get('createTitle')],
            ],
        ]);
    }

    public function store(StoreSchoolRequest $request, Provisioner $provisioner): RedirectResponse
    {
        Gate::authorize('create', School::class);

        $run = $provisioner->start($request->newSchool(), self::actor($request));
        $school = $run->school;

        // Flash first: on the `sync` queue (tests, local) the job runs here and switches the school context.
        Inertia::flash('success', Copy::get('created', ['name' => $school->name]));
        dispatch(new ProvisionSchool($run->id));

        return redirect(self::path($school));
    }

    public function show(Request $request, School $school): Response
    {
        Gate::authorize('view', $school);

        return Inertia::render('Platform/Sekolah/Show', [
            ...$this->presenter->detail($school, self::actor($request)),
            'title' => $school->name,
            'description' => Copy::get('show.description'),
            'breadcrumbs' => [
                ['label' => Copy::get('title'), 'url' => self::INDEX],
                ['label' => $school->name],
            ],
        ]);
    }

    public static function path(School $school): string
    {
        return self::INDEX.'/'.$school->slug;
    }

    public static function actor(Request $request): PlatformUser
    {
        $user = $request->user();
        abort_unless($user instanceof PlatformUser, 403);

        return $user;
    }
}
