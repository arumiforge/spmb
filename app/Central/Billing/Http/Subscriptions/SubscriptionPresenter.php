<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Subscriptions;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Page props of the Platform "Langganan" pages (types in resources/js/pages/Platform/Langganan/types.ts). Central
 * data only: schools, subscriptions, their history and plans; never a school's own database.
 */
final readonly class SubscriptionPresenter
{
    /** Filter value for schools without a subscription. */
    public const string NONE = 'none';

    public const array PER_PAGE = [25, 50, 100];

    public function __construct(private BillingClock $clock) {}

    /**
     * Every school with its subscription (or none), in the `{data, meta}` shape of the DataTable kit: search by name
     * or slug, filter by subscription status (or `none`).
     *
     * @return array{data: list<array<string, mixed>>, meta: array<string, mixed>}
     */
    public function table(Request $request): array
    {
        $q = trim($request->string('q')->toString());
        $statusFilter = $request->string('filter.status')->toString();
        $status = SubscriptionStatus::tryFrom($statusFilter);
        $none = $statusFilter === self::NONE;
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, ['name', '-name'], true) ? $sort : 'name';
        $perPage = in_array($request->integer('per_page'), self::PER_PAGE, true) ? $request->integer('per_page') : self::PER_PAGE[0];

        $query = School::query()->with(['subscription.plan', 'plan']);

        if ($q !== '') {
            $like = '%'.addcslashes(mb_strtolower($q), '%_\\').'%';
            $query->where(static function (Builder $where) use ($like): void {
                $where->whereRaw('lower(name) like ?', [$like])->orWhereRaw('slug like ?', [$like]);
            });
        }

        if ($status instanceof SubscriptionStatus) {
            $query->whereIn('id', Subscription::query()->select('school_id')->where('status', $status->value));
        } elseif ($none) {
            $query->whereNotIn('id', Subscription::query()->select('school_id'));
        }

        $query->orderBy('name', $sort === '-name' ? 'desc' : 'asc')->orderBy('id');
        $page = $query->paginate($perPage)->withQueryString();

        return [
            'data' => array_values(array_map(self::row(...), $page->items())),
            'meta' => [
                'page' => $page->currentPage(),
                'perPage' => $page->perPage(),
                'total' => $page->total(),
                'lastPage' => $page->lastPage(),
                'sort' => $sort,
                'q' => $q,
                'filters' => (object) ($status instanceof SubscriptionStatus || $none ? ['status' => $statusFilter] : []),
                'sortable' => ['name'],
                'defaultSort' => 'name',
                'perPageOptions' => self::PER_PAGE,
                'defaultPerPage' => self::PER_PAGE[0],
            ],
        ];
    }

    /**
     * Filter options: every subscription status, then "none".
     *
     * @return list<array{value: string, label: string}>
     */
    public static function statusOptions(): array
    {
        return [
            ...array_map(static fn (SubscriptionStatus $status): array => ['value' => $status->value, 'label' => $status->label()], SubscriptionStatus::cases()),
            ['value' => self::NONE, 'label' => SubscriptionCopy::get('none')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(School $school): array
    {
        $subscription = $school->subscription;

        return [
            'id' => $school->id,
            'slug' => $school->slug,
            'name' => $school->name,
            'schoolStatus' => $school->status->value,
            'subscription' => $subscription instanceof Subscription ? self::subscription($subscription) : null,
            'plan' => $subscription instanceof Subscription ? $subscription->plan?->name : $school->plan?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function subscription(Subscription $subscription): array
    {
        return [
            'status' => $subscription->status->value,
            'statusLabel' => $subscription->status->label(),
            'planId' => $subscription->plan_id,
            'plan' => $subscription->plan?->name,
            'startsOn' => $subscription->starts_on->toDateString(),
            'endsOn' => $subscription->ends_on->toDateString(),
            'statusSince' => $subscription->status_since->toDateString(),
            'held' => $subscription->isHeld(),
            'heldSince' => $subscription->held_since?->toDateString(),
            'holdReason' => $subscription->hold_reason,
        ];
    }

    /**
     * One school's page: its subscription, the full history (newest first), choosable plans and the actions allowed.
     *
     * @return array<string, mixed>
     */
    public function detail(School $school): array
    {
        $school->loadMissing(['subscription.plan', 'plan']);
        $subscription = $school->subscription;
        $events = $subscription instanceof Subscription
            ? $subscription->events()->latest()->orderByDesc('id')->get()
            : new SubscriptionEvent()->newCollection();

        $planIds = $events->flatMap(static fn (SubscriptionEvent $event): array => [$event->from_plan_id, $event->to_plan_id])->filter()->unique()->values();
        /** @var array<string, string> $planNames */
        $planNames = Plan::query()->whereIn('id', $planIds)->pluck('name', 'id')->all();
        $provisioning = $school->status === SchoolStatus::Provisioning;

        return [
            'school' => [
                'id' => $school->id,
                'slug' => $school->slug,
                'name' => $school->name,
                'status' => $school->status->value,
                'plan' => $school->plan?->name,
            ],
            'subscription' => $subscription instanceof Subscription ? self::subscription($subscription) : null,
            'events' => $events->map(static fn (SubscriptionEvent $event): array => [
                'id' => $event->id,
                'type' => $event->type->value,
                'typeLabel' => $event->type->label(),
                'fromStatus' => $event->from_status?->label(),
                'toStatus' => $event->to_status?->label(),
                'fromEndsOn' => $event->from_ends_on?->toDateString(),
                'toEndsOn' => $event->to_ends_on?->toDateString(),
                'fromPlan' => $event->from_plan_id === null ? null : ($planNames[$event->from_plan_id] ?? $event->from_plan_id),
                'toPlan' => $event->to_plan_id === null ? null : ($planNames[$event->to_plan_id] ?? $event->to_plan_id),
                'reason' => $event->reason,
                'actorName' => $event->actor_name,
                'createdAt' => $event->created_at->toIso8601String(),
            ])->values()->all(),
            'plans' => Plan::choosable()->get(['id', 'name', 'period'])
                ->map(static fn (Plan $plan): array => ['id' => $plan->id, 'name' => $plan->name, 'period' => $plan->period->value])->all(),
            'startStatuses' => [
                ['value' => SubscriptionStatus::Trial->value, 'label' => SubscriptionStatus::Trial->label()],
                ['value' => SubscriptionStatus::Active->value, 'label' => SubscriptionStatus::Active->label()],
            ],
            'today' => $this->clock->today($school)->toDateString(),
            'abilities' => [
                'start' => ! $subscription instanceof Subscription && ! $provisioning,
                'extend' => $subscription instanceof Subscription,
                'changePlan' => $subscription instanceof Subscription,
                'suspend' => $subscription instanceof Subscription && SubscriptionChanges::allowsManual($subscription, SubscriptionStatus::Suspended),
                'activate' => $subscription instanceof Subscription && SubscriptionChanges::allowsManual($subscription, SubscriptionStatus::Active),
                'archive' => $subscription instanceof Subscription && SubscriptionChanges::allowsManual($subscription, SubscriptionStatus::Archived),
            ],
        ];
    }
}
