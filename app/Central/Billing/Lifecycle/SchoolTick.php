<?php

declare(strict_types=1);

namespace App\Central\Billing\Lifecycle;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Subscriptions\BillingClock;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * The daily tick of one school's subscription (D-231): finds "today" in the school's time zone and whether a wave is
 * open (both read with the school current only for that moment), then applies SubscriptionLifecycle under a row lock
 * as the system actor and stamps `ticked_at`. Holds no state between calls (Octane, queue workers).
 */
final readonly class SchoolTick
{
    public const string ACTOR_NAME = 'Pemeriksaan langganan harian';

    public function __construct(
        private SubscriptionLifecycle $lifecycle,
        private SubscriptionChanges $changes,
        private BillingClock $clock,
        private OpenWave $waves,
        private AuditActorResolver $actors,
    ) {}

    /**
     * Schools the tick looks at: those with a subscription that is not archived, whose school is not archived.
     *
     * @return list<string> school ids
     */
    public static function schoolIds(?string $slug = null): array
    {
        /** @var list<string> */
        return Subscription::query()
            ->where('status', '!=', SubscriptionStatus::Archived->value)
            ->whereHas('school', static function (Builder $query) use ($slug): void {
                $query->where('status', '!=', SchoolStatus::Archived->value);

                if ($slug !== null) {
                    $query->where('slug', $slug);
                }
            })
            ->orderBy('school_id')
            ->pluck('school_id')
            ->all();
    }

    /**
     * @return list<SubscriptionStatus> the statuses moved to (empty when nothing changed or nothing to tick)
     */
    public function run(string $schoolId): array
    {
        $school = School::query()->find($schoolId);
        $subscription = Subscription::query()->where('school_id', $schoolId)->first();

        if (! $school instanceof School || ! $subscription instanceof Subscription
            || $school->status === SchoolStatus::Archived || $subscription->status === SubscriptionStatus::Archived) {
            return [];
        }

        $today = $this->clock->today($school);
        $waveOpen = $this->lifecycle->needsWaveCheck($subscription, $today) && $this->waves->isOpen($school);

        /** @var list<SubscriptionStatus> */
        return $this->actors->actingAs(AuditActor::system(self::ACTOR_NAME), fn (): array => DB::connection('central')->transaction(function () use ($subscription, $today, $waveOpen): array {
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->first();

            if (! $locked instanceof Subscription) {
                return [];
            }

            $moved = $this->lifecycle->advance($locked, $today, $waveOpen);
            $this->changes->markTicked($locked, CarbonImmutable::instance(Date::now()));

            return $moved;
        }));
    }
}
