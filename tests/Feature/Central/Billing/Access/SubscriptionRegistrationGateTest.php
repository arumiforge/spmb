<?php

declare(strict_types=1);

use App\Central\Billing\Access\SubscriptionRegistrationGate;
use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Subscriptions\SubscriptionChanges;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Contracts\RegistrationGate;
use Carbon\CarbonImmutable;

/*
 * The public form's subscription check (D-232, D-240): the container gives Pendaftaran the subscription gate, which
 * allows registrations without a subscription and in trial, active and grace, and refuses them otherwise.
 */

it('binds the subscription gate for the public registration form', function (): void {
    expect(resolve(RegistrationGate::class))->toBeInstanceOf(SubscriptionRegistrationGate::class);
});

it('allows registrations only while the subscription accepts them', function (?SubscriptionStatus $status, bool $allowed): void {
    if ($status instanceof SubscriptionStatus) {
        $school = school('a', makeCurrent: false);
        $changes = resolve(SubscriptionChanges::class);
        $today = CarbonImmutable::parse('2027-02-01');
        $subscription = $changes->start($school, null, SubscriptionStatus::Active, $today->subYear(), CarbonImmutable::parse('2027-01-31'));

        if ($status !== SubscriptionStatus::Active) {
            $changes->transition($subscription, $status, 'Uji gerbang pendaftaran', $today);
        }

        School::forgetCurrent();
    }

    school('a');
    $gate = resolve(RegistrationGate::class);

    expect($gate->allows())->toBe($allowed)
        ->and($gate->reason())->toBeNull();
})->with([
    'no subscription' => [null, true],
    'trial' => [SubscriptionStatus::Trial, true],
    'active' => [SubscriptionStatus::Active, true],
    'grace' => [SubscriptionStatus::Grace, true],
    'read_only' => [SubscriptionStatus::ReadOnly, false],
    'suspended' => [SubscriptionStatus::Suspended, false],
    'archived' => [SubscriptionStatus::Archived, false],
]);
