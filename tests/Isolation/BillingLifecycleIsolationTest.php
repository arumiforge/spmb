<?php

declare(strict_types=1);

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Lifecycle\SchoolTick;
use App\Central\Billing\Lifecycle\TickSubscription;
use App\Central\Billing\Models\Subscription;
use App\Central\Billing\Models\SubscriptionEvent;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Models\CentralAuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * The daily subscription tick job (D-231, TickSubscription): the job for school A reads only A's time zone and
 * waves, writes only A's subscription, history and audit rows, and leaves the current school as it found it (none
 * in a worker).
 */
afterEach(function (): void {
    Date::setTestNow();
});

it('ticks only its own school and leaves no school current behind', function (): void {
    $a = school('a', false);
    $b = school('b', false);
    $changes = resolve(SubscriptionChanges::class);
    $ends = CarbonImmutable::parse('2027-03-10');
    $mine = $changes->start($a, null, SubscriptionStatus::Active, $ends->subYear(), $ends);
    $other = $changes->start($b, null, SubscriptionStatus::Active, $ends->subYear(), $ends);
    Date::setTestNow(CarbonImmutable::parse('2027-04-01 08:00', 'Asia/Jakarta'));

    // Only school B has an open wave; a job that read the wrong school would hold A in grace.
    $b->execute(static fn (): RegistrationWave => RegistrationWave::factory()->create([
        'opens_at' => CarbonImmutable::parse('2027-03-01 08:00', 'Asia/Jakarta'),
        'closes_at' => CarbonImmutable::parse('2027-05-01 08:00', 'Asia/Jakarta'),
    ]));
    $before = SubscriptionEvent::query()->where('school_id', $b->id)->count();
    $audits = CentralAuditLog::query()->where('school_id', $b->id)->count();

    new TickSubscription($a->id)->handle(resolve(SchoolTick::class));

    expect(School::current())->toBeNull()
        ->and($mine->fresh()?->status)->toBe(SubscriptionStatus::ReadOnly)
        ->and($mine->fresh()?->isHeld())->toBeFalse()
        ->and($other->fresh()?->status)->toBe(SubscriptionStatus::Active)
        ->and($other->fresh()?->ticked_at)->toBeNull()
        ->and(SubscriptionEvent::query()->where('school_id', $b->id)->count())->toBe($before)
        ->and(CentralAuditLog::query()->where('school_id', $b->id)->count())->toBe($audits)
        ->and(SubscriptionEvent::query()->where('subscription_id', $mine->id)->pluck('school_id')->unique()->all())->toBe([$a->id]);

    // Run while another school is current (as in a test or a sync run): that school is current again afterwards.
    $b->makeCurrent();
    new TickSubscription($b->id)->handle(resolve(SchoolTick::class));

    expect(School::current()?->id)->toBe($b->id)
        ->and($other->fresh()?->status)->toBe(SubscriptionStatus::Grace)
        ->and($other->fresh()?->isHeld())->toBeTrue()
        ->and($mine->fresh()?->status)->toBe(SubscriptionStatus::ReadOnly);

    School::forgetCurrent();
});

it('carries only the school id and the day, and is unique per school per day', function (): void {
    $a = school('a', false);
    $b = school('b', false);
    Date::setTestNow(CarbonImmutable::parse('2027-04-01 01:00', 'UTC'));

    $job = new TickSubscription($a->id);
    $payload = serialize($job);

    expect($job->uniqueId())->toBe($a->id.':2027-04-01')
        ->and(new TickSubscription($b->id)->uniqueId())->not->toBe($job->uniqueId())
        ->and($payload)->not->toContain(Subscription::class)
        ->and($payload)->not->toContain(School::class);
});
