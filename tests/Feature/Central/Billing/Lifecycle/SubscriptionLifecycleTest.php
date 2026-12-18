<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionEventType;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Lifecycle\SchoolTick;
use App\Central\Billing\Lifecycle\SubscriptionLifecycle;
use App\Central\Billing\Lifecycle\TickSubscription;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Settings\Contracts\PlatformSettings;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;

/**
 * The daily subscription tick (D-168, D-231): grace 10, read-only 20 and archive-after 30 days in these tests, so a
 * subscription whose last day is 2027-03-10 is in grace from 03-11, read-only from 03-21, suspended from 04-10 and
 * archived from 05-10 (school calendar days).
 */
beforeEach(function (): void {
    $settings = resolve(PlatformSettings::class);
    $settings->set('platform.subscription.grace_days', 10);
    $settings->set('platform.subscription.read_only_days', 20);
    $settings->set('platform.subscription.archive_after_days', 30);
});

afterEach(function (): void {
    Date::setTestNow();
});

/** Starts a subscription of the school that ran until `$endsOn`. */
function lifecycleStart(School $school, string $endsOn = '2027-03-10', SubscriptionStatus $status = SubscriptionStatus::Active): Subscription
{
    $ends = CarbonImmutable::parse($endsOn);

    return resolve(SubscriptionChanges::class)->start($school, null, $status, $ends->subYear()->addDay(), $ends);
}

/** Sets "now" to 08:00 of a calendar day in a school time zone. */
function lifecycleAt(string $day, string $zone = 'Asia/Jakarta'): void
{
    Date::setTestNow(CarbonImmutable::parse($day.' 08:00', $zone));
}

/**
 * @return list<SubscriptionStatus>
 */
function lifecycleTick(School $school): array
{
    return resolve(SchoolTick::class)->run($school->id);
}

/** A registration wave of the school, open between two Jakarta-local times. */
function lifecycleWave(School $school, string $opens, string $closes): void
{
    $school->execute(static fn (): RegistrationWave => RegistrationWave::factory()->create([
        'opens_at' => CarbonImmutable::parse($opens, 'Asia/Jakarta'),
        'closes_at' => CarbonImmutable::parse($closes, 'Asia/Jakarta'),
    ]));
}

/**
 * @return list<array{0: string, 1: string|null, 2: string|null}> type, to status and effective day of each history line after "started"
 */
function lifecycleHistory(Subscription $subscription): array
{
    return SubscriptionEvent::query()->where('subscription_id', $subscription->id)
        ->where('type', '!=', SubscriptionEventType::Started->value)->orderBy('id')->get()
        ->map(static fn (SubscriptionEvent $event): array => [
            $event->type->value,
            $event->to_status?->value,
            is_string($event->details['effective_on'] ?? null) ? $event->details['effective_on'] : null,
        ])->all();
}

it('moves a lapsed subscription one step at a time, each on its own day', function (): void {
    $school = school('a', false);
    $subscription = lifecycleStart($school);

    $expect = [
        '2027-03-10' => [SubscriptionStatus::Active, '2026-03-11'],
        '2027-03-11' => [SubscriptionStatus::Grace, '2027-03-11'],
        '2027-03-20' => [SubscriptionStatus::Grace, '2027-03-11'],
        '2027-03-21' => [SubscriptionStatus::ReadOnly, '2027-03-21'],
        '2027-04-09' => [SubscriptionStatus::ReadOnly, '2027-03-21'],
        '2027-04-10' => [SubscriptionStatus::Suspended, '2027-04-10'],
        '2027-05-09' => [SubscriptionStatus::Suspended, '2027-04-10'],
        '2027-05-10' => [SubscriptionStatus::Archived, '2027-05-10'],
    ];

    foreach ($expect as $day => [$status, $since]) {
        lifecycleAt($day);
        lifecycleTick($school);
        $fresh = $subscription->fresh();

        expect($fresh?->status)->toBe($status, $day)
            ->and($fresh?->status_since->toDateString())->toBe($since, $day)
            ->and($fresh?->ticked_at?->equalTo(CarbonImmutable::now()))->toBeTrue();

        $schoolStatus = $school->fresh()?->status;
        expect($schoolStatus)->toBe($status->schoolStatus(), $day);
    }

    expect($school->fresh()?->status)->toBe(SchoolStatus::Archived)
        ->and(lifecycleHistory($subscription))->toBe([
            ['status_changed', 'grace', '2027-03-11'],
            ['status_changed', 'read_only', '2027-03-21'],
            ['status_changed', 'suspended', '2027-04-10'],
            ['status_changed', 'archived', '2027-05-10'],
        ]);

    $last = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->orderByDesc('id')->first();
    expect($last?->actor_name)->toBe(SchoolTick::ACTOR_NAME)
        ->and($last?->actor)->toStartWith('system');
});

it('catches up after missed days in one run', function (): void {
    $school = school('a', false);
    $subscription = lifecycleStart($school, status: SubscriptionStatus::Trial);

    lifecycleAt('2027-04-15');
    $moved = lifecycleTick($school);

    expect($moved)->toBe([SubscriptionStatus::Grace, SubscriptionStatus::ReadOnly, SubscriptionStatus::Suspended])
        ->and($subscription->fresh()?->status_since->toDateString())->toBe('2027-04-10')
        ->and(lifecycleHistory($subscription))->toBe([
            ['status_changed', 'grace', '2027-03-11'],
            ['status_changed', 'read_only', '2027-03-21'],
            ['status_changed', 'suspended', '2027-04-10'],
        ]);
});

it('changes nothing when it runs twice on the same day', function (): void {
    $school = school('a', false);
    $subscription = lifecycleStart($school);

    lifecycleAt('2027-03-21');
    lifecycleTick($school);
    $events = SubscriptionEvent::query()->count();

    Date::setTestNow(CarbonImmutable::now()->addHours(3));
    expect(lifecycleTick($school))->toBe([])
        ->and(SubscriptionEvent::query()->count())->toBe($events)
        ->and($subscription->fresh()?->status)->toBe(SubscriptionStatus::ReadOnly)
        ->and($subscription->fresh()?->ticked_at?->equalTo(CarbonImmutable::now()))->toBeTrue();
});

it('holds a subscription in grace while a wave is open and lets it go the day the wave closes', function (): void {
    $school = school('a', false);
    $subscription = lifecycleStart($school);
    lifecycleWave($school, '2027-03-15 08:00', '2027-04-05 16:00');
    lifecycleAt('2027-03-11');
    expect(lifecycleTick($school))->toBe([SubscriptionStatus::Grace]);

    foreach (['2027-03-21', '2027-03-28', '2027-04-05'] as $day) {
        lifecycleAt($day);
        expect(lifecycleTick($school))->toBe([]);
    }

    $held = $subscription->fresh();
    expect($held?->status)->toBe(SubscriptionStatus::Grace)
        ->and($held?->status_since->toDateString())->toBe('2027-03-11')
        ->and($held?->held_since?->toDateString())->toBe('2027-03-21')
        ->and($held?->hold_reason)->toBe(SubscriptionLifecycle::HOLD_REASON);

    lifecycleAt('2027-04-06');
    expect(lifecycleTick($school))->toBe([SubscriptionStatus::ReadOnly]);

    $released = $subscription->fresh();
    expect($released?->status_since->toDateString())->toBe('2027-04-06')
        ->and($released?->isHeld())->toBeFalse()
        ->and(lifecycleHistory($subscription))->toBe([
            ['status_changed', 'grace', '2027-03-11'],
            ['held', null, null],
            ['hold_released', null, null],
            ['status_changed', 'read_only', '2027-04-06'],
        ]);

    $release = SubscriptionEvent::query()->where('subscription_id', $subscription->id)->where('type', SubscriptionEventType::HoldReleased)->first();
    expect($release?->reason)->toBe(SubscriptionLifecycle::RELEASE_WAVE_CLOSED);

    // The read-only days count from the day the hold ended.
    lifecycleAt('2027-04-25');
    expect(lifecycleTick($school))->toBe([]);
    lifecycleAt('2027-04-26');
    expect(lifecycleTick($school))->toBe([SubscriptionStatus::Suspended]);
});

it('still moves a paid or trial subscription into grace during an open wave', function (): void {
    $school = school('a', false);
    $subscription = lifecycleStart($school, status: SubscriptionStatus::Trial);
    lifecycleWave($school, '2027-03-01 08:00', '2027-05-30 16:00');

    lifecycleAt('2027-03-25');
    expect(lifecycleTick($school))->toBe([SubscriptionStatus::Grace])
        ->and($subscription->fresh()?->isHeld())->toBeTrue();
});

it('does not hold when the setting is off, and releases a hold when it is switched off', function (): void {
    $a = school('a', false);
    $b = school('b', false);
    $held = lifecycleStart($a);
    $free = lifecycleStart($b);
    lifecycleWave($a, '2027-03-01 08:00', '2027-05-30 16:00');
    lifecycleWave($b, '2027-03-01 08:00', '2027-05-30 16:00');

    lifecycleAt('2027-03-21');
    lifecycleTick($a);
    expect($held->fresh()?->isHeld())->toBeTrue();

    resolve(PlatformSettings::class)->set('platform.subscription.hold_during_open_wave', false);

    expect(lifecycleTick($b))->toBe([SubscriptionStatus::Grace, SubscriptionStatus::ReadOnly])
        ->and($free->fresh()?->status_since->toDateString())->toBe('2027-03-21');

    lifecycleAt('2027-03-23');
    expect(lifecycleTick($a))->toBe([SubscriptionStatus::ReadOnly])
        ->and($held->fresh()?->status_since->toDateString())->toBe('2027-03-23');

    $release = SubscriptionEvent::query()->where('subscription_id', $held->id)->where('type', SubscriptionEventType::HoldReleased)->first();
    expect($release?->reason)->toBe(SubscriptionLifecycle::RELEASE_SETTING_OFF);
});

it('counts days in the school time zone', function (): void {
    $east = school('a', false);
    $west = school('b', false);
    schoolSetting('a', 'school.timezone', 'Asia/Jayapura');
    $eastSubscription = lifecycleStart($east);
    $westSubscription = lifecycleStart($west);

    // 23:30 on the last paid day in Jayapura.
    Date::setTestNow(CarbonImmutable::parse('2027-03-10 14:30', 'UTC'));
    lifecycleTick($east);
    expect($eastSubscription->fresh()?->status)->toBe(SubscriptionStatus::Active);

    // 00:30 the next day in Jayapura, still 22:30 on the last paid day in Jakarta.
    Date::setTestNow(CarbonImmutable::parse('2027-03-10 15:30', 'UTC'));
    lifecycleTick($east);
    lifecycleTick($west);
    expect($eastSubscription->fresh()?->status)->toBe(SubscriptionStatus::Grace)
        ->and($eastSubscription->fresh()?->status_since->toDateString())->toBe('2027-03-11')
        ->and($westSubscription->fresh()?->status)->toBe(SubscriptionStatus::Active);

    // 23:30 UTC is the next morning everywhere.
    Date::setTestNow(CarbonImmutable::parse('2027-03-10 23:30', 'UTC'));
    lifecycleTick($west);
    expect($westSubscription->fresh()?->status)->toBe(SubscriptionStatus::Grace)
        ->and(School::current())->toBeNull();
});

it('queues one job per school with a subscription that is not archived', function (): void {
    $a = school('a', false);
    $b = school('b', false);
    school('c', false);
    lifecycleStart($a);
    $archived = lifecycleStart($b);
    resolve(SubscriptionChanges::class)->transition($archived, SubscriptionStatus::Archived, 'Uji', CarbonImmutable::parse('2027-03-01'));
    lifecycleAt('2027-03-21');
    Queue::fake();

    $this->artisan('spmb:subscriptions:tick')->assertSuccessful();
    $this->artisan('spmb:subscriptions:tick')->assertSuccessful();

    Queue::assertPushed(TickSubscription::class, 1);
    Queue::assertPushed(TickSubscription::class, fn (TickSubscription $job): bool => $job->schoolId === $a->id
        && $job->queue === TickSubscription::QUEUE
        && $job->uniqueId() === $a->id.':2027-03-21');

    $this->artisan('spmb:subscriptions:tick', ['--school' => $b->slug])->assertFailed();
    $this->artisan('spmb:subscriptions:tick', ['--school' => 'c'])->assertFailed();
});

it('ticks inline with --sync, for one school with --school', function (): void {
    $a = school('a', false);
    $b = school('b', false);
    $first = lifecycleStart($a);
    $second = lifecycleStart($b);
    lifecycleAt('2027-03-21');

    $this->artisan('spmb:subscriptions:tick', ['--sync' => true, '--school' => $a->slug])
        ->expectsOutputToContain('grace > read_only')
        ->assertSuccessful();

    expect($first->fresh()?->status)->toBe(SubscriptionStatus::ReadOnly)
        ->and($second->fresh()?->status)->toBe(SubscriptionStatus::Active)
        ->and($second->fresh()?->ticked_at)->toBeNull();

    new TickSubscription($b->id)->handle(resolve(SchoolTick::class));
    expect($second->fresh()?->status)->toBe(SubscriptionStatus::ReadOnly);
});

it('schedules the daily tick', function (): void {
    $events = collect(resolve(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'spmb:subscriptions:tick'));

    expect($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('15 0 * * *')
        ->and($events->first()?->onOneServer)->toBeTrue()
        ->and($events->first()?->withoutOverlapping)->toBeTrue();
});
