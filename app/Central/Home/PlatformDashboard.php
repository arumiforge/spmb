<?php

declare(strict_types=1);

namespace App\Central\Home;

use App\Central\Billing\Enums\PaymentStatus;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Payment;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Models\Domain;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Enums\DomainStatus;
use App\Enums\SchoolStatus;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Route;

/**
 * The figures of the Platform Admin home page (`/` on a central host, D-167): schools per status, the latest
 * provisioning runs and the domains whose last check failed. Central tables only (`schools`, `provisioning_runs`,
 * `domains`): nothing is read from a school's own database, so no applicant or child data can appear here.
 */
final readonly class PlatformDashboard
{
    /** Number of provisioning runs shown. */
    public const int RUNS = 5;

    /** Number of failed domains shown (the total is counted separately). */
    public const int DOMAINS = 10;

    /** Order of the status tiles: what needs attention first after the active schools. */
    private const array STATUS_ORDER = [
        SchoolStatus::Active,
        SchoolStatus::Provisioning,
        SchoolStatus::Suspended,
        SchoolStatus::Archived,
    ];

    // R9 billing overview
    /** Days ahead in which an ending subscription is listed (today included). */
    public const int ENDING_DAYS = 14;

    /** Number of ending subscriptions and waiting payments shown (the totals are counted separately). */
    public const int BILLING_ITEMS = 5;

    /** Subscription statuses with a tile, in lifecycle order; archived subscriptions are left out. */
    private const array SUBSCRIPTION_ORDER = [
        SubscriptionStatus::Trial,
        SubscriptionStatus::Active,
        SubscriptionStatus::Grace,
        SubscriptionStatus::ReadOnly,
        SubscriptionStatus::Suspended,
    ];

    public function __construct(private PlatformSettings $settings) {}
    // R9 billing overview end

    /**
     * Schools per status, every status present (0 when none).
     *
     * @return list<array{status: string, count: int}>
     */
    public function schoolCounts(): array
    {
        /** @var array<string, int|string> $totals */
        $totals = School::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return array_map(static fn (SchoolStatus $status): array => [
            'status' => $status->value,
            'count' => (int) ($totals[$status->value] ?? 0),
        ], self::STATUS_ORDER);
    }

    /**
     * The newest provisioning runs with their school, each linking to the school's page.
     *
     * @return list<array{id: int, status: string, school: string, url: string, at: string|null}>
     */
    public function latestRuns(): array
    {
        return array_values(ProvisioningRun::query()
            ->with('school:id,slug,name')
            ->latest('id')
            ->limit(self::RUNS)
            ->get()
            ->map(static fn (ProvisioningRun $run): array => [
                'id' => $run->id,
                'status' => $run->status->value,
                'school' => $run->school->name,
                'url' => url('/sekolah/'.$run->school->slug),
                'at' => ($run->finished_at ?? $run->started_at ?? $run->created_at)?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Domains whose last check failed, most recently checked first, each linking to the school's domain page.
     *
     * @return array{total: int, items: list<array{id: int, host: string, school: string, url: string, checkedAt: string|null}>}
     */
    public function failedDomains(): array
    {
        $query = Domain::query()->where('status', DomainStatus::Failed->value);

        $items = array_values((clone $query)
            ->with('school:id,slug,name')
            ->latest('checked_at')
            ->orderBy('host')
            ->limit(self::DOMAINS)
            ->get()
            ->map(static fn (Domain $domain): array => [
                'id' => $domain->id,
                'host' => $domain->host,
                'school' => $domain->school->name,
                'url' => url('/sekolah/'.$domain->school->slug.'/domain'),
                'checkedAt' => $domain->checked_at?->toIso8601String(),
            ])
            ->all());

        return ['total' => $query->count(), 'items' => $items];
    }

    /** The schools list (`/sekolah`), or null when the Sekolah pages are not installed. */
    public function schoolsUrl(): ?string
    {
        return Route::has('platform.sekolah.index') ? url('/sekolah') : null;
    }

    /**
     * Shortcuts to frequent platform pages; a page whose module is not installed is left out. Platform pages are
     * named on the first central host only, so the links are paths on the current host (like PlatformMenu).
     *
     * @return list<array{key: string, url: string}>
     */
    public function links(): array
    {
        $links = [];

        foreach (['newSchool' => ['/sekolah/baru', 'platform.sekolah.create'], 'server' => ['/kondisi-server', 'platform.server']] as $key => [$path, $route]) {
            if (Route::has($route)) {
                $links[] = ['key' => $key, 'url' => url($path)];
            }
        }

        return $links;
    }

    // R9 billing overview
    /**
     * Subscriptions and payments at a glance (central `subscriptions` and `payments` only, no school database): the
     * subscriptions per status, those ending in the next ENDING_DAYS days, the schools held by the open-wave hold
     * (D-168), the payments waiting for review and the sum of payments confirmed this month. "Today" and "this month"
     * are the platform's calendar day (`platform.locale.default_timezone`, else BillingClock's fallback zone): the
     * home covers every school, so it does not switch to each school for its own zone (at most one day apart).
     * Links only when the page is installed, as paths on the current host (like links()).
     *
     * @return array{
     *     subscriptionsUrl: string|null,
     *     paymentsUrl: string|null,
     *     statuses: list<array{status: string, label: string, count: int, url: string|null}>,
     *     held: int,
     *     ending: array{days: int, total: int, items: list<array{id: string, school: string, plan: string|null, endsOn: string, status: string, statusLabel: string, url: string|null}>},
     *     pending: array{total: int, url: string|null, items: list<array{id: int, school: string, amount: string, submittedAt: string|null, url: string|null}>},
     *     confirmedThisMonth: array{amount: string, month: string}
     * }
     */
    public function billing(): array
    {
        $subscriptionsUrl = Route::has('platform.langganan.index') ? url('/langganan') : null;
        $showsSubscription = Route::has('platform.langganan.show');
        $paymentsUrl = Route::has('platform.pembayaran.index') ? url('/pembayaran') : null;
        $showsPayment = Route::has('platform.pembayaran.show');
        $today = $this->today();

        /** @var array<string, int|string> $totals */
        $totals = Subscription::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $statuses = array_map(static fn (SubscriptionStatus $status): array => [
            'status' => $status->value,
            'label' => $status->label(),
            'count' => (int) ($totals[$status->value] ?? 0),
            'url' => $subscriptionsUrl === null ? null : $subscriptionsUrl.'?filter[status]='.$status->value,
        ], self::SUBSCRIPTION_ORDER);

        $ending = Subscription::query()
            ->whereIn('status', [SubscriptionStatus::Trial->value, SubscriptionStatus::Active->value])
            ->whereDate('ends_on', '>=', $today->toDateString())
            ->whereDate('ends_on', '<=', $today->addDays(self::ENDING_DAYS)->toDateString());

        $endingItems = array_values((clone $ending)
            ->with(['school:id,slug,name', 'plan:id,name'])
            ->orderBy('ends_on')
            ->orderBy('id')
            ->limit(self::BILLING_ITEMS)
            ->get()
            ->map(static fn (Subscription $subscription): array => [
                'id' => $subscription->id,
                'school' => $subscription->school->name,
                'plan' => $subscription->plan?->name,
                'endsOn' => $subscription->ends_on->toDateString(),
                'status' => $subscription->status->value,
                'statusLabel' => $subscription->status->label(),
                'url' => $showsSubscription ? url('/langganan/'.$subscription->school->slug) : null,
            ])
            ->all());

        $pending = Payment::query()->where('status', PaymentStatus::Pending->value);

        $pendingItems = array_values((clone $pending)
            ->with('school:id,slug,name')
            ->oldest()
            ->orderBy('id')
            ->limit(self::BILLING_ITEMS)
            ->get()
            ->map(static fn (Payment $payment): array => [
                'id' => $payment->id,
                'school' => $payment->school->name,
                'amount' => $payment->amount,
                'submittedAt' => $payment->created_at?->toIso8601String(),
                'url' => $showsPayment ? url('/pembayaran/'.$payment->id) : null,
            ])
            ->all());

        $month = $today->startOfMonth();
        $confirmed = Payment::query()->toBase()
            ->where('status', PaymentStatus::Confirmed->value)
            ->where('decided_at', '>=', $month->utc())
            ->where('decided_at', '<', $month->addMonth()->utc())
            ->selectRaw('coalesce(sum(amount), 0)::numeric(16,2)::text as total')
            ->value('total');

        return [
            'subscriptionsUrl' => $subscriptionsUrl,
            'paymentsUrl' => $paymentsUrl,
            'statuses' => $statuses,
            'held' => Subscription::query()->whereNotNull('held_since')->count(),
            'ending' => ['days' => self::ENDING_DAYS, 'total' => $ending->count(), 'items' => $endingItems],
            'pending' => [
                'total' => $pending->count(),
                'url' => $paymentsUrl === null ? null : $paymentsUrl.'?filter[status]='.PaymentStatus::Pending->value,
                'items' => $pendingItems,
            ],
            'confirmedThisMonth' => ['amount' => is_string($confirmed) ? $confirmed : '0.00', 'month' => $month->format('Y-m')],
        ];
    }

    /** Today in the platform's own zone (start of the day). */
    private function today(): CarbonImmutable
    {
        $zone = $this->settings->get('platform.locale.default_timezone');
        $zone = is_string($zone) && in_array($zone, timezone_identifiers_list(), true) ? $zone : BillingClock::FALLBACK_ZONE;

        return CarbonImmutable::instance(Date::now())->setTimezone($zone)->startOfDay();
    }
    // R9 billing overview end
}
