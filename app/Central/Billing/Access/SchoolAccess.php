<?php

declare(strict_types=1);

namespace App\Central\Billing\Access;

use App\Central\Billing\Enums\SubscriptionStatus;
use App\Central\Billing\Models\Subscription;
use App\Central\Models\School;
use App\Enums\SchoolStatus;
use Illuminate\Http\Request;

/**
 * What the current school may do under its subscription (D-232). Each school-host request reads the school's
 * subscription once and keeps it in a request attribute (never in static state, so nothing reaches the next request
 * of an Octane worker). No subscription counts as paid up (trial/active), unless the school itself was suspended or
 * archived by hand (R7, before it had a subscription): `schools.status` then gives the state.
 *
 * - trial, active, grace: everything (grace adds a banner for signed-in staff);
 * - read_only: reading and exports only; no new registrations;
 * - suspended: the school's pages are stopped (503); archived: the school looks unknown (404).
 *
 * Outside an HTTP request (console, queue) nothing is cached: the subscription is read on every call.
 */
final class SchoolAccess
{
    /** Request attribute holding `[school id, subscription or null]` for this request. */
    public const string ATTRIBUTE = 'spmb.billing.subscription';

    /**
     * The current school's subscription, or null without a current school or without a subscription.
     */
    public static function subscription(): ?Subscription
    {
        $school = School::current();

        if (! $school instanceof School) {
            return null;
        }

        $request = self::httpRequest();
        $cached = $request?->attributes->get(self::ATTRIBUTE);

        if (is_array($cached) && ($cached[0] ?? null) === $school->id) {
            return $cached[1] instanceof Subscription ? $cached[1] : null;
        }

        $subscription = Subscription::query()->where('school_id', $school->id)->first();
        $request?->attributes->set(self::ATTRIBUTE, [$school->id, $subscription]);

        return $subscription;
    }

    /**
     * The current school's subscription status; without a subscription, suspended or archived when `schools.status`
     * says so, otherwise null (no current school, or a school without a subscription that is not stopped).
     */
    public static function state(): ?SubscriptionStatus
    {
        $subscription = self::subscription();

        if ($subscription instanceof Subscription) {
            return $subscription->status;
        }

        return match (School::current()?->status) {
            SchoolStatus::Suspended => SubscriptionStatus::Suspended,
            SchoolStatus::Archived => SubscriptionStatus::Archived,
            default => null,
        };
    }

    /**
     * Whether new registrations may be accepted: no subscription, trial, active or grace.
     */
    public static function mayAcceptRegistrations(): bool
    {
        $state = self::state();

        return ! $state instanceof SubscriptionStatus || $state->isCurrent() || $state === SubscriptionStatus::Grace;
    }

    /**
     * Whether staff may only read and export (read_only).
     */
    public static function isReadOnly(): bool
    {
        return self::state() === SubscriptionStatus::ReadOnly;
    }

    /**
     * Whether the school's pages are stopped (suspended or archived).
     */
    public static function isStopped(): bool
    {
        $state = self::state();

        return $state === SubscriptionStatus::Suspended || $state === SubscriptionStatus::Archived;
    }

    /**
     * Whether signed-in staff see the subscription banner (grace, read_only, and suspended on the pages still open).
     */
    public static function showsBanner(): bool
    {
        $state = self::state();

        return in_array($state, [SubscriptionStatus::Grace, SubscriptionStatus::ReadOnly, SubscriptionStatus::Suspended], true);
    }

    /**
     * Forgets this request's cached subscription (after a change within the same request).
     */
    public static function forget(): void
    {
        self::httpRequest()?->attributes->remove(self::ATTRIBUTE);
    }

    /**
     * The request being handled, only when it is a routed HTTP request: a console or queue process keeps one request
     * object for its whole life, so caching on it would keep an old status.
     */
    private static function httpRequest(): ?Request
    {
        if (! app()->bound('request')) {
            return null;
        }

        $request = request();

        return $request->route() !== null ? $request : null;
    }
}
