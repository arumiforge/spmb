<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Plans;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Paket" (D-230): the plans schools subscribe to, on the central hosts only (guard platform, active Platform Admin).
 * List (active and retired, with the number of schools on each), add, edit, retire and use again. No delete.
 */
final readonly class PlanController
{
    public const string INDEX = '/paket';

    public function __construct(private PlanWriter $writer, private PlanLimitFields $fields) {}

    public function index(Request $request): Response
    {
        self::authorize($request);

        /** @var array<string, int> $counts */
        $counts = School::query()->whereNotNull('plan_id')->groupBy('plan_id')->selectRaw('plan_id, count(*) as total')
            ->pluck('total', 'plan_id')->map(static fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)->all();

        $plans = Plan::query()->orderByRaw('retired_at is not null')->orderBy('sort_order')->orderBy('price')->orderBy('name')->get()
            ->map(static fn (Plan $plan): array => [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price,
                'period' => $plan->period->value,
                'sortOrder' => $plan->sort_order,
                'retired' => $plan->isRetired(),
                'retiredAt' => $plan->retired_at?->toIso8601String(),
                'schools' => $counts[$plan->id] ?? 0,
            ])->values()->all();

        return Inertia::render('Platform/Paket/Index', [
            'plans' => $plans,
            'title' => PlanCopy::get('title'),
            'description' => PlanCopy::get('description'),
            'breadcrumbs' => [['label' => PlanCopy::get('title')]],
        ]);
    }

    public function create(Request $request): Response
    {
        self::authorize($request);

        return $this->form(null, PlanCopy::get('createTitle'), PlanCopy::get('createDescription'));
    }

    public function store(SavePlanRequest $request): RedirectResponse
    {
        self::authorize($request);

        $plan = $this->writer->create($request->planFields(), $request->limitValues());
        Inertia::flash('success', PlanCopy::get('created', ['name' => $plan->name]));

        return redirect(self::INDEX);
    }

    public function edit(Request $request, Plan $plan): Response
    {
        self::authorize($request);

        return $this->form($plan, PlanCopy::get('editTitle', ['name' => $plan->name]), PlanCopy::get('editDescription'));
    }

    public function update(SavePlanRequest $request, Plan $plan): RedirectResponse
    {
        self::authorize($request);

        $this->writer->update($plan, $request->planFields(), $request->limitValues());
        Inertia::flash('success', PlanCopy::get('updated', ['name' => $plan->name]));

        return redirect(self::INDEX);
    }

    public function retire(Request $request, Plan $plan): RedirectResponse
    {
        self::authorize($request);

        $this->writer->retire($plan);
        Inertia::flash('success', PlanCopy::get('retired', ['name' => $plan->name]));

        return redirect(self::INDEX);
    }

    public function restore(Request $request, Plan $plan): RedirectResponse
    {
        self::authorize($request);

        $this->writer->restore($plan);
        Inertia::flash('success', PlanCopy::get('restored', ['name' => $plan->name]));

        return redirect(self::INDEX);
    }

    /**
     * Only an active Platform Admin; school staff never reach these routes (guard platform, central hosts).
     */
    public static function authorize(Request $request): PlatformUser
    {
        $user = $request->user();
        abort_unless($user instanceof PlatformUser && $user->isActive(), 403);

        return $user;
    }

    private function form(?Plan $plan, string $title, string $description): Response
    {
        return Inertia::render('Platform/Paket/Form', [
            'plan' => $plan instanceof Plan ? [
                'id' => $plan->id,
                'code' => $plan->code,
                'name' => $plan->name,
                'description' => $plan->description,
                'price' => $plan->price,
                'period' => $plan->period->value,
                'sortOrder' => $plan->sort_order,
                'retired' => $plan->isRetired(),
            ] : null,
            'limits' => PlanLimitFields::values($plan),
            'limitFields' => $this->fields->describe(),
            'periods' => PlanPeriod::values(),
            'title' => $title,
            'description' => $description,
            'breadcrumbs' => [
                ['label' => PlanCopy::get('title'), 'url' => self::INDEX],
                ['label' => $title],
            ],
        ]);
    }
}
